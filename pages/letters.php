<?php
/**
 * HR letters (see app/letters.php):
 *   letters                    HR: every letter (Excel); everyone else: My letters
 *   letters&a=mine             letters issued to me, and my offer letters
 *   letters&a=new              issue a letter (person, type, details → check and edit the text → issue)
 *   letters&a=view&id=         the printable letter
 *   letters&a=withdraw&id=     withdraw it (POST)
 *   letters&a=templates        the letter texts and the reference number prefix
 *   letters&a=template&code=   change a text, or add a letter type (code=new)
 */
declare(strict_types=1);

if (!hr_ready()) {
    abort(404);
}

/** People a letter can be issued to: everyone with an employee record except clients and the issuer, those who left included. */
function lt_people(): array
{
    return rows("SELECT u.id, u.name, u.is_active, e.employee_code, e.exit_date FROM users u JOIN roles r ON r.id = u.role_id
                 LEFT JOIN hr_employment e ON e.user_id = u.id
                 WHERE r.slug <> 'client' AND u.id <> ? ORDER BY u.is_active DESC, u.name", [uid()]);
}

function lt_or_404(): array
{
    $l = letter((int)input('id')) ?? abort(404);
    if (!letter_can_view($l)) {
        abort(403);
    }
    return $l;
}

switch ($action) {
    case 'index':
        if (!hr_can_view()) {
            redirect(url('letters', ['a' => 'mine']));
        }
        $types = letter_types(false);
        $f = ['type' => (string)input('type', ''), 'status' => (string)input('status', 'issued'), 'q' => trim((string)input('q', '')),
            'year' => (string)input('year', '')];
        $where = ['1 = 1'];
        $params = [];
        if (!salary_can_view()) {
            $where[] = 'l.has_salary = 0';
        }
        if (isset($types[$f['type']])) {
            $where[] = 'l.type = ?';
            $params[] = $f['type'];
        }
        if (isset(letter_statuses()[$f['status']])) {
            $where[] = 'l.status = ?';
            $params[] = $f['status'];
        }
        if (preg_match('/^\d{4}$/', $f['year'])) {
            $where[] = 'YEAR(l.issued_on) = ?';
            $params[] = (int)$f['year'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR e.employee_code LIKE ? OR l.ref_no LIKE ?)';
            array_push($params, ...array_fill(0, 4, '%' . $f['q'] . '%'));
        }
        $list = $f['type'] === 'offer' ? [] : rows(
            'SELECT l.id, l.user_id, l.type, l.title, l.ref_no, l.issued_on, l.effective_date, l.shared, l.status, u.name, e.employee_code, i.name AS issued_by_name
             FROM hr_letters l JOIN users u ON u.id = l.user_id LEFT JOIN hr_employment e ON e.user_id = l.user_id LEFT JOIN users i ON i.id = l.issued_by
             WHERE ' . implode(' AND ', $where) . ' ORDER BY l.issued_on DESC, l.id DESC LIMIT 1000', $params);
        // Offer letters (sent before joining, from the salary pages) are listed too, for those who may see salaries.
        $offers = [];
        if (salary_can_view() && ($f['type'] === '' || $f['type'] === 'offer') && $f['status'] !== 'withdrawn') {
            $op = [];
            $ow = ["o.status <> 'withdrawn'"];
            if (preg_match('/^\d{4}$/', $f['year'])) {
                $ow[] = 'YEAR(o.created_at) = ?';
                $op[] = (int)$f['year'];
            }
            if ($f['q'] !== '') {
                $ow[] = '(u.name LIKE ? OR u.email LIKE ? OR e.employee_code LIKE ?)';
                array_push($op, ...array_fill(0, 3, '%' . $f['q'] . '%'));
            }
            $offers = rows('SELECT o.id, o.user_id, o.status, o.valid_until, o.created_at, u.name, e.employee_code, s.name AS issued_by_name
                            FROM offer_letters o JOIN users u ON u.id = o.user_id LEFT JOIN hr_employment e ON e.user_id = o.user_id LEFT JOIN users s ON s.id = o.created_by
                            WHERE ' . implode(' AND ', $ow) . ' ORDER BY o.created_at DESC LIMIT 500', $op);
        }
        if (input('export')) {
            $st = letter_statuses();
            $out = [];
            foreach ($list as $l) {
                $out[] = [$l['ref_no'], $l['name'], (string)$l['employee_code'], $l['title'], $l['issued_on'], (string)$l['effective_date'],
                    $l['shared'] ? t('Yes') : t('No'), $st[$l['status']]['label'], (string)$l['issued_by_name']];
            }
            foreach ($offers as $o) {
                $out[] = ['', $o['name'], (string)$o['employee_code'], t('Offer letter'), substr($o['created_at'], 0, 10), '', t('Yes'),
                    offer_states()[offer_state($o)], (string)$o['issued_by_name']];
            }
            audit('letter', null, t('Letters'), 'export', count($out) . ' letters');
            export_xlsx('letters', t('Letters'), [t('Reference'), t('Name'), t('Employee ID'), t('Letter'), t('Issued on'), t('Effective date'),
                t('Shared with the employee'), t('Status'), t('Issued by')], $out);
        }
        render('letters/all', ['pageTitle' => t('Letters'), 'f' => $f, 'list' => $list, 'offers' => $offers, 'types' => $types]);
        break;

    case 'mine':
        render('letters/mine', [
            'pageTitle' => t('My letters'),
            'list' => letter_list(uid(), true),
            'offers' => rows("SELECT id, status, valid_until, created_at FROM offer_letters WHERE user_id = ? AND status <> 'withdrawn' ORDER BY created_at DESC", [uid()]),
        ]);
        break;

    case 'new':
        if (!letter_can_manage()) {
            abort(403);
        }
        $people = lt_people();
        $userId = (int)input('user_id');
        $person = null;
        foreach ($people as $p) {
            if ((int)$p['id'] === $userId) {
                $person = offer_person($userId);
            }
        }
        $types = array_filter(letter_types(), 'letter_type_allowed');
        $code = (string)input('type', '');
        $type = $types[$code] ?? null;
        $in = $type && $person ? letter_input_defaults($type, $person) : [];
        $body = null;
        $errors = [];
        if (is_post() && $type && $person) {
            $in = letter_inputs($type, $_POST);
            $step = (string)input('step', 'preview');
            $edited = $step === 'issue' ? (string)input('body', '') : null;
            [$snap, $errors] = letter_build($userId, $type, $in, $edited);
            if ($snap && $step === 'issue') {
                $shared = (bool)input('shared');
                [$id, $err] = letter_issue($userId, $type, $snap, $shared, (bool)input('update_record'), $shared && input('email'));
                if ($err) {
                    flash('danger', $err);
                } else {
                    flash('success', t('Letter issued.'));
                    redirect(url('letters', ['a' => 'view', 'id' => $id]));
                }
            }
            $body = $snap['letter'] ?? (isset($_POST['body']) ? (string)input('body', '') : null);
            $in['shared'] = (bool)input('shared');
            $in['email'] = (bool)input('email');
            $in['update_record'] = (bool)input('update_record');
            $in['annexure'] = !empty($snap['annexure']);
        }
        render('letters/new', [
            'pageTitle' => t('Issue a letter'), 'people' => $people, 'person' => $person, 'userId' => $userId,
            'types' => $types, 'type' => $type, 'in' => $in, 'body' => $body, 'errors' => $errors,
            'departments' => letter_departments(),
        ]);
        break;

    case 'view':
        $l = lt_or_404();
        if ((int)$l['user_id'] !== uid()) {
            audit('letter', (int)$l['id'], $l['name'] . ' · ' . $l['title'], 'view');
        }
        render('letters/letter', ['pageTitle' => $l['title'], 'l' => $l], false);
        break;

    case 'withdraw':
        $l = lt_or_404();
        if (!is_post() || !letter_can_manage() || (int)$l['user_id'] === uid()) {
            abort(403);
        }
        $reason = trim((string)input('reason', ''));
        if ($l['status'] !== 'issued' || $reason === '') {
            flash('danger', t('Enter why the letter is withdrawn.'));
        } else {
            letter_withdraw($l, $reason);
            flash('success', t('Letter withdrawn. The employee no longer sees it.'));
        }
        redirect(url('hr', ['a' => 'view', 'id' => $l['user_id']]) . '#letters');

    case 'templates':
        if (!letter_can_manage()) {
            abort(403);
        }
        if (is_post()) {
            $prefix = trim((string)input('letter_ref_prefix', ''));
            if (!preg_match('~^[\p{L}\p{N}/._-]{1,20}$~u', $prefix)) {
                flash('danger', t('Use up to 20 letters, digits, dots, dashes or slashes for the prefix.'));
            } else {
                save_settings(['letter_ref_prefix' => $prefix]);
                flash('success', t('Settings saved.'));
            }
            redirect(url('letters', ['a' => 'templates']));
        }
        render('letters/templates', ['pageTitle' => t('Letter templates'), 'types' => letter_types(false), 'prefix' => letter_ref_prefix()]);
        break;

    case 'template':
        if (!letter_can_manage()) {
            abort(403);
        }
        $code = (string)input('code', '');
        $isNew = $code === 'new';
        $type = $isNew ? null : (letter_type($code) ?? abort(404));
        if (is_post()) {
            $body = trim(str_replace("\r\n", "\n", (string)input('body', '')));
            $name = mb_substr(trim((string)input('name', '')), 0, 120);
            if (!$isNew && $type['builtin'] && input('reset')) {
                q('DELETE FROM letter_templates WHERE code = ?', [$code]);
                audit('letter', null, $type['name'], 'reset_template');
                flash('success', t('The default text is back.'));
                redirect(url('letters', ['a' => 'templates']));
            }
            if ($body === '' || (!($type['builtin'] ?? false) && $name === '')) {
                flash('danger', t('Enter the name and the text.'));
                redirect(url('letters', ['a' => 'template', 'code' => $code]));
            }
            if ($isNew) {
                $code = 'c_' . bin2hex(random_bytes(4));
                insert('letter_templates', ['code' => $code, 'name' => $name, 'body' => $body, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(), 'updated_by' => uid()]);
                audit('letter', null, $name, 'add_template');
            } else {
                $cols = ['body' => $body, 'updated_at' => now(), 'updated_by' => uid()];
                if (!$type['builtin']) {
                    $cols += ['name' => $name, 'is_active' => input('is_active') ? 1 : 0];
                }
                q('INSERT INTO letter_templates (code, name, body, is_active, created_at, updated_at, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn($c) => "$c = VALUES($c)", array_keys($cols))),
                    [$code, $type['builtin'] ? $type['name'] : $name, $body, $type['builtin'] ? 1 : ($cols['is_active'] ?? 1), now(), now(), uid()]);
                audit('letter', null, $type['builtin'] ? $type['name'] : $name, 'edit_template');
            }
            flash('success', t('Template saved.'));
            redirect(url('letters', ['a' => 'templates']));
        }
        render('letters/template', [
            'pageTitle' => $isNew ? t('New letter type') : $type['name'],
            'type' => $type, 'code' => $code, 'isNew' => $isNew,
            'default' => $type && $type['builtin'] ? letter_default_body($code) : '',
        ]);
        break;

    default:
        abort(404);
}
