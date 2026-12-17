<?php
/**
 * Attendance: the monthly sheet (HR: everyone; managers: their team), HR corrections of single days,
 * locking a month for payroll, Excel export, requests to correct a day, holidays and attendance settings.
 */
declare(strict_types=1);

/** "YYYY-MM" from the request, else this month. */
function att_month(): string
{
    $m = (string)input('month', '');
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m');
}

/** Ids of the people the current user may see on the sheet, or null for everyone. */
function att_scope_ids(): ?array
{
    return hr_can_view() || attendance_can_manage() ? null : team_member_ids();
}

function att_can_see(int $userId): bool
{
    $ids = att_scope_ids();
    return $ids === null || in_array($userId, $ids, true);
}

function att_month_label(string $month): string
{
    return t(date('F', strtotime($month . '-01'))) . ' ' . substr($month, 0, 4);
}

$waitingCorrections = fn() => attendance_requests_waiting();

switch ($action) {
    case 'index':
    case 'export':
        if (!attendance_can_view()) {
            abort(403);
        }
        $month = att_month();
        $deptId = input_int('department');
        $q = trim((string)input('q', ''));
        $people = attendance_month_people($month, att_scope_ids());
        if ($deptId) {
            $people = array_values(array_filter($people, fn($p) => (int)$p['department_id'] === $deptId));
        }
        if ($q !== '') {
            $people = array_values(array_filter($people, fn($p) => mb_stripos($p['name'] . ' ' . $p['email'] . ' ' . $p['employee_code'], $q) !== false));
        }
        $sheet = attendance_month($month, $people);
        $from = $month . '-01';
        $dates = [];
        for ($d = $from; $d <= date('Y-m-t', strtotime($from)); $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $dates[] = $d;
        }
        if ($action === 'export') {
            $headers = array_merge([t('Name'), t('Employee ID')], array_map(fn($d) => (int)substr($d, 8, 2), $dates),
                [t('Present'), t('Half days'), t('Absent'), t('Paid leave'), t('Unpaid (LOP)'), t('Holidays and weekly offs'), t('Late starts'), t('Payable days')]);
            $out = [];
            foreach ($people as $p) {
                $s = $sheet[(int)$p['id']];
                $tot = $s['totals'];
                $out[] = array_merge([$p['name'], (string)$p['employee_code']], array_map(fn($d) => $s['days'][$d]['code'] . ($s['days'][$d]['away'] && $s['days'][$d]['code'] !== $s['days'][$d]['away'] ? ' (' . $s['days'][$d]['away'] . ')' : ''), $dates),
                    [$tot['present'], $tot['half'], $tot['absent'], $tot['leave'], $tot['lop'], $tot['off'], $tot['late'], $tot['pay']]);
            }
            audit('attendance', null, $month, 'export', count($out) . ' people');
            export_xlsx('attendance-' . $month, att_month_label($month), $headers, $out);
        }
        $deptIds = array_unique(array_filter(array_map(fn($p) => (int)$p['department_id'], attendance_month_people($month, att_scope_ids()))));
        render('attendance/index', [
            'pageTitle' => t('Attendance'), 'month' => $month, 'people' => $people, 'sheet' => $sheet, 'dates' => $dates,
            'locked' => attendance_locked($from), 'lock' => row('SELECT al.*, u.name FROM attendance_locks al LEFT JOIN users u ON u.id = al.locked_by WHERE al.month = ?', [$month]),
            'departments' => $deptIds ? rows('SELECT id, name FROM departments WHERE id IN (' . in_list($deptIds) . ') ORDER BY name', array_values($deptIds)) : [],
            'deptId' => $deptId, 'q' => $q, 'waiting' => count($waitingCorrections()),
        ]);
        break;

    case 'cell':
        $userId = (int)input('user');
        $date = input_date('date') ?? abort(404);
        if (!attendance_can_view() || !att_can_see($userId)) {
            abort(403);
        }
        $person = attendance_month_people(substr($date, 0, 7), [$userId])[0] ?? abort(404);
        $day = get_work_day($userId, $date);
        $override = row('SELECT ao.*, u.name AS set_by_name FROM attendance_overrides ao LEFT JOIN users u ON u.id = ao.set_by WHERE ao.user_id = ? AND ao.att_date = ?', [$userId, $date]);
        $types = leave_types_by_id();
        $away = work_away_days([$userId], $date, $date)[$userId][$date] ?? null;
        render('attendance/cell', [
            'pageTitle' => $person['name'] . ' — ' . fmt_date($date),
            'person' => $person, 'date' => $date, 'day' => $day, 'override' => $override,
            'result' => attendance_mark_away(attendance_classify($date, $day, $override['code'] ?? null, $types, $person), $away),
            'recorded' => attendance_mark_away(attendance_classify($date, $day, null, $types, $person), $away),
            'leave' => $day && $day['leave_request_id'] ? leave_request((int)$day['leave_request_id']) : ($away ? leave_request($away['request_id']) : null),
            'corrections' => rows('SELECT ar.*, u.name AS decided_by_name FROM attendance_requests ar LEFT JOIN users u ON u.id = ar.decided_by WHERE ar.user_id = ? AND ar.work_date = ? ORDER BY ar.id DESC', [$userId, $date]),
            'canEdit' => attendance_can_manage() && !attendance_locked($date) && $date <= today(),
            'history' => rows("SELECT * FROM audit_log WHERE entity_type = 'attendance' AND entity_id = ? AND field = 'override' AND entity_label LIKE ? ORDER BY id DESC LIMIT 20", [$userId, '%' . $date . '%']),
        ]);
        break;

    case 'override':
        if (!is_post()) {
            abort(405);
        }
        if (!attendance_can_manage()) {
            abort(403);
        }
        $userId = (int)input('user');
        $date = input_date('date') ?? abort(404);
        $back = url('attendance', ['a' => 'cell', 'user' => $userId, 'date' => $date]);
        if (attendance_locked($date)) {
            flash('danger', t('Attendance for this month is locked for payroll. Unlock it first.'));
            redirect($back);
        }
        $code = (string)input('code', '');
        $note = mb_substr(trim((string)input('note', '')), 0, 255);
        $label = user_name($userId) . ' — ' . $date;
        $old = val('SELECT code FROM attendance_overrides WHERE user_id = ? AND att_date = ?', [$userId, $date]);
        if ($code === '') {
            q('DELETE FROM attendance_overrides WHERE user_id = ? AND att_date = ?', [$userId, $date]);
            if ($old) {
                audit_raw(uid(), user()['name'], 'attendance', $userId, $label, 'update', 'override', (string)$old, '', $note ?: null);
            }
            flash('success', t('The day counts as recorded again.'));
        } elseif (!in_array($code, ['P', 'HD', 'A'], true) || $date > today()) {
            flash('danger', t('Please choose how the day should count.'));
        } elseif ($note === '') {
            flash('danger', t('Please give a reason for the change.'));
        } else {
            q('INSERT INTO attendance_overrides (user_id, att_date, code, note, set_by, set_at) VALUES (?, ?, ?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE code = VALUES(code), note = VALUES(note), set_by = VALUES(set_by), set_at = VALUES(set_at)',
                [$userId, $date, $code, $note, uid(), now()]);
            audit_raw(uid(), user()['name'], 'attendance', $userId, $label, 'update', 'override', (string)($old ?: ''), $code, $note);
            flash('success', t('Saved.'));
        }
        redirect($back);

    case 'lock':
    case 'unlock':
        if (!is_post()) {
            abort(405);
        }
        if (!attendance_can_manage()) {
            abort(403);
        }
        $month = att_month();
        $back = url('attendance', ['month' => $month]);
        if ($action === 'lock') {
            if ($month >= date('Y-m')) {
                flash('warning', t('A month can be locked once it is over.'));
                redirect($back);
            }
            $pending = (int)val("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending' AND from_date <= ? AND to_date >= ?", [date('Y-m-t', strtotime($month . '-01')), $month . '-01'])
                + (int)val("SELECT COUNT(*) FROM attendance_requests WHERE status = 'pending' AND work_date BETWEEN ? AND ?", [$month . '-01', date('Y-m-t', strtotime($month . '-01'))]);
            if ($pending && !input('confirm_pending')) {
                flash('warning', t(':n leave or correction request(s) for this month are still waiting. Decide them first, or tick "Lock anyway".', ['n' => $pending]));
                redirect($back);
            }
            q('INSERT IGNORE INTO attendance_locks (month, locked_by, locked_at) VALUES (?, ?, ?)', [$month, uid(), now()]);
            audit('attendance', null, $month, 'lock');
            flash('success', t('Attendance for :month is locked.', ['month' => att_month_label($month)]));
        } else {
            $payStatus = val("SELECT status FROM payroll_runs WHERE month = ? AND status <> 'draft'", [$month]);
            if ($payStatus) {
                flash('danger', $payStatus === 'locked'
                    ? t('The payroll for :month is locked, so its attendance stays locked.', ['month' => att_month_label($month)])
                    : t('The payroll for :month is approved. Move it back to draft first.', ['month' => att_month_label($month)]));
                redirect($back);
            }
            q('DELETE FROM attendance_locks WHERE month = ?', [$month]);
            audit('attendance', null, $month, 'unlock', trim((string)input('reason', '')) ?: null);
            flash('success', t('Attendance for :month is unlocked. Lock it again when you are done.', ['month' => att_month_label($month)]));
        }
        redirect($back);

    /* ----- Corrections (forgot to start or close) ----- */

    case 'correction':
        if (!is_post()) {
            abort(405);
        }
        $date = input_date('date') ?? abort(404);
        $back = url('myday', ['date' => $date]);
        $start = (string)input('start_time', '');
        $close = (string)input('close_time', '');
        $reason = mb_substr(trim((string)input('reason', '')), 0, 1000);
        $day = get_work_day(uid(), $date);
        $errors = [];
        if ($date >= today() || !is_working_day($date)) {
            $errors[] = t('You can ask to correct a past working day only.');
        } elseif (attendance_locked($date)) {
            $errors[] = t('Attendance for this month is locked for payroll. Please ask HR.');
        } elseif ($day && $day['status'] === 'leave' && !$day['leave_half']) {
            $errors[] = t('You were on leave that day. Cancel the leave instead.');
        } elseif ($day && $day['status'] === 'open') {
            $errors[] = t('This day is open. Close it from My Day.');
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $close)) {
            $errors[] = t('Please enter the start and close times.');
        } elseif ($close <= $start) {
            $errors[] = t('The close time must be after the start time.');
        }
        if ($reason === '') {
            $errors[] = t('Please give a reason.');
        }
        if (val("SELECT 1 FROM attendance_requests WHERE user_id = ? AND work_date = ? AND status = 'pending'", [uid(), $date])) {
            $errors[] = t('A request for this day is already waiting.');
        }
        if ($errors) {
            foreach ($errors as $err) {
                flash('danger', $err);
            }
            remember_old();
            redirect($back);
        }
        $approver = leave_approver_for(uid());
        $id = insert('attendance_requests', [
            'user_id' => uid(), 'work_date' => $date, 'start_time' => $start . ':00', 'close_time' => $close . ':00', 'reason' => $reason,
            'status' => 'pending', 'approver_id' => $approver['id'] ?? null, 'created_at' => now(),
        ]);
        audit('workday', $day ? (int)$day['id'] : null, user()['name'] . ' — ' . $date, 'request_correction', "$start–$close: $reason");
        if ($approver) {
            $me = user();
            hr_request_mail($approver, 'attendance_request', $id, function () use ($me, $date, $start, $close, $reason) {
                $subject = t(':name asks to correct their day of :date', ['name' => $me['name'], 'date' => fmt_date($date)]);
                $html = '<p>' . e($subject) . ': <strong class="ltr">' . e($start . ' – ' . $close) . '</strong></p><p>' . nl2br(e($reason)) . '</p>'
                    . '<p><a href="' . e(app_link(['p' => 'attendance', 'a' => 'corrections'])) . '">' . e(t('Approve or reject')) . '</a></p>';
                return [$subject, $html];
            });
        }
        flash('success', $approver ? t('Request sent to :name.', ['name' => $approver['name']]) : t('Request sent to HR.'));
        redirect($back);

    case 'correction_cancel':
        if (!is_post()) {
            abort(405);
        }
        $req = row("SELECT * FROM attendance_requests WHERE id = ? AND user_id = ? AND status = 'pending'", [(int)input('id'), uid()]) ?? abort(404);
        update('attendance_requests', ['status' => 'cancelled'], ['id' => $req['id']]);
        flash('success', t('Request cancelled.'));
        redirect(url('myday', ['date' => $req['work_date']]));

    case 'corrections':
        $waiting = $waitingCorrections();
        $team = team_member_ids();
        if (!$waiting && !$team && !hr_can_manage()) {
            abort(403);
        }
        $recentScope = hr_can_view() ? '1 = 1' : ($team ? 'ar.user_id IN (' . in_list($team) . ')' : '0 = 1');
        $recent = rows("SELECT ar.*, u.name, d.name AS decided_by_name FROM attendance_requests ar JOIN users u ON u.id = ar.user_id
                        LEFT JOIN users d ON d.id = ar.decided_by
                        WHERE ar.status IN ('approved','rejected') AND $recentScope ORDER BY ar.decided_at DESC LIMIT 30", hr_can_view() ? [] : $team);
        render('attendance/corrections', ['pageTitle' => t('Day corrections'), 'waiting' => $waiting, 'recent' => $recent]);
        break;

    case 'correction_decide':
        if (!is_post()) {
            abort(405);
        }
        $req = row("SELECT ar.*, u.name, u.email, u.lang FROM attendance_requests ar JOIN users u ON u.id = ar.user_id WHERE ar.id = ? AND ar.status = 'pending'", [(int)input('id')]) ?? abort(404);
        if (!can_decide_for((int)$req['user_id'])) {
            abort(403);
        }
        $approve = input('decision') === 'approve';
        $note = mb_substr(trim((string)input('note', '')), 0, 500);
        $back = url('attendance', ['a' => 'corrections']);
        if (attendance_locked($req['work_date'])) {
            flash('danger', t('Attendance for this month is locked for payroll. Unlock it first.'));
            redirect($back);
        }
        if (!$approve && $note === '') {
            flash('danger', t('Please say why you are rejecting it.'));
            redirect($back);
        }
        update('attendance_requests', ['status' => $approve ? 'approved' : 'rejected', 'decided_by' => uid(), 'decided_at' => now(), 'decision_note' => $note ?: null], ['id' => $req['id']]);
        if ($approve) {
            attendance_apply_correction($req);
        }
        hr_request_mail(['id' => $req['user_id'], 'name' => $req['name'], 'email' => $req['email'], 'lang' => $req['lang']], 'attendance_decision', (int)$req['id'],
            function () use ($req, $approve, $note) {
                $subject = $approve ? t('Your day of :date was corrected', ['date' => fmt_date($req['work_date'])])
                    : t('Your correction for :date was rejected', ['date' => fmt_date($req['work_date'])]);
                return [$subject, '<p>' . e($subject) . '</p>' . ($note !== '' ? '<p>' . nl2br(e($note)) . '</p>' : '')];
            });
        flash('success', $approve ? t('Approved. The day is corrected.') : t('Rejected.'));
        redirect($back);

    /* ----- Holidays and settings ----- */

    case 'holidays':
        if (!attendance_can_manage()) {
            abort(403);
        }
        $year = (int)(input_int('year') ?: date('Y'));
        if (is_post()) {
            $date = input_date('holiday_date');
            $name = mb_substr(trim((string)input('name', '')), 0, 100);
            if (!$date || $name === '') {
                flash('danger', t('Please enter the date and the name of the holiday.'));
                remember_old();
            } elseif (isset(holidays()[$date])) {
                flash('danger', t(':date is already a holiday.', ['date' => fmt_date($date)]));
                remember_old();
            } elseif (attendance_locked($date)) {
                flash('danger', t('Attendance for this month is locked for payroll. Unlock it first.'));
            } else {
                $id = insert('holidays', ['holiday_date' => $date, 'name' => $name, 'created_at' => now()]);
                audit('holiday', $id, "$date $name", 'create');
                flash('success', t('Holiday added.'));
                $year = (int)substr($date, 0, 4);
            }
            redirect(url('attendance', ['a' => 'holidays', 'year' => $year]));
        }
        render('attendance/holidays', [
            'pageTitle' => t('Holidays'), 'year' => $year,
            'list' => rows('SELECT * FROM holidays WHERE YEAR(holiday_date) = ? ORDER BY holiday_date', [$year]),
        ]);
        break;

    case 'holiday_delete':
        if (!is_post()) {
            abort(405);
        }
        if (!attendance_can_manage()) {
            abort(403);
        }
        $h = row('SELECT * FROM holidays WHERE id = ?', [(int)input('id')]) ?? abort(404);
        if (attendance_locked($h['holiday_date'])) {
            flash('danger', t('Attendance for this month is locked for payroll. Unlock it first.'));
        } else {
            q('DELETE FROM holidays WHERE id = ?', [$h['id']]);
            audit('holiday', (int)$h['id'], $h['holiday_date'] . ' ' . $h['name'], 'delete');
            flash('success', t('Holiday removed.'));
        }
        redirect(url('attendance', ['a' => 'holidays', 'year' => substr($h['holiday_date'], 0, 4)]));

    case 'settings':
        if (!attendance_can_manage()) {
            abort(403);
        }
        if (is_post()) {
            $time = fn($k, $d) => preg_match('/^\d{2}:\d{2}$/', (string)input($k)) ? (string)input($k) : $d;
            $days = array_values(array_intersect(array_map('intval', (array)($_POST['working_days'] ?? [])), range(1, 7)));
            $full = $time('full_day_hours', '08:00');
            $half = $time('half_day_hours', '04:00');
            if ($full !== '00:00' && $half > $full) {
                flash('danger', t('A half day cannot need more hours than a full day.'));
                redirect(url('attendance', ['a' => 'settings']));
            }
            if (!$days) {
                flash('danger', t('Choose at least one working day.'));
                redirect(url('attendance', ['a' => 'settings']));
            }
            // Balances are kept per leave year, so its start can only move before any leave is taken or adjusted.
            // Automatic credits are then worked out again for the new year.
            $yearStart = (string)max(1, min(12, (int)input('leave_year_start', 1)));
            if ($yearStart !== (string)leave_year_start_month()) {
                if (val("SELECT 1 FROM leave_ledger WHERE kind IN ('taken','cancel','adjust') LIMIT 1")) {
                    flash('danger', t('The leave year cannot be changed after leave has been taken or adjusted.'));
                    redirect(url('attendance', ['a' => 'settings']));
                }
                q("DELETE FROM leave_ledger WHERE kind IN ('accrual','carry')");
                set_setting('leave_accrued_on', '');
            }
            save_settings([
                'attendance_scope' => input('attendance_scope') === 'daylog' ? 'daylog' : 'all',
                'working_days'     => implode(',', $days),
                'late_after'       => $time('late_after', late_after_time()),
                'full_day_hours'   => $full,
                'half_day_hours'   => $half,
                'leave_year_start' => $yearStart,
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('attendance', ['a' => 'settings']));
        }
        render('attendance/settings', ['pageTitle' => t('Attendance settings')]);
        break;

    default:
        abort(404);
}
