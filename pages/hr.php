<?php
/**
 * Employee HR details. See app/hr.php for who can see what.
 *   hr                      list of employees (hr.view)
 *   hr&a=me                 the signed-in person's own record
 *   hr&a=view&id=           one record (self or hr.view)
 *   hr&a=edit&id=           edit (hr.manage, or self while not locked)
 */
declare(strict_types=1);

if (!hr_ready()) {
    abort(500, t('Employee details need an app_key in config.php. Please ask your administrator.'));
}
hr_employment_backfill();

/** The employee record owner, or 404. Clients have no HR record. */
function hr_person_or_404(int $id): array
{
    return row(
        "SELECT u.*, r.slug AS role, d.name AS department_name
         FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.id = ? AND r.slug <> 'client'",
        [$id]
    ) ?? abort(404);
}

function hr_require_view(array $person): void
{
    if ((int)$person['id'] !== uid() && !hr_can_view()) {
        abort(403);
    }
}

function hr_can_edit(array $person, array $profile): bool
{
    return hr_can_manage() || ((int)$person['id'] === uid() && !$profile['locked']);
}

$back = fn(int $id) => url('hr', ['a' => 'view', 'id' => $id]);

switch ($action) {
    case 'index':
        if (!hr_can_view()) {
            abort(403);
        }
        $statuses = hr_statuses();
        $f = [
            'q'          => (string)input('q', ''),
            'department' => input_int('department'),
            'status'     => isset($statuses[input('status')]) ? (string)input('status') : '',
            'show'       => (string)input('show', 'active'),
        ];
        $required = array_keys(array_filter(hr_fields(), fn($x) => !empty($x['required'])));
        $where = ["r.slug <> 'client'"];
        $params = [];
        if ($f['show'] !== 'all') {
            $where[] = 'u.is_active = ' . ($f['show'] === 'inactive' ? 0 : 1);
        }
        if ($f['department']) {
            $where[] = 'u.department_id = ?';
            $params[] = $f['department'];
        }
        if ($f['status'] === 'none') {
            $where[] = 'h.user_id IS NULL';
        } elseif ($f['status'] !== '') {
            $where[] = 'h.status = ?';
            $params[] = $f['status'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.designation LIKE ?)';
            array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%");
        }
        $people = rows(
            'SELECT u.id, u.name, u.email, u.designation, u.is_active, d.name AS department_name,
                    COALESCE(h.status, \'none\') AS hr_status, h.locked, h.submitted_at, h.updated_at AS hr_updated,
                    (SELECT COUNT(*) FROM hr_details x WHERE x.user_id = u.id AND x.field IN (' . in_list($required) . ')) AS filled,
                    (SELECT COUNT(*) FROM hr_documents o WHERE o.user_id = u.id) AS docs
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN hr_profiles h ON h.user_id = u.id
             WHERE ' . implode(' AND ', $where) . "
             ORDER BY FIELD(COALESCE(h.status, 'none'), 'submitted', 'changes', 'draft', 'none', 'verified'), u.name",
            array_merge($required, $params)
        );
        render('hr/index', [
            'pageTitle' => t('Employee records'), 'people' => $people, 'f' => $f,
            'requiredCount' => count($required), 'departments' => all_departments(),
        ]);
        break;

    case 'me':
        redirect($back(uid()));

    case 'view':
        $person = hr_person_or_404((int)input('id'));
        hr_require_view($person);
        $pid = (int)$person['id'];
        $profile = hr_profile($pid);
        $values = hr_values($pid);
        render('hr/view', [
            'pageTitle' => $pid === uid() ? t('My employee details') : $person['name'],
            'person' => $person, 'profile' => $profile, 'values' => $values,
            'isSelf' => $pid === uid(), 'canEdit' => hr_can_edit($person, $profile),
            'revealed' => hr_revealed($pid),
            'verifier' => $profile['verified_by'] ? user_name((int)$profile['verified_by']) : '',
            'docs' => rows('SELECT d.*, u.name AS uploader FROM hr_documents d LEFT JOIN users u ON u.id = d.uploaded_by WHERE d.user_id = ? ORDER BY d.created_at DESC', [$pid]),
            'checklists' => rows(
                "SELECT c.*, (SELECT COUNT(*) FROM onboarding_tasks t WHERE t.case_id = c.id) AS total,
                        (SELECT COUNT(*) FROM onboarding_tasks t WHERE t.case_id = c.id AND t.done_at IS NOT NULL) AS done
                 FROM onboarding_cases c WHERE c.user_id = ? AND (c.status <> 'cancelled' OR ? = 1) ORDER BY c.id DESC",
                [$pid, hr_can_manage() ? 1 : 0]
            ),
            'employment' => hr_employment($pid),
            // Letters: the person sees those shared with them; HR sees all (those with salary only with salary access).
            'letters' => array_values(array_filter(letter_list($pid, $pid === uid()), fn($l) => $pid === uid() || !$l['has_salary'] || salary_can_view())),
            'offers' => $pid === uid() || salary_can_view() ? array_values(array_filter(offer_list($pid), fn($o) => $pid !== uid() || $o['status'] !== 'withdrawn')) : [],
        ]);
        break;

    case 'edit':
        $person = hr_person_or_404((int)input('id'));
        hr_require_view($person);
        $pid = (int)$person['id'];
        $profile = hr_profile($pid);
        if (!hr_can_edit($person, $profile)) {
            if ($pid !== uid()) {
                abort(403); // e.g. HR with view-only access
            }
            flash('warning', t('Your details are locked by HR. Ask HR if something needs to change.'));
            redirect($back($pid));
        }
        $hrMode = hr_can_manage();
        $editable = hr_editable_fields($pid);

        if (is_post()) {
            $new = [];
            $errors = [];
            foreach ($editable as $k => $fd) {
                $raw = $_POST[$k] ?? null;
                if (!is_string($raw)) {
                    continue;
                }
                // Saved numbers are never sent to the browser: a blank box keeps the saved value.
                if (!empty($fd['sensitive']) && trim($raw) === '') {
                    if (!empty($_POST['clear_' . $k])) {
                        $new[$k] = '';
                    }
                    continue;
                }
                [$v, $err] = hr_clean($k, $fd, $raw);
                if ($err) {
                    $errors[] = $err;
                    continue;
                }
                $new[$k] = $v;
            }
            if (($new['employee_code'] ?? '') !== '' && hr_employee_code_taken($new['employee_code'], $pid)) {
                $errors[] = t('Employee ID :code is already used by someone else.', ['code' => $new['employee_code']]);
                unset($new['employee_code']);
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                // Keep what was typed, except ID and bank numbers (they would sit in the session file).
                foreach (hr_fields() as $k => $fd) {
                    if (!empty($fd['sensitive'])) {
                        unset($_POST[$k]);
                    }
                }
                remember_old();
                redirect(url('hr', ['a' => 'edit', 'id' => $pid]));
            }
            $prevExit = (string)(hr_employment($pid)['exit_date'] ?? '');
            $changed = hr_store($pid, $new);
            $values = hr_values($pid);
            // A new last working day starts the exit checklist (or moves an open one).
            $newExit = (string)($values['exit_date'] ?? '');
            if ($hrMode && $newExit !== '' && $newExit !== $prevExit) {
                if ($exitCase = onboarding_open_case($pid, 'offboarding')) {
                    update('onboarding_cases', ['start_date' => $newExit], ['id' => $exitCase['id']]);
                } elseif ($tpl = onboarding_default_template('offboarding')) {
                    $caseId = onboarding_start($pid, 'offboarding', (int)$tpl['id'], $newExit);
                    onboarding_notify_manager($caseId);
                    flash('info', t('The exit checklist has been started.'));
                }
            }
            if ($changed) {
                audit('employee', $pid, $person['name'], 'update', t('Changed: :list', ['list' => implode(', ', $changed)]));
            }

            if ($hrMode) {
                if (input('verify')) {
                    hr_set_profile($pid, ['status' => 'verified', 'verified_at' => now(), 'verified_by' => uid(), 'hr_note' => null]);
                    audit('employee', $pid, $person['name'], 'verify');
                    flash('success', t('Details saved and marked as verified.'));
                } else {
                    hr_set_profile($pid, ['status' => $profile['status'] === 'none' ? 'draft' : $profile['status']]);
                    flash('success', t('Details saved.'));
                }
                redirect($back($pid));
            }

            // The employee's own edit.
            if (input('send')) {
                $missing = hr_missing_required($values);
                if ($missing) {
                    hr_set_profile($pid, ['status' => $profile['status'] === 'changes' ? 'changes' : 'draft']);
                    flash('warning', t('Saved, but not sent yet. Please fill in: :list', ['list' => implode(', ', $missing)]));
                    redirect(url('hr', ['a' => 'edit', 'id' => $pid]));
                }
                hr_set_profile($pid, ['status' => 'submitted', 'submitted_at' => now()]);
                audit('employee', $pid, $person['name'], 'submit');
                flash('success', t('Thank you. Your details have been sent to HR.'));
            } else {
                if ($changed || $profile['status'] === 'none') {
                    hr_set_profile($pid, ['status' => $profile['status'] === 'changes' ? 'changes' : 'draft']);
                }
                flash('success', t('Details saved. Send them to HR when you are ready.'));
            }
            redirect($back($pid));
        }

        render('hr/form', [
            'pageTitle' => $pid === uid() ? t('My employee details') : t('Edit details: :name', ['name' => $person['name']]),
            'person' => $person, 'profile' => $profile, 'values' => hr_values($pid),
            'editable' => $editable, 'hrMode' => $hrMode, 'isSelf' => $pid === uid(),
        ]);
        break;

    case 'reveal':
        if (!is_post()) {
            abort(405);
        }
        $person = hr_person_or_404((int)input('id'));
        hr_require_view($person);
        $_SESSION['hr_reveal'][(int)$person['id']] = time() + HR_REVEAL_SECONDS;
        if ((int)$person['id'] !== uid()) {
            audit('employee', (int)$person['id'], $person['name'], 'reveal');
        }
        redirect($back((int)$person['id']));

    case 'hide':
        if (!is_post()) {
            abort(405);
        }
        unset($_SESSION['hr_reveal'][(int)input('id')]);
        redirect($back((int)input('id')));

    case 'verify':
    case 'changes':
    case 'lock':
    case 'unlock':
        if (!is_post() || !hr_can_manage()) {
            abort(403);
        }
        $person = hr_person_or_404((int)input('id'));
        $pid = (int)$person['id'];
        if ($action === 'verify') {
            hr_set_profile($pid, ['status' => 'verified', 'verified_at' => now(), 'verified_by' => uid(), 'hr_note' => null]);
            flash('success', t('Details marked as verified.'));
        } elseif ($action === 'changes') {
            $note = mb_substr(trim((string)input('note', '')), 0, 500);
            if ($note === '') {
                flash('warning', t('Please write what the employee should change.'));
                redirect($back($pid));
            }
            hr_set_profile($pid, ['status' => 'changes', 'hr_note' => $note, 'locked' => 0]);
            flash('success', t('The employee has been asked to update their details.'));
        } else {
            hr_set_profile($pid, ['locked' => $action === 'lock' ? 1 : 0]);
            flash('success', $action === 'lock' ? t('Details locked. The employee can no longer change them.') : t('Details unlocked.'));
        }
        audit('employee', $pid, $person['name'], $action === 'changes' ? 'request_changes' : $action, $action === 'changes' ? $note : null);
        redirect($back($pid));

    case 'upload':
        if (!is_post()) {
            abort(405);
        }
        $person = hr_person_or_404((int)input('id'));
        hr_require_view($person);
        $pid = (int)$person['id'];
        if (!hr_can_edit($person, hr_profile($pid))) {
            abort(403);
        }
        $go = $back($pid) . '#documents';
        $type = (string)input('doc_type', '');
        $types = hr_doc_types();
        $f = $_FILES['file'] ?? null;
        if (!isset($types[$type])) {
            flash('warning', t('Please choose the document type.'));
            redirect($go);
        }
        if (!$f || !is_array($f) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            flash('warning', t('Choose a file first.'));
            redirect($go);
        }
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > HR_DOC_MAX_MB * 1024 * 1024) {
            flash('danger', t('File is too large. The limit is :n MB.', ['n' => HR_DOC_MAX_MB]));
            redirect($go);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            flash('danger', t('Upload failed. Please try again.'));
            redirect($go);
        }
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $original = basename(str_replace('\\', '/', (string)$f['name']));
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $mime = function_exists('mime_content_type') ? (string)mime_content_type($f['tmp_name']) : ($allowed[$ext] ?? '');
        if (!isset($allowed[$ext]) || $mime !== $allowed[$ext]) {
            flash('danger', t('Only PDF, JPG, PNG or WEBP files are allowed.'));
            redirect($go);
        }
        $dir = hr_doc_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $stored = bin2hex(random_bytes(16)) . '.enc';
        $data = file_get_contents($f['tmp_name']);
        if ($data === false || !is_dir($dir) || file_put_contents($dir . '/' . $stored, hr_encrypt_raw($data)) === false) {
            flash('danger', t('Could not save the file. Check that the uploads folder is writable.'));
            redirect($go);
        }
        insert('hr_documents', [
            'user_id' => $pid, 'doc_type' => $type, 'original_name' => mb_substr($original, 0, 255), 'stored_name' => $stored,
            'mime' => $mime, 'size_bytes' => (int)$f['size'], 'uploaded_by' => uid(), 'created_at' => now(),
        ]);
        audit('employee', $pid, $person['name'], 'upload', $types[$type] . ': ' . $original);
        onboarding_sync($pid);
        flash('success', t('File uploaded.'));
        redirect($go);

    case 'doc':
    case 'doc_delete':
        $doc = row('SELECT * FROM hr_documents WHERE id = ?', [(int)input('doc')]) ?? abort(404);
        $person = hr_person_or_404((int)$doc['user_id']);
        hr_require_view($person);
        $pid = (int)$person['id'];
        $path = hr_doc_dir() . '/' . basename($doc['stored_name']);
        $label = (hr_doc_types(true)[$doc['doc_type']] ?? $doc['doc_type']) . ': ' . $doc['original_name'];

        if ($action === 'doc_delete') {
            if (!is_post()) {
                abort(405);
            }
            $profile = hr_profile($pid);
            if (!hr_can_manage() && !($pid === uid() && !$profile['locked'] && (int)$doc['uploaded_by'] === uid())) {
                abort(403);
            }
            @unlink($path);
            q('DELETE FROM hr_documents WHERE id = ?', [$doc['id']]);
            audit('employee', $pid, $person['name'], 'delete_file', $label);
            onboarding_sync($pid);
            flash('success', t('File deleted.'));
            redirect($back($pid) . '#documents');
        }

        $raw = is_file($path) ? file_get_contents($path) : false;
        $data = $raw === false ? null : hr_decrypt_raw($raw);
        if ($data === null) {
            abort(404, t('The file is missing on the server.'));
        }
        if ($pid !== uid()) {
            audit('employee', $pid, $person['name'], 'download', $label);
        }
        $mime = in_array($doc['mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true) ? $doc['mime'] : 'application/octet-stream';
        $name = str_replace(['"', "\r", "\n"], '', $doc['original_name']);
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($data));
        header('Content-Disposition: ' . (input('download') ? 'attachment' : 'inline') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode($doc['original_name']));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        header('Cache-Control: private, no-store');
        echo $data;
        exit;

    case 'export':
        if (!hr_can_manage()) {
            abort(403);
        }
        $fields = hr_fields();
        $statuses = hr_statuses();
        $people = rows(
            "SELECT u.id, u.name, u.email, u.designation, u.is_active, d.name AS department_name, COALESCE(h.status, 'none') AS hr_status
             FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN departments d ON d.id = u.department_id
             LEFT JOIN hr_profiles h ON h.user_id = u.id
             WHERE r.slug <> 'client'" . (input('show') === 'all' ? '' : ' AND u.is_active = 1') . ' ORDER BY u.name'
        );
        $headers = array_merge([t('Name'), t('Email'), t('Department'), t('Designation'), t('Active'), t('Status')], array_column($fields, 'label'));
        $out = [];
        foreach ($people as $p) {
            $vals = hr_values((int)$p['id']);
            $line = [$p['name'], $p['email'], (string)$p['department_name'], (string)$p['designation'], $p['is_active'] ? t('Yes') : t('No'), $statuses[$p['hr_status']][0]];
            foreach ($fields as $k => $fd) {
                $v = $vals[$k] ?? '';
                $line[] = ($fd['type'] ?? '') === 'select' ? ($fd['options'][$v] ?? $v) : $v;
            }
            $out[] = $line;
        }
        audit('employee', null, null, 'export', count($out) . ' employees');
        export_xlsx('employee-details', t('Employee records'), $headers, $out);

    default:
        abort(404);
}
