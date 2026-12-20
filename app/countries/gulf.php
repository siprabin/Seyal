<?php
/**
 * Gulf countries, on top of the generic pack (app/countries/generic.php):
 *   - end-of-service gratuity for the UAE (Federal Decree-Law 33 of 2021) and Saudi Arabia (Labor Law, articles 84 and 85),
 *     shown on the payroll item of someone leaving and as a monthly provision sheet;
 *   - the UAE Wage Protection System salary file (SIF);
 *   - ready-made statutory rules (UAE pension for nationals, Saudi GOSI) to start a rules version from.
 * The rates and formulas are the common reading of the law: HR must check them locally before real use.
 */
declare(strict_types=1);

/** Countries whose end-of-service gratuity Seyal works out. */
function gratuity_countries(): array
{
    return ['AE', 'SA'];
}

/** Does the company's country have an end-of-service gratuity worked out here? */
function gratuity_on(): bool
{
    return in_array(company_country(), gratuity_countries(), true);
}

/** Codes of the earning components the gratuity wage is made of (Settings → HR & Payroll); the UAE uses basic pay, Saudi Arabia basic and housing. */
function gratuity_components(): array
{
    $set = trim((string)setting('gratuity_components', ''));
    if ($set !== '') {
        return array_values(array_filter(array_map('trim', explode(',', $set))));
    }
    return company_country() === 'SA' ? ['BASIC', 'HRA'] : ['BASIC'];
}

/**
 * The gratuity for a service from $from to $to (both included) on a monthly $wage.
 * UAE: nothing under a year; 21 days' wage a year for the first five years and 30 days' after, a day's wage being a
 * thirtieth of the month's; at most two years' wage. Saudi Arabia: half a month's wage a year for the first five years and a
 * month's after; on resignation nothing under two years, a third up to five, two thirds up to ten, all of it from ten.
 * Returns years and days of service, the share paid and the amount.
 */
function gratuity_calc(string $country, float $wage, string $from, string $to, string $reason = ''): array
{
    $days = max(0, (int)round((strtotime($to) - strtotime($from)) / 86400) + 1);
    $years = $days / 365;
    $full = 0.0;
    $share = 1.0;
    $capped = false;
    if ($country === 'AE') {
        if ($years >= 1) {
            $full = $wage / 30 * (21 * min($years, 5) + 30 * max(0.0, $years - 5));
            if ($full > $wage * 24) {
                $full = $wage * 24;
                $capped = true;
            }
        }
    } elseif ($country === 'SA') {
        $full = $wage / 2 * min($years, 5) + $wage * max(0.0, $years - 5);
        if ($reason === 'resigned') {
            $share = $years < 2 ? 0.0 : ($years < 5 ? 1 / 3 : ($years < 10 ? 2 / 3 : 1.0));
        }
    }
    return ['days' => $days, 'years' => $years, 'wage' => $wage, 'full' => money_round($full), 'share' => $share,
        'amount' => money_round($full * $share), 'capped' => $capped];
}

/** "3 years 41 days" */
function gratuity_service_text(int $days): string
{
    $y = intdiv($days, 365);
    $d = $days % 365;
    return $y ? t(':y years :d days', ['y' => $y, 'd' => $d]) : t(':d days', ['d' => $d]);
}

/**
 * One person's gratuity on a date (their last working day, or a month's end for the provision), from their salary then.
 * $reason: why they left ('' = not leaving: as if the company ended the contract). Null when it cannot be worked out.
 */
function gratuity_for(int $userId, string $asOf, ?string $reason = null): ?array
{
    if (!gratuity_on()) {
        return null;
    }
    $emp = hr_employment($userId);
    $join = (string)($emp['joining_date'] ?? '');
    $sal = salary_current($userId, $asOf);
    if ($join === '' || $join > $asOf || !$sal) {
        return null;
    }
    $codes = gratuity_components();
    $wage = 0.0;
    foreach (salary_components_by_id() as $id => $c) {
        if ($c['kind'] === 'earning' && in_array((string)$c['code'], $codes, true)) {
            $wage += (float)($sal['amounts'][$id] ?? 0);
        }
    }
    $reason ??= (string)($emp['exit_reason'] ?? '');
    return gratuity_calc(company_country(), $wage, $join, $asOf, $reason) + ['joining_date' => $join, 'as_of' => $asOf, 'reason' => $reason];
}

/** The adjustment name a gratuity is paid under. */
function gratuity_label(): string
{
    return t('End-of-service gratuity');
}

/* ---------- UAE Wage Protection System ---------- */

/**
 * The SIF salary file for a payroll run: one EDR line per person paid and an SCR line for the employer.
 * EDR: person ID (14 digits), their bank's routing code, IBAN, pay period start and end, days in it, fixed pay,
 * variable pay (adjustments added this month) and days of unpaid leave. SCR: employer ID (13 digits), the employer's
 * bank routing code, file date and time, salary month (MMYYYY), lines, total, currency and a reference.
 * Returns [file name, contents, problems]; with problems the file is not usable.
 */
function wps_sif(array $run, array $items, ?int $now = null): array
{
    $now ??= time();
    $employer = preg_replace('/\D/', '', (string)setting('wps_employer_id', ''));
    $bank = preg_replace('/\D/', '', (string)setting('wps_bank_routing', ''));
    $problems = [];
    if (strlen($employer) !== 13) {
        $problems[] = t('Settings → HR & Payroll: the MOHRE employer ID (13 digits) is missing.');
    }
    if (strlen($bank) !== 9) {
        $problems[] = t('Settings → HR & Payroll: the employer\'s bank routing code (9 digits) is missing.');
    }
    $from = $run['month'] . '-01';
    $to = date('Y-m-t', strtotime($from));
    $lines = [];
    $total = 0.0;
    foreach ($items as $i) {
        $d = $i['d'];
        $c = $d['calc'];
        if ($c['net'] <= 0) {
            continue;
        }
        $v = hr_values((int)$i['user_id']);
        $pid = (string)($v['labour_id'] ?? '');
        $route = (string)($v['bank_routing'] ?? '');
        $iban = strtoupper(preg_replace('/\s+/', '', (string)($v['bank_iban'] ?? ''))) ?: strtoupper(trim((string)($v['bank_account'] ?? '')));
        $miss = [];
        if (!preg_match('/^\d{14}$/', $pid)) {
            $miss[] = t('MOHRE person ID');
        }
        if (!preg_match('/^\d{9}$/', $route)) {
            $miss[] = t('bank routing code');
        }
        if ($iban === '') {
            $miss[] = t('IBAN');
        }
        if ($miss) {
            $problems[] = t(':name: no :what in their employee record.', ['name' => $i['name'], 'what' => implode(', ', $miss)]);
            continue;
        }
        $start = max($from, (string)($d['joining_date'] ?? '') ?: $from);
        $end = min($to, (string)($d['exit_date'] ?? '') ?: $to);
        $variable = 0.0;
        foreach ($d['lines'] as $l) {
            if (!empty($l['adjustment']) && $l['kind'] === 'earning') {
                $variable += (float)$l['amount'];
            }
        }
        $variable = min($variable, (float)$c['net']);
        $fixed = (float)$c['net'] - $variable;
        $total += (float)$c['net'];
        $lines[] = implode(',', ['EDR', $pid, $route, $iban, $start, $end, (int)round((strtotime($end) - strtotime($start)) / 86400) + 1,
            number_format($fixed, 2, '.', ''), number_format($variable, 2, '.', ''), (int)ceil((float)$d['unpaid_days'])]);
    }
    if (!$lines && !$problems) {
        $problems[] = t('Nobody in this payroll has pay to send.');
    }
    $lines[] = implode(',', ['SCR', $employer, $bank, date('Y-m-d', $now), date('Hi', $now), date('mY', strtotime($from)),
        count($lines), number_format($total, 2, '.', ''), 'AED', 'SALARY ' . date('mY', strtotime($from))]);
    return [$employer . date('ymdHis', $now) . '.SIF', implode("\r\n", $lines) . "\r\n", $problems];
}

/* ---------- Ready-made rules ---------- */

/**
 * Statutory rules to start a version from, for the company's country: [label, rules] or null.
 * UAE: pension (GPSSA) for UAE nationals, 11% employee and 12.5% employer; no income tax.
 * Saudi Arabia: GOSI on basic and housing up to 45,000 a month: annuities 9% + 9% and unemployment insurance (SANED)
 * 0.75% + 0.75% for Saudis, occupational hazards 2% employer for everyone; no income tax.
 */
function gulf_rule_template(): ?array
{
    $earnings = array_column(array_filter(salary_components(), fn($c) => $c['kind'] === 'earning'), 'code');
    $comps = fn(array $want) => array_values(array_intersect($want, $earnings));
    $base = fn(array $want) => $comps($want) ? ['base' => 'components', 'components' => $comps($want)] : ['base' => 'gross', 'components' => []];
    $item = fn(string $code, string $name, array $b, float $ee, float $er, float $ceiling, string $applies) => [
        'code' => $code, 'name' => $name, 'mode' => 'percent', 'employee' => $ee, 'employer' => $er, 'ceiling' => $ceiling,
        'min_wage' => 0.0, 'max_wage' => 0.0, 'tax_relief' => false, 'applies' => $applies] + $b;
    $noTax = generic_empty_rules()['tax'];
    switch (company_country()) {
        case 'AE':
            return [t('UAE: pension for UAE nationals (GPSSA)'), ['items' => [
                $item('PENSION', t('Pension (GPSSA)'), $base(['BASIC', 'HRA']), 11, 12.5, 50000, 'nationals'),
            ], 'tax' => $noTax]];
        case 'SA':
            $b = $base(['BASIC', 'HRA']);
            return [t('Saudi Arabia: GOSI'), ['items' => [
                $item('GOSI', t('GOSI annuities'), $b, 9, 9, 45000, 'nationals'),
                $item('SANED', t('Unemployment insurance (SANED)'), $b, 0.75, 0.75, 45000, 'nationals'),
                $item('OHAZ', t('Occupational hazards'), $b, 0, 2, 45000, 'all'),
            ], 'tax' => $noTax]];
    }
    return null;
}
