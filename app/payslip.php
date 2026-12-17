<?php
/**
 * Payslips: what employees see once a payroll is locked. A printable payslip per person and month,
 * emails when payslips are published, a yearly salary statement, Form 16 (Part B) figures for HR,
 * and unlocking a locked payroll to correct it (earlier figures are kept as history).
 */
declare(strict_types=1);

/** Amount in words, Indian style: 1,23,456 → "One Lakh Twenty-Three Thousand Four Hundred Fifty-Six". */
function amount_in_words(float $amount): string
{
    $n = (int)round(abs($amount));
    if ($n === 0) {
        return 'Zero';
    }
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen',
        'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = function (int $x) use ($ones, $tens): string {
        return $x < 20 ? $ones[$x] : $tens[intdiv($x, 10)] . ($x % 10 ? '-' . $ones[$x % 10] : '');
    };
    $three = function (int $x) use ($ones, $two): string {
        $h = intdiv($x, 100);
        $r = $x % 100;
        return trim(($h ? $ones[$h] . ' Hundred' : '') . ($r ? ' ' . $two($r) : ''));
    };
    $parts = [];
    foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$unit, $name]) {
        if ($n >= $unit) {
            $q = intdiv($n, $unit);
            $parts[] = ($q >= 100 ? amount_in_words($q) : $two($q)) . ' ' . $name;
            $n %= $unit;
        }
    }
    if ($n) {
        $parts[] = $three($n);
    }
    return ($amount < 0 ? 'Minus ' : '') . implode(' ', $parts);
}

/** "Rupees Forty Thousand Only" for a payslip. */
function rupees_in_words(float $amount): string
{
    return 'Rupees ' . amount_in_words($amount) . ' Only';
}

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
    $ytd = ['gross' => 0.0, 'pf_employee' => 0.0, 'esi_employee' => 0.0, 'pt' => 0.0, 'tds' => 0.0, 'net' => 0.0, 'months' => 0];
    foreach (rows("SELECT i.data FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                   WHERE i.user_id = ? AND r.month >= ? AND r.month <= ? AND (r.status = 'locked' OR r.id = ?)",
        [$uid, payroll_fy_first($run['month']), $run['month'], $run['id']]) as $r) {
        $d = json_decode(hr_decrypt((string)$r['data']), true) ?: [];
        foreach (['gross', 'pf_employee', 'esi_employee', 'pt', 'tds', 'net'] as $k) {
            $ytd[$k] += (float)($d['calc'][$k] ?? 0);
        }
        $ytd['months']++;
    }
    return [
        'item' => $item, 'run' => $run, 'd' => $item['d'],
        'pan' => strtoupper(trim($hr['pan'] ?? '')), 'uan' => trim($hr['uan'] ?? ''), 'esic' => trim($hr['esic_number'] ?? ''),
        'bank' => trim($hr['bank_name'] ?? ''), 'account' => mask_account((string)($hr['bank_account'] ?? '')),
        'joining_date' => $emp['joining_date'] ?? null, 'ytd' => $ytd,
        'revised' => (int)$run['revision'] > 0 && payslip_revised((int)$run['id'], $uid, $item['d']),
        'show_employer' => setting('payslip_show_employer', '0') === '1',
    ];
}

/** Email employees that their payslip is ready (once per person and revision). Returns [sent, failed, skipped]. */
function payslips_publish(array $run): array
{
    $sent = $failed = $skipped = 0;
    if (!mail_configured() || setting('payslip_email', '1') !== '1') {
        return [0, 0, 0];
    }
    $kind = 'payslip_r' . (int)$run['revision'];
    $date = $run['month'] . '-01';
    $label = payroll_month_label($run['month']);
    $company = (string)(setting('org_legal_name', '') ?: setting('company_name', APP_NAME));
    foreach (rows('SELECT i.id, i.data, u.id AS user_id, u.name, u.email, u.lang, u.is_active FROM payroll_items i JOIN users u ON u.id = i.user_id WHERE i.run_id = ?', [$run['id']]) as $p) {
        $unchanged = (int)$run['revision'] > 0
            && !payroll_item_changed((int)$run['id'], (int)$p['user_id'], json_decode(hr_decrypt((string)$p['data']), true) ?: [], (int)$run['revision']);
        if (!$p['is_active'] || !$p['email'] || $unchanged || val("SELECT 1 FROM notification_log WHERE kind = ? AND user_id = ? AND ref_date = ? AND status = 'ok'", [$kind, $p['user_id'], $date])) {
            $skipped++;
            continue;
        }
        $link = base_url() . '/index.php?' . http_build_query(['p' => 'salary', 'a' => 'payslip', 'id' => $p['id']]);
        $err = with_lang($p['lang'], function () use ($p, $link, $label, $company, $run) {
            $month = payroll_month_label($run['month']);
            $subject = (int)$run['revision'] > 0
                ? t('Your revised payslip for :month', ['month' => $month])
                : t('Your payslip for :month is ready', ['month' => $month]);
            $html = '<p>' . e(t('Hello :name,', ['name' => $p['name']])) . '</p>'
                . '<p>' . e((int)$run['revision'] > 0
                    ? t('Your payslip for :month from :company has been corrected. Please use the new one.', ['month' => $month, 'company' => $company])
                    : t('Your payslip for :month from :company is ready.', ['month' => $month, 'company' => $company])) . '</p>'
                . '<p><a href="' . e($link) . '" style="display:inline-block;background:#1f3a5f;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">' . e(t('View payslip')) . '</a></p>'
                . '<p>' . e(t('Log in to see it. You can print it or save it as a PDF from there; all your payslips are under My salary.')) . '</p>';
            return send_mail($p['email'], $subject, $html);
        });
        log_notification($kind, 'email', (int)$p['user_id'], $date, (int)$p['id'], $p['email'], $err);
        $err ? $failed++ : $sent++;
    }
    return [$sent, $failed, $skipped];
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

/** Has this person's pay changed since the revision before? (Only they get a "revised payslip" email.) */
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

/** One person's pay over a financial year: a row per month (null when not paid), and totals. */
function salary_statement(int $userId, int $startYear): array
{
    $person = row('SELECT u.id, u.name, u.designation, d.name AS department, e.employee_code FROM users u
                   LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN hr_employment e ON e.user_id = u.id WHERE u.id = ?', [$userId]) ?: [];
    $items = fy_items($userId, $startYear);
    $keys = ['gross', 'pf_employee', 'esi_employee', 'pt', 'tds', 'other_deductions', 'net'];
    $total = array_fill_keys($keys, 0.0);
    $months = [];
    foreach (fy_months($startYear) as $m) {
        $c = $items[$m]['calc'] ?? null;
        $months[$m] = $c ? array_merge(array_intersect_key($c, $total), ['paid_days' => (float)$items[$m]['paid_days']]) : null;
        foreach ($keys as $k) {
            $total[$k] += (float)($c[$k] ?? 0);
        }
    }
    $rules = salary_rules(date('Y-m-t', strtotime(array_key_last($months) . '-01')));
    return ['person' => $person, 'pan' => strtoupper(trim((string)(hr_values($userId)['pan'] ?? ''))), 'fy' => $startYear,
        'months' => $months, 'total' => $total, 'tax' => $items ? form16_figures($items, $rules) : null];
}

/**
 * Form 16 Part B figures from a year's locked pay ([month => item data]): gross, the part not taxable,
 * deductions as the regime allows, taxable income, tax on it and income tax deducted.
 */
function form16_figures(array $items, array $rules): array
{
    $gross = $taxable = $pt = $tds = 0.0;
    $last = [];
    foreach ($items as $d) {
        $gross += (float)($d['calc']['gross'] ?? 0);
        $taxable += (float)($d['taxable_month'] ?? 0);
        $pt += (float)($d['calc']['pt'] ?? 0);
        $tds += (float)($d['calc']['tds'] ?? 0);
        $last = $d;
    }
    $regime = ($last['calc']['regime'] ?? 'new') === 'old' ? 'old' : 'new';
    $std = $items ? (float)$rules['tax'][$regime]['std'] : 0.0;
    $other = (float)($last['who']['other_income'] ?? 0);
    $ded = $regime === 'old' ? (float)($last['who']['deductions'] ?? 0) : 0.0;
    $income = max(0.0, $taxable + $other - $std - ($regime === 'old' ? $pt + $ded : 0));
    return ['months' => count($items), 'regime' => $regime, 'gross' => $gross, 'exempt' => $gross - $taxable, 'taxable_salary' => $taxable,
        'std' => $std, 'pt' => $pt, 'other_income' => $other, 'deductions' => $ded, 'taxable_income' => $income,
        'tax' => salary_income_tax($income, $regime, $rules), 'tds' => $tds];
}
