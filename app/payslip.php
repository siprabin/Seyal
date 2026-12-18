<?php
/**
 * Payslips: what employees see once a payroll is locked. A printable payslip per person and month
 * (employees open and download their own), a yearly salary statement, Form 16 (Part B) figures for HR,
 * and unlocking a locked payroll to correct it (earlier figures are kept as history).
 */
declare(strict_types=1);

/** A bank account number with all but the last 4 digits hidden. */
function mask_account(string $acct): string
{
    $acct = preg_replace('/\s+/', '', $acct);
    return $acct === '' ? '' : str_repeat('•', max(0, min(8, strlen($acct) - 4))) . substr($acct, -4);
}

/** Someone's payslips: items of locked runs, newest first, with month and revision. */
function payslips_for(int $userId, int $limit = 0): array
{
    $sql = "SELECT i.id, i.run_id, i.data, r.month, r.revision, r.locked_at FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
            WHERE i.user_id = ? AND r.status = 'locked' ORDER BY r.month DESC";
    $out = [];
    foreach (rows($sql . ($limit ? ' LIMIT ' . (int)$limit : ''), [$userId]) as $r) {
        $r['revised'] = (int)$r['revision'] > 0
            && payslip_revised((int)$r['run_id'], $userId, json_decode(hr_decrypt((string)$r['data']), true) ?: []);
        unset($r['data']);
        $out[] = $r;
    }
    return $out;
}

/** Is this payslip different from the one first issued for the month (before the payroll was corrected)? */
function payslip_revised(int $runId, int $userId, array $data): bool
{
    return payroll_item_changed($runId, $userId, $data, 1);
}

/** Everything a payslip shows for one item: person, bank and IDs, the item, and year-to-date totals. */
function payslip_data(array $item, array $run): array
{
    $uid = (int)$item['user_id'];
    $hr = hr_values($uid);
    $emp = hr_employment($uid);
    // Year to date: gross, net and each statutory deduction (India: PF, ESI, professional tax, income tax).
    $ytd = ['gross' => 0.0, 'net' => 0.0, 'months' => 0, 'lines' => []];
    foreach (rows("SELECT i.data FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                   WHERE i.user_id = ? AND r.month >= ? AND r.month <= ? AND (r.status = 'locked' OR r.id = ?)",
        [$uid, payroll_fy_first($run['month']), $run['month'], $run['id']]) as $r) {
        $d = json_decode(hr_decrypt((string)$r['data']), true) ?: [];
        $ytd['gross'] += (float)($d['calc']['gross'] ?? 0);
        $ytd['net'] += (float)($d['calc']['net'] ?? 0);
        foreach (pack_call('pay_lines', $d['calc'] ?? [])['employee'] as $code => $l) {
            $ytd['lines'][$code] ??= [$l[0], 0.0, !empty($l[3])];
            $ytd['lines'][$code][1] += (float)$l[1];
        }
        $ytd['months']++;
    }
    return [
        'item' => $item, 'run' => $run, 'd' => $item['d'],
        'ids' => array_values(array_filter(pack_call('payslip_ids', $hr, $item['d']['calc'] ?? []), fn($x) => $x[1] !== '')),
        'bank' => trim($hr['bank_name'] ?? ''), 'account' => pack_call('payslip_account', $hr),
        'joining_date' => $emp['joining_date'] ?? null, 'ytd' => $ytd,
        'revised' => (int)$run['revision'] > 0 && payslip_revised((int)$run['id'], $uid, $item['d']),
        'show_employer' => setting('payslip_show_employer', '0') === '1',
    ];
}

/** Can this locked run be unlocked to correct it? Only the latest locked month, and no later month approved. */
function payroll_can_unlock(array $run): bool
{
    return $run['status'] === 'locked'
        && !val("SELECT 1 FROM payroll_runs WHERE month > ? AND status IN ('approved', 'locked')", [$run['month']]);
}

/** Unlock a locked run: keep everyone's current figures as history and make it a draft of the next revision. */
function payroll_unlock(array $run, string $reason): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (rows('SELECT user_id, data FROM payroll_items WHERE run_id = ?', [$run['id']]) as $i) {
            insert('payroll_item_history', ['run_id' => $run['id'], 'user_id' => $i['user_id'], 'revision' => $run['revision'],
                'data' => $i['data'], 'reason' => $reason, 'replaced_by' => uid(), 'replaced_at' => now()]);
        }
        update('payroll_runs', ['status' => 'draft', 'revision' => (int)$run['revision'] + 1, 'approved_by' => null, 'approved_at' => null,
            'locked_by' => null, 'locked_at' => null, 'reopen_reason' => $reason], ['id' => $run['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Has this person's pay changed since an earlier revision of the month's payroll? */
function payroll_item_changed(int $runId, int $userId, array $now, int $revision): bool
{
    $h = row('SELECT data FROM payroll_item_history WHERE run_id = ? AND user_id = ? AND revision = ? ORDER BY id DESC LIMIT 1', [$runId, $userId, $revision - 1]);
    if (!$h) {
        return true;
    }
    $old = json_decode(hr_decrypt((string)$h['data']), true) ?: [];
    $sig = fn(array $d) => json_encode([$d['lines'] ?? [], $d['calc']['net'] ?? 0, $d['calc']['total_deductions'] ?? 0]);
    return $sig($old) !== $sig($now);
}

/** Months of a financial year ('YYYY-MM'), and its label (e.g. 2026-27). */
function fy_months(int $startYear): array
{
    $first = sprintf('%04d-%02d', $startYear, payroll_fy_start_month());
    $out = [];
    for ($i = 0; $i < 12; $i++) {
        $out[] = date('Y-m', strtotime($first . '-01 +' . $i . ' month'));
    }
    return $out;
}

function fy_label(int $startYear): string
{
    return payroll_fy_start_month() === 1 ? (string)$startYear : $startYear . '-' . substr((string)($startYear + 1), -2);
}

/** The financial year (its start year) a date falls in. */
function fy_of(string $date): int
{
    return (int)substr(payroll_fy_first(substr($date, 0, 7)), 0, 4);
}

/** Locked pay of one person in a financial year: [month => item data]. */
function fy_items(int $userId, int $startYear): array
{
    $months = fy_months($startYear);
    $out = [];
    foreach (rows("SELECT r.month, i.data FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                   WHERE i.user_id = ? AND r.status = 'locked' AND r.month BETWEEN ? AND ? ORDER BY r.month",
        [$userId, $months[0], end($months)]) as $r) {
        $out[$r['month']] = json_decode(hr_decrypt((string)$r['data']), true) ?: [];
    }
    return $out;
}

/** Financial years that have locked pay for someone (or anyone), newest first. */
function fy_years(?int $userId = null): array
{
    $sql = "SELECT DISTINCT r.month FROM payroll_runs r" . ($userId ? ' JOIN payroll_items i ON i.run_id = r.id AND i.user_id = ' . (int)$userId : '')
        . " WHERE r.status = 'locked' ORDER BY r.month DESC";
    $years = [];
    foreach (q($sql)->fetchAll(PDO::FETCH_COLUMN) as $m) {
        $years[fy_of($m . '-01')] = true;
    }
    return array_keys($years);
}

/** The next salary day from today, by the "Salary is paid on" setting (0 = last day of the month). */
function next_payday(?string $from = null): string
{
    $from ??= today();
    $day = (int)setting('pay_day', '0');
    $month = substr($from, 0, 7);
    for ($i = 0; $i < 2; $i++) {
        $m = date('Y-m', strtotime($month . '-01 +' . $i . ' month'));
        $d = $day === 0 ? date('Y-m-t', strtotime($m . '-01')) : $m . '-' . sprintf('%02d', min($day, (int)date('t', strtotime($m . '-01'))));
        if ($d >= $from) {
            return $d;
        }
    }
    return $from;
}

/**
 * One person's pay over a financial year: a row per month (null when not paid) with gross, each statutory
 * deduction ('lines' by code), other deductions and net; totals; and the year's income tax when the country has one.
 */
function salary_statement(int $userId, int $startYear): array
{
    $person = row('SELECT u.id, u.name, u.designation, d.name AS department, e.employee_code FROM users u
                   LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN hr_employment e ON e.user_id = u.id WHERE u.id = ?', [$userId]) ?: [];
    $items = fy_items($userId, $startYear);
    $total = ['gross' => 0.0, 'other_deductions' => 0.0, 'net' => 0.0, 'lines' => []];
    $labels = [];
    $months = [];
    foreach (fy_months($startYear) as $m) {
        $d = $items[$m] ?? null;
        if (!$d) {
            $months[$m] = null;
            continue;
        }
        $c = $d['calc'] ?? [];
        $row = ['gross' => (float)($c['gross'] ?? 0), 'other_deductions' => (float)($c['other_deductions'] ?? 0),
            'net' => (float)($c['net'] ?? 0), 'paid_days' => (float)($d['paid_days'] ?? 0), 'lines' => []];
        foreach (pack_call('pay_lines', $c)['employee'] as $code => $l) {
            $labels[$code] ??= $l[0];
            $row['lines'][$code] = (float)$l[1];
            $total['lines'][$code] = ($total['lines'][$code] ?? 0.0) + (float)$l[1];
        }
        foreach (['gross', 'other_deductions', 'net'] as $k) {
            $total[$k] += $row[$k];
        }
        $months[$m] = $row;
    }
    $rules = salary_rules(date('Y-m-t', strtotime(array_key_last($months) . '-01')));
    $ids = array_values(array_filter(pack_call('payslip_ids', hr_values($userId), []), fn($x) => $x[1] !== ''));
    return ['person' => $person, 'ids' => array_slice($ids, 0, 1), 'fy' => $startYear, 'months' => $months, 'total' => $total,
        'labels' => $labels, 'tax' => pack_call('year_tax', $items, $rules), 'has_items' => (bool)$items];
}
