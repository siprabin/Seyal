<?php
/**
 * Onboarding and exit checklists. See app/onboarding.php.
 *   onboarding                      list of checklists (HR; managers see their team's)
 *   onboarding&a=me                 the signed-in person's own checklist
 *   onboarding&a=view&id=           one checklist
 *   onboarding&a=new                add a new joiner: account, employment details, checklist and invite (HR manage)
 *   onboarding&a=templates          checklist templates (HR manage)
 */
declare(strict_types=1);

if (!hr_ready()) {
    abort(500, t('Employee details need an app_key in config.php. Please ask your administrator.'));
}
hr_employment_backfill();

$caseUrl = fn(int $id) => url('onboarding', ['a' => 'view', 'id' => $id]);

function onboarding_case_or_404(int $id): array
{
    $case = onboarding_case($id) ?? abort(404);
    if (!onboarding_can_view_case($case)) {
        abort(403);
    }
    return $case;
}

function onboarding_require_manage(): void
{
    if (!hr_can_manage()) {
        abort(403);
    }
}

/** Roles HR may give a new joiner: never Super Admin or client, and never above their own role unless they manage users. */
function onboarding_roles(): array
{
    $me = user();
    return array_values(array_filter(all_roles(), function ($r) use ($me) {
        if (in_array($r['slug'], [ROLE_SUPER_ADMIN, ROLE_CLIENT], true)) {
            return false;
        }
        return is_super_admin() || can('users.manage') || (int)$r['level'] >= (int)$me['role_level'];
    }));
}

/** A valid Y-m-d date from the form, or ''. */
function onboarding_date(string $key): string
{
    $v = trim((string)input($key, ''));
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : '';
}

switch ($action) {
    case 'index':
        $team = team_member_ids();
        if (!hr_can_view() && !onboarding_menu_visible()) {
            if (onboarding_open_case(uid())) {
                redirect(url('onboarding', ['a' => 'me']));
            }
            abort(403);
        }
        $kinds = onboarding_kinds();
        $f = [
            'kind'   => isset($kinds[input('kind')]) ? (string)input('kind') : '',
            'status' => in_array(input('status'), ['open', 'done', 'cancelled', 'all'], true) ? (string)input('status') : 'open',
            'q'      => (string)input('q', ''),
        ];
        $where = ['1 = 1'];
        $params = [];
        if (!hr_can_view()) {
            $where[] = 'c.user_id IN (' . in_list($team) . ')';
            array_push($params, ...$team);
        }
        if ($f['kind'] !== '') {
            $where[] = 'c.kind = ?';
            $params[] = $f['kind'];
        }
        if ($f['status'] !== 'all') {
            $where[] = 'c.status = ?';
            $params[] = $f['status'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
            array_push($params, "%{$f['q']}%", "%{$f['q']}%");
        }
        $cases = rows(
            'SELECT c.*, u.name, u.email, u.designation, u.last_login_at, d.name AS department_name, m.name AS manager_name,
                    (SELECT COUNT(*) FROM onboarding_tasks t WHERE t.case_id = c.id) AS total,
                    (SELECT COUNT(*) FROM onboarding_tasks t WHERE t.case_id = c.id AND t.done_at IS NOT NULL) AS done,
                    (SELECT COUNT(*) FROM onboarding_tasks t WHERE t.case_id = c.id AND t.done_at IS NULL AND t.due_date < ?) AS overdue
             FROM onboarding_cases c JOIN users u ON u.id = c.user_id
             LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN users m ON m.id = u.reports_to
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.status = \'open\' DESC, c.start_date ' . ($f['status'] === 'open' ? 'ASC' : 'DESC') . ', c.id DESC
             LIMIT 300',
            array_merge([today()], $params)
        );
        render('onboarding/index', ['pageTitle' => t('Onboarding'), 'cases' => $cases, 'f' => $f]);
        break;

    case 'me':
        $case = onboarding_open_case(uid()) ?? onboarding_open_case(uid(), 'offboarding')
            ?? row('SELECT * FROM onboarding_cases WHERE user_id = ? AND status <> \'cancelled\' ORDER BY id DESC LIMIT 1', [uid()]);
        if (!$case) {
            flash('info', t('You have no onboarding checklist.'));
            redirect(url('dashboard'));
        }
        redirect($caseUrl((int)$case['id']));

    case 'view':
        $case = onboarding_case_or_404((int)input('id'));
        onboarding_sync((int)$case['user_id']);
        $case = onboarding_case((int)$case['id']);
        $tasks = onboarding_tasks((int)$case['id']);
        $pid = (int)$case['user_id'];
        $inviteLink = $_SESSION['invite_link'][$pid] ?? null; // shown once, when email could not be sent
        unset($_SESSION['invite_link'][$pid]);
        render('onboarding/view', [
            'pageTitle' => $pid === uid() ? ($case['kind'] === 'offboarding' ? t('My exit checklist') : t('My onboarding')) : $case['name'],
            'case' => $case, 'tasks' => $tasks, 'isSelf' => $pid === uid(),
            'manage' => hr_can_manage(), 'inviteLink' => $inviteLink,
            'invite' => hr_can_manage() ? onboarding_last_invite($pid) : null,
            'managerName' => user_name($case['reports_to'] ? (int)$case['reports_to'] : null),
            'docs' => array_flip(q('SELECT DISTINCT doc_type FROM hr_documents WHERE user_id = ?', [$pid])->fetchAll(PDO::FETCH_COLUMN)),
            'others' => rows('SELECT id, kind, status, start_date FROM onboarding_cases WHERE user_id = ? AND id <> ? ORDER BY id DESC', [$pid, $case['id']]),
        ]);
        break;

    case 'tick':
        if (!is_post()) {
            abort(405);
        }
        $task = row('SELECT * FROM onboarding_tasks WHERE id = ?', [(int)input('task')]) ?? abort(404);
        $case = onboarding_case_or_404((int)$task['case_id']);
        if (!onboarding_can_tick($task, $case)) {
            abort(403);
        }
        $done = (bool)input('done');
        if ($done && $task['type'] === 'acknowledge' && (int)$case['user_id'] === uid() && !input('accept')) {
            flash('warning', t('Please tick the box to confirm you have read it.'));
            redirect($caseUrl((int)$case['id']) . '#task-' . $task['id']);
        }
        if ($done !== ($task['done_at'] !== null)) {
            update('onboarding_tasks', $done ? ['done_at' => now(), 'done_by' => uid()] : ['done_at' => null, 'done_by' => null], ['id' => $task['id']]);
            audit('employee', (int)$case['user_id'], $case['name'], $done ? 'step_done' : 'step_undone', $task['title']);
            onboarding_check_complete((int)$case['id']);
            if ($done && val('SELECT status FROM onboarding_cases WHERE id = ?', [$case['id']]) === 'done') {
                flash('success', t('Every step is done. The checklist is complete.'));
            }
        }
        redirect($caseUrl((int)$case['id']) . '#task-' . $task['id']);

    case 'add_task':
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $case = onboarding_case_or_404((int)input('id'));
        $title = mb_substr(trim((string)input('title', '')), 0, 190);
        $owner = (string)input('owner', 'hr');
        if ($title === '' || !isset(onboarding_owners()[$owner])) {
            flash('warning', t('Please write the step and choose who does it.'));
            redirect($caseUrl((int)$case['id']));
        }
        insert('onboarding_tasks', [
            'case_id' => $case['id'], 'title' => $title, 'owner' => $owner, 'type' => 'manual',
            'description' => mb_substr(trim((string)input('description', '')), 0, 2000) ?: null,
            'due_date' => onboarding_date('due_date') ?: null,
            'sort_order' => (int)val('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM onboarding_tasks WHERE case_id = ?', [$case['id']]),
        ]);
        onboarding_check_complete((int)$case['id']);
        audit('employee', (int)$case['user_id'], $case['name'], 'update', t('Added a checklist step: :title', ['title' => $title]));
        flash('success', t('Step added.'));
        redirect($caseUrl((int)$case['id']));

    case 'delete_task':
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $task = row('SELECT * FROM onboarding_tasks WHERE id = ?', [(int)input('task')]) ?? abort(404);
        $case = onboarding_case_or_404((int)$task['case_id']);
        q('DELETE FROM onboarding_tasks WHERE id = ?', [$task['id']]);
        onboarding_check_complete((int)$case['id']);
        audit('employee', (int)$case['user_id'], $case['name'], 'update', t('Removed a checklist step: :title', ['title' => $task['title']]));
        flash('success', t('Step removed.'));
        redirect($caseUrl((int)$case['id']));

    case 'cancel':
    case 'reopen':
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $case = onboarding_case_or_404((int)input('id'));
        if ($action === 'cancel') {
            update('onboarding_cases', ['status' => 'cancelled'], ['id' => $case['id']]);
            audit('employee', (int)$case['user_id'], $case['name'], 'cancel_checklist', onboarding_kinds()[$case['kind']]);
            flash('success', t('Checklist cancelled.'));
        } else {
            if (onboarding_open_case((int)$case['user_id'], $case['kind'])) {
                flash('warning', t(':name already has an open checklist of this kind.', ['name' => $case['name']]));
                redirect($caseUrl((int)$case['id']));
            }
            update('onboarding_cases', ['status' => 'open', 'completed_at' => null], ['id' => $case['id']]);
            onboarding_check_complete((int)$case['id']);
            audit('employee', (int)$case['user_id'], $case['name'], 'reopen', onboarding_kinds()[$case['kind']]);
            flash('success', t('Checklist reopened.'));
        }
        redirect($caseUrl((int)$case['id']));

    case 'start':
        // From the employee record: start an onboarding checklist for an existing person, or an exit checklist.
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $person = row("SELECT u.* FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.slug <> 'client'", [(int)input('user_id')]) ?? abort(404);
        $kind = input('kind') === 'offboarding' ? 'offboarding' : 'onboarding';
        $back = url('hr', ['a' => 'view', 'id' => $person['id']]);
        $date = onboarding_date('start_date');
        $tplId = (int)input('template_id');
        if ($date === '' || !val('SELECT 1 FROM onboarding_templates WHERE id = ? AND kind = ?', [$tplId, $kind])) {
            flash('warning', $kind === 'offboarding' ? t('Please choose the last working day and a checklist.') : t('Please choose the joining date and a checklist.'));
            redirect($back);
        }
        if ($open = onboarding_open_case((int)$person['id'], $kind)) {
            flash('info', t(':name already has an open checklist of this kind.', ['name' => $person['name']]));
            redirect($caseUrl((int)$open['id']));
        }
        // Keep the employment dates in step with the checklist.
        $emp = hr_employment((int)$person['id']);
        $col = $kind === 'offboarding' ? 'exit_date' : 'joining_date';
        if (($emp[$col] ?? null) !== $date) {
            hr_employment_save((int)$person['id'], [$col => $date]);
        }
        $caseId = onboarding_start((int)$person['id'], $kind, $tplId, $date);
        onboarding_notify_manager($caseId);
        flash('success', $kind === 'offboarding' ? t('Exit checklist started.') : t('Onboarding checklist started.'));
        redirect($caseUrl($caseId));

    case 'invite':
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $case = onboarding_case_or_404((int)input('id'));
        $pid = (int)$case['user_id'];
        if (!$case['is_active']) {
            flash('warning', t('This account is turned off. Turn it on under Users before sending an invite.'));
            redirect($caseUrl((int)$case['id']));
        }
        if (input('copy')) {
            $_SESSION['invite_link'][$pid] = onboarding_invite_link($pid);
            audit('user', $pid, $case['name'], 'invite', 'Link copied by ' . user()['name']);
        } elseif ($err = onboarding_send_invite(row('SELECT * FROM users WHERE id = ?', [$pid]), $case['kind'] === 'onboarding' ? $case['start_date'] : null)) {
            flash('danger', $err);
            flash('info', t('You can copy the invite link instead and send it another way.'));
        } else {
            flash('success', t('Invite sent to :email.', ['email' => $case['email']]));
        }
        redirect($caseUrl((int)$case['id']));

    case 'new':
        onboarding_require_manage();
        $roles = onboarding_roles();
        $templates = onboarding_templates('onboarding');
        $empFields = array_intersect_key(hr_fields(), array_flip(['employee_code', 'employment_type', 'work_location', 'probation_end', 'pt_state']));
        if (isset($empFields['pt_state'])) {   // India only
            $empFields['pt_state']['default'] = (string)setting('default_pt_state', '');
        }
        $withSalary = hr_ready() && salary_can_manage();
        if (is_post()) {
            $roleId = (int)input('role_id');
            $d = [
                'name'          => mb_substr(trim((string)input('name', '')), 0, 120),
                'email'         => mb_strtolower(mb_substr(trim((string)input('email', '')), 0, 190)),
                'role_id'       => $roleId,
                'department_id' => input_int('department_id') ?: null,
                'reports_to'    => input_int('reports_to') ?: null,
                'designation'   => mb_substr(trim((string)input('designation', '')), 0, 120) ?: null,
                'phone'         => mb_substr(trim((string)input('phone', '')), 0, 40) ?: null,
                'lang'          => isset(SUPPORTED_LANGS[input('lang')]) ? input('lang') : setting('default_lang', 'en'),
                'is_active'     => 1,
            ];
            $joining = onboarding_date('joining_date');
            $tplId = (int)input('template_id');
            $errors = [];
            if ($d['name'] === '') {
                $errors[] = t('Name is required.');
            }
            if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = t('Please enter a valid email address.');
            } elseif (val('SELECT COUNT(*) FROM users WHERE email = ?', [$d['email']])) {
                $errors[] = t('Another user already has this email.');
            }
            if (!in_array($roleId, array_map('intval', array_column($roles, 'id')), true)) {
                $errors[] = t('Please choose a role.');
            }
            if ($d['reports_to'] && !val("SELECT 1 FROM users WHERE id = ? AND is_active = 1", [$d['reports_to']])) {
                $d['reports_to'] = null;
            }
            if ($d['department_id'] && !val('SELECT 1 FROM departments WHERE id = ?', [$d['department_id']])) {
                $d['department_id'] = null;
            }
            if ($joining === '') {
                $errors[] = t('Please enter the joining date.');
            }
            $emp = [];
            foreach ($empFields as $k => $fd) {
                [$v, $err] = hr_clean($k, $fd, (string)input($k, ''));
                if ($err) {
                    $errors[] = $err;
                } elseif ($v !== '') {
                    $emp[$k] = $v;
                }
            }
            if (($emp['employee_code'] ?? '') !== '' && hr_employee_code_taken($emp['employee_code'], 0)) {
                $errors[] = t('Employee ID :code is already used by someone else.', ['code' => $emp['employee_code']]);
            }
            // Salary and offer letter (payroll people only): filled the same way as on the salary page.
            $fillMode = (string)input('offer_fill_mode', 'ctc');
            $fillMode = array_key_exists($fillMode, salary_fill_modes()) ? $fillMode : 'ctc';
            $fillRaw = amount_clean((string)input('offer_fill_amount', ''));
            $fillAmount = $withSalary && is_numeric($fillRaw) && (float)$fillRaw > 0 ? money_round(min((float)$fillRaw, 1e9)) : 0.0;
            $sendOffer = $withSalary && input('send_offer');
            $offerTo = mb_strtolower(trim((string)input('offer_to', '')));
            if ($withSalary && $fillRaw !== '' && $fillAmount <= 0) {
                $errors[] = t('Please enter the salary as an amount more than 0, or leave it empty.');
            }
            if ($sendOffer && $fillAmount <= 0) {
                $errors[] = t('Enter their salary to send the offer letter.');
            }
            if ($sendOffer && $offerTo !== '' && !filter_var($offerTo, FILTER_VALIDATE_EMAIL)) {
                $errors[] = t('Please enter a valid email address for the offer letter.');
            }
            if (!val("SELECT 1 FROM onboarding_templates WHERE id = ? AND kind = 'onboarding'", [$tplId])) {
                $tplId = (int)(onboarding_default_template('onboarding')['id'] ?? 0);
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                remember_old();
                redirect(url('onboarding', ['a' => 'new']));
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                // No password yet: they choose one from the invite link.
                $id = insert('users', $d + ['password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'created_at' => now()]);
                audit('user', $id, $d['name'], 'create', 'New joiner');
                $defaultPt = (string)setting('default_pt_state', '');
                hr_employment_save($id, $emp + ['joining_date' => $joining, 'on_payroll' => 1]
                    + (pack_has('pt') && isset(pt_states()[$defaultPt]) ? ['pt_state' => $defaultPt] : []));
                $caseId = $tplId ? onboarding_start($id, 'onboarding', $tplId, $joining) : 0;
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            if ($fillAmount > 0) {
                $who = salary_person($id) + ['regime' => 'new', 'other_income' => 0, 'deductions' => 0];
                [$amounts] = salary_fill($fillMode, $fillAmount, salary_components(true), $who, salary_rules());
                $sal = ['fill_mode' => $fillMode, 'fill_amount' => $fillAmount, 'amounts' => $amounts, 'tax_regime' => 'new',
                    'other_income' => 0.0, 'deductions' => 0.0, 'ctc_annual' => $fillMode === 'ctc' ? $fillAmount : 0.0];
                salary_save($id, $joining, salary_with_ctc($id, $sal), t('Joining'));
                audit('salary', $id, $d['name'] . ' — ' . $joining, 'create', t('Joining'));
            }
            if ($sendOffer) {
                [$offerId, $err, $link] = offer_send($id, $offerTo !== '' ? $offerTo : $d['email']);
                if ($offerId && $err) {
                    $_SESSION['offer_link'][$offerId] = $link;
                    flash('warning', t('The offer letter could not be emailed. Open their salary page to copy the link and send it another way.'));
                } elseif ($offerId) {
                    flash('success', t('Offer letter sent to :email.', ['email' => $offerTo !== '' ? $offerTo : $d['email']]));
                } else {
                    flash('danger', $err);
                }
            }
            $person = row('SELECT * FROM users WHERE id = ?', [$id]);
            if (input('send_invite')) {
                if ($err = onboarding_send_invite($person, $joining)) {
                    $_SESSION['invite_link'][$id] = onboarding_invite_link($id);
                    flash('warning', t('The invite email could not be sent. Copy the link below and send it to :name another way.', ['name' => $d['name']]));
                } else {
                    flash('success', t(':name has been added and the invite sent to :email.', ['name' => $d['name'], 'email' => $d['email']]));
                }
            } else {
                flash('success', t(':name has been added. Send the invite when you are ready.', ['name' => $d['name']]));
            }
            if ($caseId) {
                onboarding_notify_manager($caseId);
                redirect($caseUrl($caseId));
            }
            redirect(url('hr', ['a' => 'view', 'id' => $id]));
        }
        render('onboarding/new', [
            'pageTitle' => t('New joiner'), 'roles' => $roles, 'templates' => $templates, 'empFields' => $empFields,
            'departments' => all_departments(), 'managers' => active_users(), 'withSalary' => $withSalary,
        ]);
        break;

    case 'templates':
        onboarding_require_manage();
        render('onboarding/templates', ['pageTitle' => t('Checklist templates'), 'templates' => onboarding_templates()]);
        break;

    case 'template':
        onboarding_require_manage();
        $kinds = onboarding_kinds();
        $tpl = input('id') ? (row('SELECT * FROM onboarding_templates WHERE id = ?', [(int)input('id')]) ?? abort(404)) : null;
        if (is_post()) {
            $name = mb_substr(trim((string)input('name', '')), 0, 120);
            $kind = $tpl['kind'] ?? (isset($kinds[input('kind')]) ? (string)input('kind') : 'onboarding');
            $go = $tpl ? url('onboarding', ['a' => 'template', 'id' => $tpl['id']]) : url('onboarding', ['a' => 'template']);
            if ($name === '') {
                flash('warning', t('Please give the template a name.'));
                remember_old();
                redirect($go);
            }
            $owners = onboarding_owners();
            $types = onboarding_types();
            $docTypes = hr_doc_types();
            $items = [];
            foreach ((array)($_POST['items'] ?? []) as $it) {
                if (!is_array($it) || !empty($it['delete'])) {
                    continue;
                }
                $title = mb_substr(trim((string)($it['title'] ?? '')), 0, 190);
                if ($title === '') {
                    continue;
                }
                $type = isset($types[$it['type'] ?? '']) ? $it['type'] : 'manual';
                $doc = isset($docTypes[$it['doc_type'] ?? '']) ? $it['doc_type'] : null;
                if ($type === 'document' && !$doc) {
                    flash('warning', t('":title" completes when a document is uploaded: please choose which document.', ['title' => $title]));
                    remember_old();
                    redirect($go);
                }
                $items[] = [
                    'title' => $title,
                    'description' => mb_substr(trim(str_replace("\r\n", "\n", (string)($it['description'] ?? ''))), 0, 2000) ?: null,
                    'owner' => isset($owners[$it['owner'] ?? '']) ? $it['owner'] : 'hr',
                    'type' => $type, 'doc_type' => $type === 'document' ? $doc : null,
                    'due_days' => max(-365, min(365, (int)($it['due_days'] ?? 0))),
                    'sort_order' => (int)($it['sort'] ?? 0),
                ];
            }
            usort($items, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($tpl) {
                    update('onboarding_templates', ['name' => $name, 'updated_at' => now()], ['id' => $tpl['id']]);
                    $tid = (int)$tpl['id'];
                } else {
                    $tid = insert('onboarding_templates', ['name' => $name, 'kind' => $kind, 'created_at' => now()]);
                }
                if (input('is_default')) {
                    q('UPDATE onboarding_templates SET is_default = (id = ?) WHERE kind = ?', [$tid, $kind]);
                }
                q('DELETE FROM onboarding_template_items WHERE template_id = ?', [$tid]);
                foreach ($items as $i => $it) {
                    insert('onboarding_template_items', ['template_id' => $tid, 'sort_order' => ($i + 1) * 10] + $it);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            audit('checklist_template', $tid, $name, $tpl ? 'update' : 'create', count($items) . ' steps');
            flash('success', t('Template saved.'));
            redirect(url('onboarding', ['a' => 'template', 'id' => $tid]));
        }
        render('onboarding/template', [
            'pageTitle' => $tpl ? $tpl['name'] : t('New checklist template'),
            'tpl' => $tpl, 'items' => $tpl ? onboarding_template_items((int)$tpl['id']) : [],
            'kind' => $tpl['kind'] ?? (isset($kinds[input('kind')]) ? (string)input('kind') : 'onboarding'),
        ]);
        break;

    case 'template_delete':
        onboarding_require_manage();
        if (!is_post()) {
            abort(405);
        }
        $tpl = row('SELECT * FROM onboarding_templates WHERE id = ?', [(int)input('id')]) ?? abort(404);
        if ((int)val('SELECT COUNT(*) FROM onboarding_templates WHERE kind = ?', [$tpl['kind']]) <= 1) {
            flash('warning', t('Keep at least one template of each kind.'));
            redirect(url('onboarding', ['a' => 'templates']));
        }
        q('DELETE FROM onboarding_templates WHERE id = ?', [$tpl['id']]);
        if ($tpl['is_default']) {
            q('UPDATE onboarding_templates SET is_default = 1 WHERE kind = ? ORDER BY id LIMIT 1', [$tpl['kind']]);
        }
        audit('checklist_template', (int)$tpl['id'], $tpl['name'], 'delete');
        flash('success', t('Template deleted. Checklists already started from it are not changed.'));
        redirect(url('onboarding', ['a' => 'templates']));

    default:
        abort(404);
}
