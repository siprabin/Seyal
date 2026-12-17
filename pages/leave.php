<?php
/**
 * Leave: my balances and requests, applying, approving (manager or HR), cancelling,
 * HR's view of everyone's requests and balances, balance adjustments, and leave types.
 */
declare(strict_types=1);

if (!daylog_enabled_for(user())) {
    abort(403);
}

/** Leave year from the request, else the current one. */
function lv_year(): int
{
    $y = input_int('year');
    return $y && $y > 2000 && $y < 2100 ? $y : leave_year(today());
}

/** Ids of people whose requests the user may list, or null for everyone. */
function lv_scope_ids(): ?array
{
    return hr_can_view() ? null : team_member_ids();
}

/** Read and check the request form. Returns [type, from, to, half, reason, errors, days]. */
function lv_form(int $userId): array
{
    $type = row('SELECT * FROM leave_types WHERE id = ?', [input_int('leave_type_id') ?? 0]);
    $from = input_date('from_date');
    $to = input_date('to_date') ?? $from;
    $half = (string)input('half_day', 'none');
    if (!isset(leave_halves()[$half])) {
        $half = 'none';
    }
    $reason = mb_substr(trim((string)input('reason', '')), 0, 2000) ?: null;
    [$errors, $days] = leave_validate($userId, $type, $from, $to, $half);
    return [$type, $from, $to, $half, $reason, $errors, $days];
}

switch ($action) {
    case 'index':
        $year = lv_year();
        leave_accrue_person(uid());
        [$yFrom, $yTo] = leave_year_range($year);
        render('leave/index', [
            'pageTitle' => t('My leave'), 'year' => $year,
            'balances' => leave_balances(uid(), $year),
            'requests' => rows(
                'SELECT lr.*, lt.code AS type_code, lt.name AS type_name, d.name AS decided_by_name FROM leave_requests lr
                 JOIN leave_types lt ON lt.id = lr.leave_type_id LEFT JOIN users d ON d.id = lr.decided_by
                 WHERE lr.user_id = ? AND lr.from_date BETWEEN ? AND ? ORDER BY lr.from_date DESC',
                [uid(), $yFrom, $yTo]
            ),
            'waiting' => leave_waiting_count(),
            'approver' => leave_approver_for(uid()),
            'upcomingHolidays' => array_slice(array_filter(holidays(), fn($d) => $d >= today(), ARRAY_FILTER_USE_KEY), 0, 5, true),
        ]);
        break;

    case 'apply':
        if (is_post()) {
            [$type, $from, $to, $half, $reason, $errors, $days] = lv_form(uid());
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                remember_old();
                redirect(url('leave', ['a' => 'apply']));
            }
            $id = leave_create(uid(), $type, $from, $to, $half, $days, $reason);
            $approver = leave_approver_for(uid());
            flash('success', $approver ? t('Your request was sent to :name.', ['name' => $approver['name']]) : t('Your request was sent to HR.'));
            redirect(url('leave', ['a' => 'view', 'id' => $id]));
        }
        leave_accrue_person(uid());
        render('leave/apply', [
            'pageTitle' => t('Apply for leave'), 'types' => leave_types(true),
            'balances' => leave_balances(uid(), leave_year(today())), 'approver' => leave_approver_for(uid()),
        ]);
        break;

    case 'view':
        $req = leave_request((int)input('id')) ?? abort(404);
        if (!leave_can_view($req)) {
            abort(403);
        }
        $canDecide = $req['status'] === 'pending' && can_decide_for((int)$req['user_id']);
        render('leave/view', [
            'pageTitle' => t('Leave request'), 'req' => $req,
            'canDecide' => $canDecide, 'canCancel' => leave_can_cancel($req),
            'balance' => leave_balances((int)$req['user_id'], leave_year($req['from_date']))[(int)$req['leave_type_id']] ?? null,
            'others' => $canDecide ? rows(
                "SELECT lr.from_date, lr.to_date, lr.half_day, lr.status, u.name, lt.code AS type_code FROM leave_requests lr
                 JOIN users u ON u.id = lr.user_id JOIN leave_types lt ON lt.id = lr.leave_type_id
                 WHERE lr.status IN ('pending','approved') AND lr.id <> ? AND lr.from_date <= ? AND lr.to_date >= ?
                   AND (u.reports_to = ? OR u.department_id = ?) ORDER BY lr.from_date LIMIT 20",
                [$req['id'], $req['to_date'], $req['from_date'], $req['reports_to'] ?? 0, $req['department_id'] ?? 0]
            ) : [],
            'history' => rows("SELECT * FROM audit_log WHERE entity_type = 'leave' AND entity_id = ? ORDER BY id DESC LIMIT 20", [$req['id']]),
        ]);
        break;

    case 'decide':
        if (!is_post()) {
            abort(405);
        }
        $req = leave_request((int)input('id')) ?? abort(404);
        $back = url('leave', ['a' => 'view', 'id' => $req['id']]);
        if ($req['status'] !== 'pending') {
            flash('warning', t('This request was already decided.'));
            redirect($back);
        }
        if (!can_decide_for((int)$req['user_id'])) {
            abort(403);
        }
        $note = mb_substr(trim((string)input('note', '')), 0, 500) ?: null;
        if (input('decision') === 'approve') {
            // Check again: the balance or the days may have changed since the request was sent.
            [$errors] = leave_validate((int)$req['user_id'], row('SELECT * FROM leave_types WHERE id = ?', [$req['leave_type_id']]),
                $req['from_date'], $req['to_date'], $req['half_day'], (int)$req['id']);
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                redirect($back);
            }
            leave_approve($req, $note);
            flash('success', t('Leave approved.'));
        } else {
            if (!$note) {
                flash('danger', t('Please say why you are rejecting it.'));
                redirect($back);
            }
            leave_reject($req, $note);
            flash('success', t('Leave rejected.'));
        }
        redirect(input('back') === 'approvals' ? url('leave', ['a' => 'approvals']) : $back);

    case 'cancel':
        if (!is_post()) {
            abort(405);
        }
        $req = leave_request((int)input('id')) ?? abort(404);
        if (!leave_can_cancel($req)) {
            abort(403);
        }
        leave_cancel($req, mb_substr(trim((string)input('note', '')), 0, 500) ?: null);
        flash('success', t('Leave cancelled.'));
        redirect(url('leave', ['a' => 'view', 'id' => $req['id']]));

    case 'approvals':
        $waiting = leave_requests_waiting();
        if (!$waiting && !team_member_ids() && !hr_can_manage()) {
            abort(403);
        }
        render('leave/approvals', ['pageTitle' => t('Leave to approve'), 'waiting' => $waiting, 'corrections' => count(attendance_requests_waiting())]);
        break;

    case 'requests':
        $ids = lv_scope_ids();
        if ($ids === []) {
            abort(403);
        }
        $f = [
            'status' => (string)input('status', 'all'), 'type' => input_int('type'), 'q' => trim((string)input('q', '')),
            'month' => preg_match('/^\d{4}-\d{2}$/', (string)input('month', '')) ? (string)input('month') : date('Y-m'),
        ];
        $mFrom = $f['month'] . '-01';
        $where = ['lr.from_date <= ?', 'lr.to_date >= ?'];
        $params = [date('Y-m-t', strtotime($mFrom)), $mFrom];
        if ($ids !== null) {
            $where[] = 'lr.user_id IN (' . in_list($ids) . ')';
            $params = array_merge($params, $ids);
        }
        if (isset(leave_statuses()[$f['status']])) {
            $where[] = 'lr.status = ?';
            $params[] = $f['status'];
        }
        if ($f['type']) {
            $where[] = 'lr.leave_type_id = ?';
            $params[] = $f['type'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
            array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        render('leave/requests', [
            'pageTitle' => t('Leave requests'), 'f' => $f, 'types' => leave_types(),
            'list' => rows('SELECT lr.*, u.name, lt.code AS type_code, lt.name AS type_name FROM leave_requests lr
                            JOIN users u ON u.id = lr.user_id JOIN leave_types lt ON lt.id = lr.leave_type_id
                            WHERE ' . implode(' AND ', $where) . ' ORDER BY lr.from_date, u.name LIMIT 500', $params),
        ]);
        break;

    case 'balances':
        if (!hr_can_view()) {
            abort(403);
        }
        $year = lv_year();
        $people = attendance_users(min(today(), leave_year_range($year)[1]));
        $q = trim((string)input('q', ''));
        if ($q !== '') {
            $people = array_values(array_filter($people, fn($p) => mb_stripos($p['name'] . ' ' . $p['email'] . ' ' . $p['employee_code'], $q) !== false));
        }
        $table = [];
        foreach ($people as $p) {
            leave_accrue_person((int)$p['id']);
            $table[(int)$p['id']] = leave_balances((int)$p['id'], $year);
        }
        if (input('export')) {
            $types = leave_types(true);
            $headers = [t('Name'), t('Employee ID')];
            foreach ($types as $t) {
                array_push($headers, $t['code'] . ' ' . t('Credited'), $t['code'] . ' ' . t('Taken'), $t['code'] . ' ' . t('Balance'));
            }
            $out = [];
            foreach ($people as $p) {
                $r = [$p['name'], (string)$p['employee_code']];
                foreach ($types as $t) {
                    $b = $table[(int)$p['id']][(int)$t['id']] ?? ['credited' => 0, 'taken' => 0, 'balance' => 0];
                    array_push($r, $b['credited'], $b['taken'], $b['balance']);
                }
                $out[] = $r;
            }
            audit('leave', null, leave_year_label($year), 'export', count($out) . ' people');
            export_xlsx('leave-balances-' . $year, t('Leave balances'), $headers, $out);
        }
        render('leave/balances', ['pageTitle' => t('Leave balances'), 'year' => $year, 'people' => $people, 'table' => $table, 'types' => leave_types(true), 'q' => $q]);
        break;

    case 'person':
        $userId = (int)input('id');
        if (!hr_can_view() && !in_array($userId, team_member_ids(), true) && $userId !== uid()) {
            abort(403);
        }
        $person = row('SELECT u.id, u.name, u.email, u.designation, e.employee_code, e.joining_date, e.exit_date FROM users u LEFT JOIN hr_employment e ON e.user_id = u.id WHERE u.id = ?', [$userId]) ?? abort(404);
        $year = lv_year();
        leave_accrue_person($userId);
        render('leave/person', [
            'pageTitle' => $person['name'] . ' — ' . t('Leave'), 'person' => $person, 'year' => $year,
            'balances' => leave_balances($userId, $year), 'types' => leave_types(true),
            'ledger' => rows('SELECT ll.*, lt.code, u.name AS by_name FROM leave_ledger ll JOIN leave_types lt ON lt.id = ll.leave_type_id
                              LEFT JOIN users u ON u.id = ll.created_by WHERE ll.user_id = ? AND ll.leave_year = ? ORDER BY ll.created_at, ll.id', [$userId, $year]),
            'canManage' => hr_can_manage() && $userId !== uid(),
        ]);
        break;

    case 'adjust':
        if (!is_post()) {
            abort(405);
        }
        $userId = (int)input('user');
        if (!hr_can_manage() || $userId === uid()) {
            abort(403);
        }
        $type = row('SELECT * FROM leave_types WHERE id = ?', [input_int('leave_type_id') ?? 0]);
        $days = round((float)str_replace(',', '.', (string)input('days', '0')) * 2) / 2;
        $note = mb_substr(trim((string)input('note', '')), 0, 255);
        $year = lv_year();
        $back = url('leave', ['a' => 'person', 'id' => $userId, 'year' => $year]);
        if (!$type || $days == 0 || abs($days) > 365 || $note === '') {
            flash('danger', t('Choose the leave type, the days to add (or a minus number to take away), and a reason.'));
            redirect($back);
        }
        insert('leave_ledger', [
            'user_id' => $userId, 'leave_type_id' => $type['id'], 'leave_year' => $year, 'kind' => 'adjust',
            'days' => $days, 'note' => $note, 'created_by' => uid(), 'created_at' => now(),
        ]);
        audit('leave', null, user_name($userId) . ' — ' . $type['code'] . ' ' . leave_year_label($year), 'adjust', ($days > 0 ? '+' : '') . fmt_days($days) . ': ' . $note);
        flash('success', t('Balance updated.'));
        redirect($back);

    case 'add_for':
        if (!is_post()) {
            abort(405);
        }
        $userId = (int)input('user');
        if (!hr_can_manage() || $userId === uid()) {
            abort(403);
        }
        [$type, $from, $to, $half, $reason, $errors, $days] = lv_form($userId);
        $back = url('leave', ['a' => 'person', 'id' => $userId]);
        if ($errors) {
            foreach ($errors as $err) {
                flash('danger', $err);
            }
            remember_old();
            redirect($back);
        }
        $id = leave_create($userId, $type, $from, $to, $half, $days, $reason, uid());
        flash('success', t('Leave added and approved.'));
        redirect(url('leave', ['a' => 'view', 'id' => $id]));

    case 'types':
        if (!hr_can_manage()) {
            abort(403);
        }
        if (is_post()) {
            $rowsIn = (array)($_POST['types'] ?? []);
            $errors = [];
            $codes = [];
            $clean = [];
            foreach ($rowsIn as $key => $r) {
                $code = strtoupper(trim((string)($r['code'] ?? '')));
                $name = mb_substr(trim((string)($r['name'] ?? '')), 0, 60);
                if ($code === '' && $name === '') {
                    continue;
                }
                if (!preg_match('/^[A-Z0-9]{1,10}$/', $code)) {
                    $errors[] = t('Code ":code": use 1 to 10 letters or digits.', ['code' => $code]);
                    continue;
                }
                if (isset($codes[$code])) {
                    $errors[] = t('The code :code is used twice.', ['code' => $code]);
                    continue;
                }
                $codes[$code] = true;
                if ($name === '') {
                    $errors[] = t('Please give :code a name.', ['code' => $code]);
                    continue;
                }
                // A working day (work from home) is never loss of pay.
                $work = !empty($r['is_work']) ? 1 : 0;
                $paid = $work || !empty($r['is_paid']) ? 1 : 0;
                $accrual = in_array($r['accrual'] ?? '', ['yearly', 'monthly', 'none'], true) ? $r['accrual'] : 'none';
                $clean[] = [
                    'id' => ctype_digit((string)$key) ? (int)$key : null, 'code' => $code, 'name' => $name, 'is_paid' => $paid, 'is_work' => $work,
                    'monthly_limit' => max(0, min(31, round((float)($r['monthly_limit'] ?? 0) * 2) / 2)),
                    'yearly_quota' => max(0, min(365, round((float)($r['yearly_quota'] ?? 0) * 2) / 2)),
                    'accrual' => $paid ? $accrual : 'none',
                    'carry_forward_max' => max(0, min(365, round((float)($r['carry_forward_max'] ?? 0) * 2) / 2)),
                    'allow_half_day' => !empty($r['allow_half_day']) ? 1 : 0, 'is_active' => !empty($r['is_active']) ? 1 : 0,
                ];
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                redirect(url('leave', ['a' => 'types']));
            }
            $existing = [];
            foreach (leave_types() as $t) {
                $existing[(int)$t['id']] = $t;
            }
            $order = 0;
            foreach ($clean as $c) {
                $id = $c['id'];
                unset($c['id']);
                $c['sort_order'] = ++$order;
                if ($id && isset($existing[$id])) {
                    $changed = array_filter($c, fn($v, $k) => (string)$existing[$id][$k] !== (string)$v && $k !== 'sort_order', ARRAY_FILTER_USE_BOTH);
                    update('leave_types', $c + ['updated_at' => now()], ['id' => $id]);
                    if ($changed) {
                        audit('leave_type', $id, $c['code'], 'update', implode(', ', array_keys($changed)));
                    }
                } elseif (!val('SELECT 1 FROM leave_types WHERE code = ?', [$c['code']])) {
                    $id = insert('leave_types', $c + ['created_at' => now()]);
                    audit('leave_type', $id, $c['code'], 'create', $c['name']);
                }
            }
            flash('success', t('Leave types saved.'));
            redirect(url('leave', ['a' => 'types']));
        }
        render('leave/types', ['pageTitle' => t('Leave types'), 'types' => leave_types()]);
        break;

    default:
        abort(404);
}
