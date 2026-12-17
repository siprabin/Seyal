<?php
/**
 * Leave: types, the leave year, balances (from the leave_ledger), accrual, requests with approval,
 * and writing approved leave onto the days (work_days rows with status "leave").
 */
declare(strict_types=1);

/* ---------- Types ---------- */

function leave_types(bool $activeOnly = false): array
{
    return rows('SELECT * FROM leave_types' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, name');
}

function leave_types_by_id(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (leave_types() as $t) {
                $cache[(int)$t['id']] = $t;
            }
        } catch (PDOException $e) {
        }
    }
    return $cache;
}

/** Does this type keep a balance? Paid leave does; a working-day type (work from home) only when days are credited. */
function leave_has_balance(array $type): bool
{
    return !empty($type['is_work']) ? $type['accrual'] !== 'none' : (bool)$type['is_paid'];
}

/** Days of a type someone has taken or asked for in one calendar month ("YYYY-MM"). */
function leave_month_used(int $userId, int $typeId, string $month, ?int $exceptId = null): float
{
    $mFrom = $month . '-01';
    $mTo = date('Y-m-t', strtotime($mFrom));
    $n = 0.0;
    foreach (rows("SELECT from_date, to_date, half_day FROM leave_requests WHERE user_id = ? AND leave_type_id = ? AND status IN ('pending','approved')
                   AND from_date <= ? AND to_date >= ? AND id <> ?", [$userId, $typeId, $mTo, $mFrom, $exceptId ?? 0]) as $r) {
        $n += leave_days_count(max($r['from_date'], $mFrom), min($r['to_date'], $mTo), $r['half_day']);
    }
    return $n;
}

/** "December 2026" for "2026-12". */
function leave_month_label(string $month): string
{
    return month_names()[(int)substr($month, 5, 2)] . ' ' . substr($month, 0, 4);
}

/**
 * Approved working-day requests (e.g. work from home) of some people between two dates:
 * [userId => [date => ['type' => row, 'half' => null|'first'|'second', 'request_id' => id]]]. Working days only.
 */
function work_away_days(array $userIds, string $from, string $to): array
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds) {
        return [];
    }
    $types = leave_types_by_id();
    $out = [];
    try {
        $reqs = rows("SELECT lr.id, lr.user_id, lr.leave_type_id, lr.from_date, lr.to_date, lr.half_day FROM leave_requests lr
                      JOIN leave_types lt ON lt.id = lr.leave_type_id
                      WHERE lt.is_work = 1 AND lr.status = 'approved' AND lr.from_date <= ? AND lr.to_date >= ? AND lr.user_id IN (" . in_list($userIds) . ')',
            array_merge([$to, $from], $userIds));
    } catch (PDOException $e) {
        return [];
    }
    foreach ($reqs as $r) {
        foreach (working_days_in(max($r['from_date'], $from), min($r['to_date'], $to)) as $d) {
            $out[(int)$r['user_id']][$d] = [
                'type' => $types[(int)$r['leave_type_id']] ?? null,
                'half' => $r['half_day'] !== 'none' ? $r['half_day'] : null,
                'request_id' => (int)$r['id'],
            ];
        }
    }
    return $out;
}

function leave_accruals(): array
{
    return [
        'yearly'  => t('All at the start of the leave year'),
        'monthly' => t('A twelfth every month'),
        'none'    => t('Only what HR adds'),
    ];
}

function leave_halves(): array
{
    return ['none' => t('Full day'), 'first' => t('First half'), 'second' => t('Second half')];
}

function leave_statuses(): array
{
    return attendance_request_statuses();
}

/* ---------- Leave year ---------- */

/** The leave year a date falls in, named by the calendar year it starts in. */
function leave_year(string $date): int
{
    $y = (int)substr($date, 0, 4);
    return (int)substr($date, 5, 2) >= leave_year_start_month() ? $y : $y - 1;
}

/** [first day, last day] of a leave year. */
function leave_year_range(int $year): array
{
    $from = sprintf('%04d-%02d-01', $year, leave_year_start_month());
    return [$from, date('Y-m-d', strtotime($from . ' +1 year -1 day'))];
}

/** "2027", or "2027–28" when the leave year does not start in January. */
function leave_year_label(int $year): string
{
    return leave_year_start_month() === 1 ? (string)$year : $year . '–' . substr((string)($year + 1), 2);
}

/* ---------- Accrual and balances ---------- */

/**
 * The person's first and last employed dates from their employee record. Without a joining date they are
 * treated as employed from before any leave year (full quotas): a new login is not a new employee.
 */
function leave_employment(int $userId): array
{
    $r = row('SELECT joining_date, exit_date FROM hr_employment WHERE user_id = ?', [$userId]);
    return [
        'from' => $r['joining_date'] ?? '2000-01-01',
        'to'   => $r['exit_date'] ?? null,
    ];
}

/**
 * Add the credits due to a person for one leave type and year (safe to repeat: each credit is added once).
 * yearly: the full quota on the first day of the year, pro-rated by month for someone who joins during it.
 * monthly: a twelfth of the quota for every month started so far (the joining month counts).
 * Carry forward: once per year, up to the type's limit, from what was left of the year before.
 */
function leave_accrue(int $userId, array $type, int $year): void
{
    [$yFrom, $yTo] = leave_year_range($year);
    $emp = leave_employment($userId);
    if ($yFrom > today() || $emp['from'] > $yTo || ($emp['to'] && $emp['to'] < $yFrom)) {
        return;
    }
    $add = function (string $kind, string $period, float $days, string $note) use ($userId, $type, $year) {
        if ($days <= 0) {
            return;
        }
        q('INSERT IGNORE INTO leave_ledger (user_id, leave_type_id, leave_year, kind, period, days, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $type['id'], $year, $kind, $period, round($days, 2), $note, now()]);
    };
    $quota = (float)$type['yearly_quota'];
    $startMonth = max(substr($yFrom, 0, 7), substr($emp['from'], 0, 7));
    $endMonth = substr(min($yTo, today(), $emp['to'] ?? $yTo), 0, 7);
    if ($type['accrual'] === 'yearly' && $quota > 0) {
        $months = 12 - (((int)substr($startMonth, 0, 4) - $year) * 12 + (int)substr($startMonth, 5, 2) - leave_year_start_month());
        $days = $months >= 12 ? $quota : round($quota * $months / 12 * 2) / 2;
        $add('accrual', (string)$year, $days, $months >= 12 ? 'Yearly quota' : "Yearly quota for $months months");
    } elseif ($type['accrual'] === 'monthly' && $quota > 0) {
        for ($m = $startMonth; $m <= $endMonth; $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
            $add('accrual', $m, $quota / 12, 'Monthly credit');
        }
    }
    $cap = (float)$type['carry_forward_max'];
    if ($cap > 0 && (bool)val('SELECT 1 FROM leave_ledger WHERE user_id = ? AND leave_type_id = ? AND leave_year = ? LIMIT 1', [$userId, $type['id'], $year - 1])
        && !val("SELECT 1 FROM leave_ledger WHERE user_id = ? AND leave_type_id = ? AND kind = 'carry' AND period = ?", [$userId, $type['id'], (string)$year])) {
        leave_accrue($userId, $type, $year - 1);
        $left = (float)val('SELECT COALESCE(SUM(days), 0) FROM leave_ledger WHERE user_id = ? AND leave_type_id = ? AND leave_year = ?', [$userId, $type['id'], $year - 1]);
        $add('carry', (string)$year, min($left, $cap), 'Carried from ' . leave_year_label($year - 1));
    }
}

/** Credits for all active types for a person (this leave year, and the year of $date if given). */
function leave_accrue_person(int $userId, ?string $date = null): void
{
    $years = array_unique([leave_year(today()), leave_year($date ?? today())]);
    foreach (leave_types(true) as $type) {
        foreach ($years as $y) {
            leave_accrue($userId, $type, $y);
        }
    }
}

/** Daily job: credits for everyone tracked. Returns how many people were checked. */
function leave_accrue_all(): int
{
    if (setting('leave_accrued_on') === today()) {
        return 0;
    }
    set_setting('leave_accrued_on', today());
    $n = 0;
    foreach (attendance_users() as $u) {
        leave_accrue_person((int)$u['id']);
        $n++;
    }
    return $n;
}

/**
 * Balances of one person for a leave year: [typeId => ['type' => row, 'credited', 'taken', 'balance', 'pending', 'available']].
 * 'credited' includes carry forward and HR adjustments.
 */
function leave_balances(int $userId, int $year): array
{
    $sums = [];
    foreach (rows('SELECT leave_type_id, kind, SUM(days) AS d FROM leave_ledger WHERE user_id = ? AND leave_year = ? GROUP BY leave_type_id, kind', [$userId, $year]) as $r) {
        $sums[(int)$r['leave_type_id']][$r['kind']] = (float)$r['d'];
    }
    [$yFrom, $yTo] = leave_year_range($year);
    $pending = [];
    foreach (rows("SELECT leave_type_id, SUM(days) AS d FROM leave_requests WHERE user_id = ? AND status = 'pending' AND from_date BETWEEN ? AND ? GROUP BY leave_type_id", [$userId, $yFrom, $yTo]) as $r) {
        $pending[(int)$r['leave_type_id']] = (float)$r['d'];
    }
    $out = [];
    foreach (leave_types() as $t) {
        $id = (int)$t['id'];
        $s = $sums[$id] ?? [];
        if (!$t['is_active'] && !$s) {
            continue;
        }
        $taken = -(($s['taken'] ?? 0) + ($s['cancel'] ?? 0));
        $credited = ($s['accrual'] ?? 0) + ($s['carry'] ?? 0) + ($s['adjust'] ?? 0);
        $balance = $credited - $taken;
        $out[$id] = [
            'type' => $t, 'credited' => $credited, 'taken' => $taken, 'balance' => $balance,
            'pending' => $pending[$id] ?? 0.0, 'available' => $balance - ($pending[$id] ?? 0.0),
            'has_balance' => leave_has_balance($t),
            // This month's use, for types with a monthly limit.
            'month_used' => (float)$t['monthly_limit'] > 0 ? leave_month_used($userId, $id, substr(today(), 0, 7)) : 0.0,
        ];
    }
    return $out;
}

/* ---------- Requests ---------- */

/** Working days a request covers (0.5 for a half day). */
function leave_days_count(string $from, string $to, string $half): float
{
    $n = count(working_days_in($from, $to));
    return $half !== 'none' ? min($n, 1) * 0.5 : (float)$n;
}

function leave_request(int $id): ?array
{
    return row(
        'SELECT lr.*, u.name, u.email, u.lang, u.reports_to, u.department_id, lt.code AS type_code, lt.name AS type_name, lt.is_paid, lt.is_work,
                ap.name AS approver_name, db.name AS decided_by_name, cb.name AS created_by_name
         FROM leave_requests lr JOIN users u ON u.id = lr.user_id JOIN leave_types lt ON lt.id = lr.leave_type_id
         LEFT JOIN users ap ON ap.id = lr.approver_id LEFT JOIN users db ON db.id = lr.decided_by LEFT JOIN users cb ON cb.id = lr.created_by
         WHERE lr.id = ?',
        [$id]
    );
}

/**
 * Check a leave request before saving it. Returns [errors, days].
 * $exceptId: a request to ignore in the overlap check.
 */
function leave_validate(int $userId, ?array $type, ?string $from, ?string $to, string $half, ?int $exceptId = null): array
{
    if (!$type || !$type['is_active']) {
        return [[t('Please choose a leave type.')], 0.0];
    }
    if (!$from || !$to) {
        return [[t('Please choose the dates.')], 0.0];
    }
    $errors = [];
    if ($to < $from) {
        return [[t('The last day cannot be before the first day.')], 0.0];
    }
    if ((strtotime($to) - strtotime($from)) / 86400 > 120) {
        return [[t('One request can cover at most 120 days.')], 0.0];
    }
    if ($half !== 'none' && $from !== $to) {
        $errors[] = t('A half day can only be asked for one date.');
    }
    if ($half !== 'none' && !$type['allow_half_day']) {
        $errors[] = t(':type cannot be taken as a half day.', ['type' => $type['name']]);
    }
    if (leave_year($from) !== leave_year($to)) {
        $errors[] = t('These dates are in two leave years. Please send one request for each year.');
    }
    $days = leave_days_count($from, $to, $half);
    if ($days <= 0) {
        $errors[] = t('These dates are all holidays or weekly offs.');
    }
    $emp = leave_employment($userId);
    if ($from < $emp['from'] || ($emp['to'] && $to > $emp['to'])) {
        $errors[] = t('These dates are outside the employment dates.');
    }
    if (attendance_range_locked($from, $to)) {
        $errors[] = t('Attendance for this month is locked for payroll. Please ask HR.');
    }
    $overlap = row(
        "SELECT from_date, to_date FROM leave_requests WHERE user_id = ? AND status IN ('pending','approved') AND from_date <= ? AND to_date >= ? AND id <> ? LIMIT 1",
        [$userId, $to, $from, $exceptId ?? 0]
    );
    if ($overlap) {
        $errors[] = t('There is already a leave request for :from – :to.', ['from' => fmt_date($overlap['from_date']), 'to' => fmt_date($overlap['to_date'])]);
    }
    if ($half === 'none' && empty($type['is_work'])) {
        $worked = val("SELECT work_date FROM work_days WHERE user_id = ? AND work_date BETWEEN ? AND ? AND status IN ('open','closed','auto_closed') ORDER BY work_date LIMIT 1", [$userId, $from, $to]);
        if ($worked) {
            $errors[] = t('Work was recorded on :date. Ask for a half day there, or change the dates.', ['date' => fmt_date((string)$worked)]);
        }
    }
    $limit = (float)($type['monthly_limit'] ?? 0);
    if (!$errors && $limit > 0) {
        for ($m = substr($from, 0, 7); $m <= substr($to, 0, 7); $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
            $want = leave_days_count(max($from, $m . '-01'), min($to, date('Y-m-t', strtotime($m . '-01'))), $half);
            $used = leave_month_used($userId, (int)$type['id'], $m, $exceptId);
            if ($want > 0 && $used + $want > $limit + 0.001) {
                $errors[] = t(':type is limited to :n day(s) a month. :used day(s) already taken or asked for in :month.',
                    ['type' => $type['name'], 'n' => fmt_days($limit), 'used' => fmt_days($used), 'month' => leave_month_label($m)]);
            }
        }
    }
    if (!$errors && leave_has_balance($type)) {
        leave_accrue_person($userId, $from);
        $bal = leave_balances($userId, leave_year($from))[(int)$type['id']] ?? null;
        $available = ($bal['available'] ?? 0) + ($exceptId ? (float)val("SELECT days FROM leave_requests WHERE id = ? AND status = 'pending'", [$exceptId]) : 0);
        if ($days > $available + 0.001) {
            $errors[] = t('Not enough :type left: :n day(s) available.', ['type' => $type['name'], 'n' => fmt_days(max(0, $available))]);
        }
    }
    return [$errors, $days];
}

/** Save a new request (pending, or approved at once when $approvedBy is given). Returns the id. */
function leave_create(int $userId, array $type, string $from, string $to, string $half, float $days, ?string $reason, ?int $approvedBy = null): int
{
    $approver = leave_approver_for($userId);
    $id = insert('leave_requests', [
        'user_id' => $userId, 'leave_type_id' => $type['id'], 'from_date' => $from, 'to_date' => $to,
        'half_day' => $half, 'days' => $days, 'reason' => $reason, 'status' => 'pending',
        'approver_id' => $approver['id'] ?? null, 'created_by' => uid(), 'created_at' => now(),
    ]);
    $label = user_name($userId) . ' — ' . $type['code'] . ' ' . $from . ($to !== $from ? ' – ' . $to : '');
    audit('leave', $id, $label, 'create', $reason);
    if ($approvedBy) {
        leave_approve(leave_request($id), null);
    } else {
        leave_notify_approver($id);
    }
    return $id;
}

/** Approve: debit the balance and mark the days as leave (a working-day type leaves the days alone). */
function leave_approve(array $req, ?string $note): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        update('leave_requests', ['status' => 'approved', 'decided_by' => uid(), 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now()], ['id' => $req['id']]);
        insert('leave_ledger', [
            'user_id' => $req['user_id'], 'leave_type_id' => $req['leave_type_id'], 'leave_year' => leave_year($req['from_date']),
            'kind' => 'taken', 'days' => -(float)$req['days'], 'request_id' => $req['id'], 'created_by' => uid(), 'created_at' => now(),
        ]);
        $half = $req['half_day'] !== 'none' ? $req['half_day'] : null;
        $days = empty($req['is_work']) ? working_days_in($req['from_date'], $req['to_date']) : [];
        foreach ($days as $d) {
            $day = get_work_day((int)$req['user_id'], $d);
            $cols = ['leave_type_id' => $req['leave_type_id'], 'leave_request_id' => $req['id'], 'leave_half' => $half];
            if (!$day) {
                insert('work_days', $cols + ['user_id' => $req['user_id'], 'work_date' => $d, 'status' => 'leave', 'created_at' => now()]);
            } elseif (in_array($day['status'], ['missed', 'leave'], true)) {
                update('work_days', $cols + ['status' => 'leave', 'flagged' => 0, 'flag_reason' => null, 'updated_at' => now()], ['id' => $day['id']]);
            } else {
                update('work_days', $cols + ['updated_at' => now()], ['id' => $day['id']]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    audit('leave', (int)$req['id'], $req['name'] . ' — ' . $req['type_code'] . ' ' . $req['from_date'], 'approve', $note);
    leave_notify_decision((int)$req['id']);
}

function leave_reject(array $req, string $note): void
{
    update('leave_requests', ['status' => 'rejected', 'decided_by' => uid(), 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now()], ['id' => $req['id']]);
    audit('leave', (int)$req['id'], $req['name'] . ' — ' . $req['type_code'] . ' ' . $req['from_date'], 'reject', $note);
    leave_notify_decision((int)$req['id']);
}

/** Cancel a pending or approved request; approved days go back to the balance and off the calendar. */
function leave_cancel(array $req, ?string $note = null): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($req['status'] === 'approved') {
            insert('leave_ledger', [
                'user_id' => $req['user_id'], 'leave_type_id' => $req['leave_type_id'], 'leave_year' => leave_year($req['from_date']),
                'kind' => 'cancel', 'days' => (float)$req['days'], 'request_id' => $req['id'], 'created_by' => uid(), 'created_at' => now(),
            ]);
            // A past working day goes back to "Not started"; a day still to come is simply freed.
            q("UPDATE work_days SET status = 'missed', flagged = 1, flag_reason = 'Day was not started', updated_at = ?
               WHERE leave_request_id = ? AND status = 'leave' AND work_date < ?", [now(), $req['id'], today()]);
            q("DELETE FROM work_days WHERE leave_request_id = ? AND status = 'leave'", [$req['id']]);
            q('UPDATE work_days SET leave_type_id = NULL, leave_request_id = NULL, leave_half = NULL, updated_at = ? WHERE leave_request_id = ?', [now(), $req['id']]);
        }
        update('leave_requests', ['status' => 'cancelled', 'decision_note' => $note ?? $req['decision_note'], 'updated_at' => now()], ['id' => $req['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    audit('leave', (int)$req['id'], $req['name'] . ' — ' . $req['type_code'] . ' ' . $req['from_date'], 'cancel', $note);
    if ((int)$req['user_id'] !== uid()) {
        leave_notify_decision((int)$req['id']);
    }
}

/** The person can cancel their own request while it waits, or an approved one that has not started yet. */
function leave_can_cancel(array $req): bool
{
    if (!in_array($req['status'], ['pending', 'approved'], true) || attendance_range_locked($req['from_date'], $req['to_date'])) {
        return false;
    }
    if ((int)$req['user_id'] === uid()) {
        return $req['status'] === 'pending' || $req['from_date'] > today();
    }
    return can_decide_for((int)$req['user_id']);
}

function leave_can_view(array $req): bool
{
    return (int)$req['user_id'] === uid() || hr_can_view() || in_array((int)$req['user_id'], team_member_ids(), true);
}

/** Leave requests waiting for the current user (HR: all of them). */
function leave_requests_waiting(): array
{
    $sql = "SELECT lr.*, u.name, lt.code AS type_code, lt.name AS type_name FROM leave_requests lr
            JOIN users u ON u.id = lr.user_id JOIN leave_types lt ON lt.id = lr.leave_type_id
            WHERE lr.status = 'pending' AND lr.user_id <> ?";
    if (hr_can_manage()) {
        return rows($sql . ' ORDER BY lr.from_date', [uid()]);
    }
    $team = team_member_ids();
    if (!$team) {
        return [];
    }
    return rows($sql . ' AND lr.user_id IN (' . in_list($team) . ') ORDER BY lr.from_date', array_merge([uid()], $team));
}

/** Menu badge: leave requests and day corrections waiting for me. */
function leave_waiting_count(): int
{
    static $n = null;
    if ($n === null) {
        try {
            $n = count(leave_requests_waiting()) + count(attendance_requests_waiting());
        } catch (PDOException $e) {
            $n = 0;
        }
    }
    return $n;
}

/** "12 Mar 2027", "12 – 14 Mar 2027" style range, with the half for a half day. */
function leave_dates_label(array $req): string
{
    $s = fmt_date($req['from_date']) . ($req['to_date'] !== $req['from_date'] ? ' – ' . fmt_date($req['to_date']) : '');
    return $req['half_day'] !== 'none' ? $s . ' (' . leave_halves()[$req['half_day']] . ')' : $s;
}

/* ---------- Emails ---------- */

function leave_notify_approver(int $id): void
{
    $req = leave_request($id);
    if (!$req || !$req['approver_id']) {
        return;
    }
    $to = row('SELECT id, name, email, lang FROM users WHERE id = ? AND is_active = 1', [$req['approver_id']]);
    if (!$to) {
        return;
    }
    hr_request_mail($to, 'leave_request', $id, function () use ($req) {
        $subject = t(':name asks for :type', ['name' => $req['name'], 'type' => $req['type_name']]);
        $html = '<p>' . e($subject) . ': <strong>' . e(leave_dates_label($req)) . '</strong> · ' . e(t(':n day(s)', ['n' => fmt_days((float)$req['days'])])) . '</p>'
            . ($req['reason'] ? '<p>' . nl2br(e($req['reason'])) . '</p>' : '')
            . '<p><a href="' . e(app_link(['p' => 'leave', 'a' => 'view', 'id' => $req['id']])) . '">' . e(t('Approve or reject')) . '</a></p>';
        return [$subject, $html];
    });
}

function leave_notify_decision(int $id): void
{
    $req = leave_request($id);
    if (!$req || (int)$req['user_id'] === uid() && $req['status'] !== 'approved') {
        return;
    }
    $to = ['id' => $req['user_id'], 'name' => $req['name'], 'email' => $req['email'], 'lang' => $req['lang']];
    hr_request_mail($to, 'leave_decision', $id, function () use ($req) {
        $status = leave_statuses()[$req['status']]['label'];
        $subject = t('Your :type for :dates: :status', ['type' => $req['type_name'], 'dates' => leave_dates_label($req), 'status' => $status]);
        $html = '<p>' . e($subject) . '</p>'
            . ($req['decision_note'] ? '<p>' . nl2br(e($req['decision_note'])) . '</p>' : '')
            . '<p><a href="' . e(app_link(['p' => 'leave'])) . '">' . e(t('Open My leave')) . '</a></p>';
        return [$subject, $html];
    });
}
