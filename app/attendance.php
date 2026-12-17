<?php
/**
 * Attendance: who is expected to Start/Close their day, the holidays calendar, how a day counts
 * (present, half day, absent, leave, holiday, weekly off), the monthly sheet, HR overrides,
 * month locks, and requests to correct a missed Start or Close.
 */
declare(strict_types=1);

/* ---------- Settings ---------- */

/** 'all': every active employee (except clients and the Super Admin). 'daylog': only the roles that log their work. */
function attendance_scope(): string
{
    return setting('attendance_scope', 'all') === 'daylog' ? 'daylog' : 'all';
}

/** Starting after this time counts as a late start. Defaults to the "Start your day" reminder time. */
function late_after_time(): string
{
    $v = (string)setting('late_after', '');
    return preg_match('/^\d{2}:\d{2}$/', $v) ? $v : time_setting('remind_start_time', '11:00');
}

/** Minutes between Start and Close needed for a full day / half day. 0 = any started day is a full day. */
function attendance_minutes(string $key): int
{
    $default = $key === 'full_day_hours' ? '08:00' : '04:00';
    [$h, $m] = array_map('intval', explode(':', time_setting($key, $default)));
    return $h * 60 + $m;
}

/** First month of the leave year (1 = January, 4 = April). */
function leave_year_start_month(): int
{
    $m = (int)setting('leave_year_start', '1');
    return $m >= 1 && $m <= 12 ? $m : 1;
}

/** Can change attendance settings, holidays, the sheet and locks. */
function attendance_can_manage(): bool
{
    return hr_can_manage() || can('settings.manage');
}

/** Sees the monthly sheet: HR (everyone) or a manager (their team). */
function attendance_can_view(): bool
{
    return hr_can_view() || attendance_can_manage() || (bool)team_member_ids();
}

/* ---------- Holidays ---------- */

/**
 * One-time move of the old "holidays" text setting (one "YYYY-MM-DD Name" per line) into the holidays table
 * (migration 015). Safe to call on every request: it does nothing once done.
 */
function holidays_backfill(): void
{
    if (setting('holidays_moved') === '1') {
        return;
    }
    foreach (preg_split('/\r?\n/', (string)setting('holidays', '')) as $line) {
        if (preg_match('/^\s*(\d{4}-\d{2}-\d{2})\s*(.*)$/', $line, $m) && strtotime($m[1])) {
            q('INSERT IGNORE INTO holidays (holiday_date, name, created_at) VALUES (?, ?, ?)', [$m[1], mb_substr(trim($m[2]), 0, 100), now()]);
        }
    }
    set_setting('holidays_moved', '1');
}

/** All holidays as date => name. Falls back to the old text setting until migration 015 has run. */
function holidays(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    try {
        holidays_backfill();
        $cache = [];
        foreach (rows('SELECT holiday_date, name FROM holidays ORDER BY holiday_date') as $r) {
            $cache[$r['holiday_date']] = $r['name'];
        }
    } catch (PDOException $e) {
        $cache = [];
        foreach (preg_split('/\r?\n/', (string)setting('holidays', '')) as $line) {
            if (preg_match('/^\s*(\d{4}-\d{2}-\d{2})\s*(.*)$/', $line, $m)) {
                $cache[$m[1]] = trim($m[2]);
            }
        }
    }
    return $cache;
}

/** Weekdays (1 = Monday … 7 = Sunday) that are working days. */
function working_weekdays(): array
{
    return array_map('intval', explode(',', (string)setting('working_days', '1,2,3,4,5,6')));
}

function is_working_day(string $date): bool
{
    return in_array((int)date('N', strtotime($date)), working_weekdays(), true) && !isset(holidays()[$date]);
}

/** Working days from $from to $to (both included), ignoring today's date. */
function working_days_in(string $from, string $to): array
{
    $out = [];
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        if (is_working_day($d)) {
            $out[] = $d;
        }
    }
    return $out;
}

/* ---------- Who is expected ---------- */

/**
 * Active people whose attendance is tracked on $date (default today): not clients, not the Super Admin,
 * not marked "not on payroll", and employed on that date (by joining and last working day, when known).
 */
function attendance_users(?string $date = null, ?array $onlyIds = null): array
{
    $date ??= today();
    $params = [$date, $date];
    $sql = "SELECT u.id, u.name, u.email, u.lang, u.reports_to, u.department_id, u.created_at,
                   e.employee_code, e.joining_date, e.exit_date
            FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN hr_employment e ON e.user_id = u.id
            WHERE u.is_active = 1 AND r.slug NOT IN ('client', 'super_admin')
              AND (e.on_payroll IS NULL OR e.on_payroll = 1)
              AND (e.joining_date IS NULL OR e.joining_date <= ?)
              AND (e.exit_date IS NULL OR e.exit_date >= ?)";
    if (attendance_scope() === 'daylog') {
        $roles = daylog_roles();
        if (!$roles) {
            return [];
        }
        $sql .= ' AND r.slug IN (' . in_list($roles) . ')';
        $params = array_merge($params, array_values($roles));
    }
    if ($onlyIds !== null) {
        if (!$onlyIds) {
            return [];
        }
        $sql .= ' AND u.id IN (' . in_list($onlyIds) . ')';
        $params = array_merge($params, array_values($onlyIds));
    }
    return rows($sql . ' ORDER BY u.name', $params);
}

/* ---------- Month locks ---------- */

function attendance_locked(string $date): bool
{
    static $locks = null;
    if ($locks === null) {
        try {
            $locks = array_flip(q('SELECT month FROM attendance_locks')->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            $locks = [];
        }
    }
    return isset($locks[substr($date, 0, 7)]);
}

/** True when any date from $from to $to falls in a locked month. */
function attendance_range_locked(string $from, string $to): bool
{
    for ($m = substr($from, 0, 7); $m <= substr($to, 0, 7); $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
        if (attendance_locked($m . '-01')) {
            return true;
        }
    }
    return false;
}

/* ---------- How a day counts ---------- */

/** Codes on the monthly sheet: label, Bootstrap colour. */
function attendance_codes(): array
{
    return [
        'P'   => [t('Present'), 'success'],
        'HD'  => [t('Half day'), 'warning'],
        'A'   => [t('Absent'), 'danger'],
        'L'   => [t('Paid leave'), 'info'],
        'LOP' => [t('Unpaid leave'), 'secondary'],
        'H'   => [t('Holiday'), 'light'],
        'WO'  => [t('Weekly off'), 'light'],
    ];
}

/** Minutes between Start and Close of a day ('closed' days only), or null. */
function worked_minutes(array $wd): ?int
{
    if (!$wd['started_at'] || !$wd['closed_at']) {
        return null;
    }
    return max(0, (int)round((strtotime($wd['closed_at']) - strtotime($wd['started_at'])) / 60));
}

/**
 * How one person's day counts.
 * $wd: their work_days row or null; $override: HR's code or null; $types: leave types by id;
 * $emp: ['joining_date','exit_date'] or null.
 * Returns ['code' => shown text, 'kind' => key of attendance_codes() or '' / '-', 'pay' => payable days,
 *          'lop' => loss-of-pay days, 'present' => days present, 'leave' => paid leave days, 'note' => why].
 */
function attendance_classify(string $date, ?array $wd, ?string $override, array $types, ?array $emp): array
{
    $out = fn(string $code, string $kind, float $pay, float $lop, float $present = 0.0, float $leave = 0.0, string $note = '')
        => compact('code', 'kind', 'pay', 'lop', 'present', 'leave', 'note');
    if (($emp['joining_date'] ?? null) && $date < $emp['joining_date'] || ($emp['exit_date'] ?? null) && $date > $emp['exit_date']) {
        return $out('', '-', 0, 0, 0, 0, t('Not employed on this date'));
    }
    if ($date > today()) {
        // Not counted yet; approved leave is still shown, for planning.
        $type = $wd && $wd['leave_type_id'] ? ($types[(int)$wd['leave_type_id']] ?? null) : null;
        return $type ? $out(($wd['leave_half'] ? '½' : '') . $type['code'], '', 0, 0, 0, 0, $type['name']) : $out('', '', 0, 0);
    }
    if ($override) {
        return match ($override) {
            'P'     => $out('P', 'P', 1, 0, 1, 0, t('Changed by HR')),
            'HD'    => $out('HD', 'HD', 0.5, 0.5, 0.5, 0, t('Changed by HR')),
            default => $out('A', 'A', 0, 1, 0, 0, t('Changed by HR')),
        };
    }
    $status = $wd['status'] ?? null;
    $worked = in_array($status, ['open', 'closed', 'auto_closed'], true);
    if (!is_working_day($date)) {
        $isHoliday = isset(holidays()[$date]);
        $note = $isHoliday ? holidays()[$date] : t('Weekly off');
        return $out($isHoliday ? 'H' : 'WO', $isHoliday ? 'H' : 'WO', 1, 0, 0, 0, $worked ? $note . ' · ' . t('Worked') : $note);
    }
    // Present, half day or absent from the hours between Start and Close.
    $dayPart = function () use ($wd, $status, $date): array {
        if ($status === 'open') {
            return [$date === today() ? 1.0 : 0.5, $date === today() ? t('Working now') : t('Day not closed')];
        }
        if ($status === 'auto_closed') {
            return [1.0, t('Closed automatically')];
        }
        if ($status !== 'closed') {
            return [0.0, ''];
        }
        $full = attendance_minutes('full_day_hours');
        $mins = worked_minutes($wd);
        if ($full === 0 || $mins === null) {
            return [1.0, ''];
        }
        $hours = fmt_minutes($mins);
        if ($mins >= $full) {
            return [1.0, $hours];
        }
        return [$mins >= attendance_minutes('half_day_hours') ? 0.5 : 0.0, $hours];
    };
    if ($wd && ($wd['leave_type_id'] || $status === 'leave')) {
        $type = $wd['leave_type_id'] ? ($types[(int)$wd['leave_type_id']] ?? null) : null;
        $paid = $type ? (bool)$type['is_paid'] : true;
        $code = $type['code'] ?? 'L';
        $name = $type['name'] ?? t('On leave');
        if (!$wd['leave_half']) {
            return $paid ? $out($code, 'L', 1, 0, 0, 1, $name) : $out($code, 'LOP', 0, 1, 0, 0, $name);
        }
        // Half a day of leave; the other half counts if they worked at least a half day.
        [$part, $note] = $worked ? $dayPart() : [0.0, ''];
        $workHalf = $part >= 0.5 ? 0.5 : 0.0;
        $pay = ($paid ? 0.5 : 0) + $workHalf;
        return $out('½' . $code, $paid ? 'L' : 'LOP', $pay, 1 - $pay, $workHalf, $paid ? 0.5 : 0, trim($name . ' (' . t('half day') . ') ' . $note));
    }
    if ($worked) {
        [$part, $note] = $dayPart();
        if ($part >= 1) {
            return $out('P', 'P', 1, 0, 1, 0, $note);
        }
        if ($part >= 0.5) {
            return $out('HD', 'HD', 0.5, 0.5, 0.5, 0, $note);
        }
        return $out('A', 'A', 0, 1, 0, 0, $note);
    }
    if ($date === today()) {
        return $out('', '', 0, 0, 0, 0, t('Not started yet'));
    }
    return $out('A', 'A', 0, 1, 0, 0, t('Day was not started'));
}

/**
 * Mark a classified day that was an approved working day away (e.g. work from home).
 * It still counts from Start and Close like any day; 'away' holds the type's code for the sheet.
 */
function attendance_mark_away(array $c, ?array $away): array
{
    $c['away'] = '';
    if (!$away || !$away['type'] || $c['kind'] === '-') {
        return $c;
    }
    $c['away'] = ($away['half'] ? '½' : '') . $away['type']['code'];
    $c['note'] = trim($away['type']['name'] . ($away['half'] ? ' (' . t('half day') . ')' : '') . ($c['note'] !== '' ? ' · ' . $c['note'] : ''));
    if ($c['kind'] === '' && $c['code'] === '') {
        $c['code'] = $c['away'];   // planned, not counted yet
    }
    return $c;
}

/**
 * The monthly sheet for some people: [userId => ['days' => [date => classify()], 'totals' => [...]]].
 * $month is "YYYY-MM"; $people rows need id, joining_date and exit_date.
 */
function attendance_month(string $month, array $people): array
{
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $ids = array_map('intval', array_column($people, 'id'));
    if (!$ids) {
        return [];
    }
    $days = [];
    foreach (rows('SELECT * FROM work_days WHERE work_date BETWEEN ? AND ? AND user_id IN (' . in_list($ids) . ')', array_merge([$from, $to], $ids)) as $r) {
        $days[(int)$r['user_id']][$r['work_date']] = $r;
    }
    $overrides = [];
    foreach (rows('SELECT user_id, att_date, code, note FROM attendance_overrides WHERE att_date BETWEEN ? AND ? AND user_id IN (' . in_list($ids) . ')', array_merge([$from, $to], $ids)) as $r) {
        $overrides[(int)$r['user_id']][$r['att_date']] = $r['code'];
    }
    $types = leave_types_by_id();
    $away = work_away_days($ids, $from, $to);
    $out = [];
    foreach ($people as $p) {
        $uid = (int)$p['id'];
        $tot = ['present' => 0.0, 'half' => 0, 'absent' => 0.0, 'leave' => 0.0, 'lop' => 0.0, 'off' => 0, 'pay' => 0.0, 'days' => 0, 'late' => 0];
        $cells = [];
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $wd = $days[$uid][$d] ?? null;
            $c = attendance_classify($d, $wd, $overrides[$uid][$d] ?? null, $types, $p);
            $c['day_id'] = $wd['id'] ?? null;
            $c['override'] = isset($overrides[$uid][$d]);
            $c['late'] = $wd && $wd['started_at'] && is_working_day($d) && date('H:i', strtotime($wd['started_at'])) > late_after_time();
            $c = attendance_mark_away($c, $away[$uid][$d] ?? null);
            $cells[$d] = $c;
            if ($c['kind'] === '' || $c['kind'] === '-') {
                continue;
            }
            $tot['days']++;
            $tot['present'] += $c['present'];
            $tot['leave'] += $c['leave'];
            $tot['lop'] += $c['lop'];
            $tot['pay'] += $c['pay'];
            $tot['half'] += $c['kind'] === 'HD' ? 1 : 0;
            $tot['absent'] += $c['kind'] === 'A' ? 1 : 0;
            $tot['off'] += in_array($c['kind'], ['H', 'WO'], true) ? 1 : 0;
            $tot['late'] += $c['late'] ? 1 : 0;
        }
        $out[$uid] = ['days' => $cells, 'totals' => $tot];
    }
    return $out;
}

/** People on the sheet for a month: tracked and employed at some point in that month, optionally only some ids. */
function attendance_month_people(string $month, ?array $onlyIds = null): array
{
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $params = [$to, $from];
    $sql = "SELECT u.id, u.name, u.email, u.department_id, u.is_active, d.name AS department_name,
                   e.employee_code, e.joining_date, e.exit_date
            FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN hr_employment e ON e.user_id = u.id
            WHERE r.slug NOT IN ('client', 'super_admin')
              AND (e.on_payroll IS NULL OR e.on_payroll = 1)
              AND (e.joining_date IS NULL OR e.joining_date <= ?)
              AND (e.exit_date IS NULL OR e.exit_date >= ?)
              AND (u.is_active = 1 OR e.exit_date IS NOT NULL)";
    if (attendance_scope() === 'daylog' && daylog_roles()) {
        $sql .= ' AND r.slug IN (' . in_list(daylog_roles()) . ')';
        $params = array_merge($params, array_values(daylog_roles()));
    }
    if ($onlyIds !== null) {
        if (!$onlyIds) {
            return [];
        }
        $sql .= ' AND u.id IN (' . in_list($onlyIds) . ')';
        $params = array_merge($params, array_values($onlyIds));
    }
    return rows($sql . ' ORDER BY u.name', $params);
}

/** Number shown with up to two decimals and no trailing zeros: 1, 1.5, 0.25. */
function fmt_days(float $n): string
{
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
}

/* ---------- Corrections (regularisation) ---------- */

function attendance_request_statuses(): array
{
    return [
        'pending'   => ['label' => t('Waiting for approval'), 'color' => 'warning'],
        'approved'  => ['label' => t('Approved'),             'color' => 'success'],
        'rejected'  => ['label' => t('Rejected'),             'color' => 'danger'],
        'cancelled' => ['label' => t('Cancelled'),            'color' => 'secondary'],
    ];
}

/** Who approves a person's leave and corrections: their "Reports to", else their department head; null = HR. */
function leave_approver_for(int $userId): ?array
{
    $p = row('SELECT id, id AS user_id, reports_to, department_id FROM users WHERE id = ?', [$userId]);
    $a = $p ? summary_recipient($p) : null;
    return $a && (int)$a['id'] !== $userId ? $a : null;
}

/** HR (manage), or anyone above the person in "Reports to" / their department head; never the person. */
function can_decide_for(int $userId): bool
{
    return $userId !== uid() && (hr_can_manage() || in_array($userId, team_member_ids(), true));
}

/** Correction requests waiting for the current user. */
function attendance_requests_waiting(): array
{
    if (hr_can_manage()) {
        return rows("SELECT ar.*, u.name FROM attendance_requests ar JOIN users u ON u.id = ar.user_id
                     WHERE ar.status = 'pending' AND ar.user_id <> ? ORDER BY ar.work_date", [uid()]);
    }
    $team = team_member_ids();
    if (!$team) {
        return [];
    }
    return rows("SELECT ar.*, u.name FROM attendance_requests ar JOIN users u ON u.id = ar.user_id
                 WHERE ar.status = 'pending' AND ar.user_id IN (" . in_list($team) . ') ORDER BY ar.work_date', $team);
}

/** Apply an approved correction: the day becomes a closed day with the asked-for start and close times. */
function attendance_apply_correction(array $req): void
{
    $start = $req['work_date'] . ' ' . substr($req['start_time'], 0, 5) . ':00';
    $close = $req['work_date'] . ' ' . substr($req['close_time'], 0, 5) . ':00';
    $day = get_work_day((int)$req['user_id'], $req['work_date']);
    $data = [
        'status' => 'closed', 'started_at' => $start, 'closed_at' => $close, 'closed_by' => uid(),
        'flagged' => 0, 'flag_reason' => null, 'updated_at' => now(),
    ];
    if ($day) {
        // A half-day leave stays; a full-day leave placeholder becomes a worked day.
        if ($day['status'] === 'leave' && !$day['leave_half']) {
            $data += ['leave_type_id' => null, 'leave_request_id' => null];
        }
        update('work_days', $data, ['id' => $day['id']]);
        $dayId = (int)$day['id'];
    } else {
        $dayId = insert('work_days', $data + ['user_id' => $req['user_id'], 'work_date' => $req['work_date'], 'created_at' => now()]);
    }
    audit('workday', $dayId, user_name((int)$req['user_id']) . ' — ' . $req['work_date'], 'correct_day',
        substr($req['start_time'], 0, 5) . '–' . substr($req['close_time'], 0, 5) . ': ' . $req['reason']);
}

/** Email about a leave or correction request. $lines are already translated in the recipient's language by the callback. */
function hr_request_mail(array $to, string $kind, int $refId, callable $build): void
{
    if (!mail_configured() || empty($to['email'])) {
        return;
    }
    $err = with_lang($to['lang'] ?? null, function () use ($to, $build) {
        [$subject, $html] = $build();
        return send_mail($to['email'], $subject, '<p>' . e(t('Hello :name,', ['name' => $to['name']])) . '</p>' . $html);
    });
    log_notification($kind, 'email', (int)$to['id'], today(), $refId, $to['email'], $err);
}

function app_link(array $params): string
{
    return base_url() . '/index.php?' . http_build_query($params);
}
