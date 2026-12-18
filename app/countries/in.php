<?php
/**
 * Country pack: India. PF (with EPS, EDLI and admin charges), ESI, professional tax by state, and income tax
 * under the new and old regimes (TDS projected over the financial year in payroll). The rates are dated
 * versions in statutory_rules (Payroll → Statutory rules) laid over the defaults below.
 * Functions named in_* are called through pack_call() (app/country.php) when the company country is India.
 */
declare(strict_types=1);

/** What this pack offers (see pack_has()). */
function in_features(): array
{
    return ['tax', 'statutory_rules', 'pf_esi', 'pt', 'form16', 'tax_regime'];
}

/** The financial year starts in April. */
function in_fy_start(): int
{
    return 4;
}

function tax_regimes(): array
{
    return ['new' => t('New regime'), 'old' => t('Old regime')];
}

/* ---------- Statutory rules ---------- */

/**
 * Default statutory rules (India). Check them each financial year.
 * PF: the employer's 12% is split into pension (EPS, 8.33% of the wage up to the EPS ceiling) and the rest to PF (EPF).
 * EDLI is worked out on the wage up to its ceiling; PF admin charges on the PF wage.
 * Slabs are [from, rate %]: income above "from" is taxed at that rate up to the next slab.
 * PT slabs are [minimum wage, tax]: the highest slab whose minimum is reached applies;
 * basis "month" uses the monthly gross, "half_year" uses 6 × monthly gross and spreads the tax over 6 months;
 * "feb" (optional) is the tax for February instead (Karnataka: 300, so the year adds up to 2,500).
 * These are the fallback: the dated versions in the statutory_rules table (Payroll → Statutory rules) win.
 */
function salary_default_rules(): array
{
    return [
        'pf'  => ['employee' => 12.0, 'employer' => 12.0, 'ceiling' => 25000.0, 'capped' => true,
                  'eps' => 8.33, 'eps_ceiling' => 25000.0, 'edli' => 0.5, 'edli_ceiling' => 25000.0, 'admin' => 0.5],
        'esi' => ['employee' => 0.75, 'employer' => 3.25, 'limit' => 21000.0],
        'ctc' => ['pf_charges' => true, 'gratuity' => true, 'gratuity_rate' => 4.81],
        'pt'  => [
            'KA' => ['basis' => 'month', 'slabs' => [[0, 0], [25000, 200]], 'feb' => 300],
            'TN' => ['basis' => 'half_year', 'slabs' => [[0, 0], [21001, 180], [30001, 425], [45001, 930], [60001, 1025], [75001, 1250]]],
        ],
        'tax' => [
            'new' => [
                'std' => 75000, 'rebate_limit' => 1200000, 'rebate_max' => 60000, 'marginal_relief' => true,
                'slabs' => [[0, 0], [400000, 5], [800000, 10], [1200000, 15], [1600000, 20], [2000000, 25], [2400000, 30]],
                'surcharge' => [[5000000, 10], [10000000, 15], [20000000, 25]],
            ],
            'old' => [
                'std' => 50000, 'rebate_limit' => 500000, 'rebate_max' => 12500, 'marginal_relief' => false,
                'slabs' => [[0, 0], [250000, 5], [500000, 20], [1000000, 30]],
                'surcharge' => [[5000000, 10], [10000000, 15], [20000000, 25], [50000000, 37]],
            ],
            'cess' => 4.0,
        ],
    ];
}

/** Default rules with a version's sections laid over them (each section replaced whole: pf, esi, pt, tax by regime). */
function statutory_apply(array $base, array $over): array
{
    foreach (['pf', 'esi'] as $k) {
        if (isset($over[$k]) && is_array($over[$k])) {
            $base[$k] = array_replace($base[$k], $over[$k]);
        }
    }
    if (isset($over['pt']) && is_array($over['pt'])) {
        $base['pt'] = $over['pt'];
    }
    foreach (['new', 'old'] as $k) {
        if (isset($over['tax'][$k]) && is_array($over['tax'][$k])) {
            $base['tax'][$k] = array_replace($base['tax'][$k], $over['tax'][$k]);
        }
    }
    if (isset($over['tax']['cess'])) {
        $base['tax']['cess'] = (float)$over['tax']['cess'];
    }
    return $base;
}

/**
 * India's rules on a date (default today): the statutory version in force then, with the company's
 * choices: PF on the capped or full wage, and what the CTC includes.
 */
function in_rules(?string $date = null): array
{
    $r = salary_default_rules();
    $v = statutory_version_on($date ?? today());
    if ($v) {
        $r = statutory_apply($r, $v['rules']);
    }
    $r['pf']['capped'] = setting('pf_wage_capped', '1') === '1';
    $r['ctc']['pf_charges'] = setting('ctc_pf_charges', '1') === '1';
    $r['ctc']['gratuity'] = setting('ctc_gratuity', '1') === '1';
    $r['ctc']['gratuity_rate'] = (float)setting('gratuity_rate', '4.81');
    return $r;
}

/** Professional tax for one month ($month 1-12 when known, for a different February amount). */
function salary_pt(string $state, float $gross, array $rules, int $month = 0): float
{
    $cfg = $rules['pt'][$state] ?? null;
    if (!$cfg || $gross <= 0) {
        return 0.0;
    }
    $basis = $cfg['basis'] === 'half_year' ? $gross * 6 : $gross;
    $tax = 0.0;
    foreach ($cfg['slabs'] as [$min, $amount]) {
        if ($basis >= $min) {
            $tax = (float)$amount;
        }
    }
    if ($month === 2 && $tax > 0 && isset($cfg['feb'])) {
        return (float)$cfg['feb'];
    }
    return $cfg['basis'] === 'half_year' ? round($tax / 6) : $tax;
}

/** Whether PT is set up for a state code (others give 0). */
function salary_pt_known(string $state, array $rules): bool
{
    return $state === 'NONE' || $state === '' || isset($rules['pt'][$state]);
}

/** Income tax for a year on taxable income, after rebate, surcharge and cess; rounded to ₹10. */
function salary_income_tax(float $taxable, string $regime, array $rules): float
{
    $r = $rules['tax'][$regime] ?? $rules['tax']['new'];
    if ($taxable <= 0) {
        return 0.0;
    }
    $tax = 0.0;
    $slabs = $r['slabs'];
    foreach ($slabs as $i => [$from, $rate]) {
        $to = $slabs[$i + 1][0] ?? PHP_FLOAT_MAX;
        if ($taxable > $from) {
            $tax += (min($taxable, $to) - $from) * $rate / 100;
        }
    }
    if ($taxable <= $r['rebate_limit']) {
        $tax = max(0.0, $tax - $r['rebate_max']);
    } elseif (!empty($r['marginal_relief'])) {
        // Just above the rebate limit, tax is never more than the income above the limit.
        $tax = min($tax, $taxable - $r['rebate_limit']);
    }
    $sur = 0.0;
    foreach ($r['surcharge'] as [$from, $rate]) {
        if ($taxable > $from) {
            $sur = (float)$rate;
        }
    }
    $tax += $tax * $sur / 100;
    $tax += $tax * $rules['tax']['cess'] / 100;
    return round($tax / 10) * 10;
}

/**
 * One month's pay from the component amounts (India).
 * $lines: [['id','code','name','kind','amount','taxable','in_pf_wage','in_esi_wage'], ...] (monthly amounts)
 * $who:   ['pf' => bool, 'esi' => bool, 'pt_state' => code, 'regime' => 'new'|'old',
 *          'other_income' => yearly, 'deductions' => yearly (old regime only)]
 * Returns gross, the statutory amounts, income tax for the year and a month, net pay and the cost to company
 * (gross + employer PF, ESI, PF admin and EDLI, gratuity provision and employer benefits, as the rules include them).
 */
function in_compute(array $lines, array $who, array $rules): array
{
    $gross = $pfWage = $esiWage = $taxableMonth = $otherDed = $benefits = 0.0;
    foreach ($lines as $l) {
        $amt = (float)$l['amount'];
        if ($l['kind'] === 'deduction') {
            $otherDed += $amt;
            continue;
        }
        if ($l['kind'] === 'benefit') {
            $benefits += $amt;
            continue;
        }
        $gross += $amt;
        $pfWage += !empty($l['in_pf_wage']) ? $amt : 0;
        $esiWage += !empty($l['in_esi_wage']) ? $amt : 0;
        $taxableMonth += !empty($l['taxable']) ? $amt : 0;
    }
    $pf = $rules['pf'];
    $pfOn = !empty($who['pf']) && $pfWage > 0;
    $pfBase = !empty($pf['capped']) ? min($pfWage, $pf['ceiling']) : $pfWage;
    $pfEe = $pfOn ? round($pfBase * $pf['employee'] / 100) : 0.0;
    $pfEr = $pfOn ? round($pfBase * $pf['employer'] / 100) : 0.0;
    $eps = $pfOn ? min($pfEr, round(min($pfBase, $pf['eps_ceiling']) * $pf['eps'] / 100)) : 0.0;
    $pfCharges = !empty($rules['ctc']['pf_charges']);
    $edli = $pfOn && $pfCharges ? round(min($pfBase, $pf['edli_ceiling']) * $pf['edli'] / 100) : 0.0;
    $admin = $pfOn && $pfCharges ? round($pfBase * $pf['admin'] / 100) : 0.0;
    // ESI is due on the rate of wages: in payroll, a short month (joining, unpaid days) does not make it due.
    $esiRate = (float)($who['esi_rate_wage'] ?? $esiWage);
    $esiOn = !empty($who['esi']) && $esiWage > 0 && $esiRate <= $rules['esi']['limit'];
    $esiEe = $esiOn ? ceil($esiWage * $rules['esi']['employee'] / 100) : 0.0;
    $esiEr = $esiOn ? ceil($esiWage * $rules['esi']['employer'] / 100) : 0.0;
    // Gratuity is on Basic (and DA): the PF wage before any ceiling.
    $gratuity = !empty($rules['ctc']['gratuity']) ? round($pfWage * $rules['ctc']['gratuity_rate'] / 100) : 0.0;
    $pt = salary_pt((string)($who['pt_state'] ?? ''), $gross, $rules, (int)($who['pt_month'] ?? 0));

    $regime = ($who['regime'] ?? 'new') === 'old' ? 'old' : 'new';
    $tr = $rules['tax'][$regime];
    $taxable = $taxableMonth * 12 + (float)($who['other_income'] ?? 0) - $tr['std'];
    if ($regime === 'old') {
        // Old regime: professional tax and declared deductions (80C including employee PF, 80D, HRA exemption...).
        $taxable -= $pt * 12 + (float)($who['deductions'] ?? 0);
    }
    $taxable = max(0.0, $taxable);
    $taxYear = salary_income_tax($taxable, $regime, $rules);
    $tds = round($taxYear / 12);
    $totalDed = $pfEe + $esiEe + $pt + $tds + $otherDed;
    return [
        'gross' => $gross, 'pf_wage' => $pfWage, 'pf_base' => $pfBase, 'esi_wage' => $esiWage,
        'pf_employee' => $pfEe, 'pf_employer' => $pfEr, 'eps' => $eps, 'epf_employer' => $pfEr - $eps,
        'edli' => $edli, 'pf_admin' => $admin,
        'esi_employee' => $esiEe, 'esi_employer' => $esiEr, 'gratuity' => $gratuity, 'benefits' => $benefits,
        'pt' => $pt, 'tds' => $tds, 'other_deductions' => $otherDed, 'total_deductions' => $totalDed,
        'net' => $gross - $totalDed, 'employer_cost' => $gross + $pfEr + $edli + $admin + $esiEr + $gratuity + $benefits,
        'taxable_year' => $taxable, 'tax_year' => $taxYear, 'regime' => $regime,
    ];
}

/** Who the calculation is for: PF and ESI flags and the professional tax state from the employment record. */
function in_person(array $emp): array
{
    // Not filled in yet: PF and ESI are assumed to apply (ESI only matters up to its wage limit).
    $flag = fn($v) => $v === null || $v === '' || (int)$v === 1;
    return [
        'pf' => $flag($emp['pf_applicable'] ?? null),
        'esi' => $flag($emp['esi_applicable'] ?? null),
        'pt_state' => (string)($emp['pt_state'] ?? ''),
    ];
}

/**
 * Payroll: add what the month's calculation needs to $who. ESI is due on the full month's ESI wage (rate of wages),
 * so a short month does not make it due; professional tax can differ in February.
 */
function in_payroll_who(array $who, array $rateAmounts, array $components, string $month): array
{
    $esiRate = 0.0;
    foreach ($rateAmounts as $id => $amt) {
        $c = $components[$id] ?? null;
        if ($c && $c['kind'] === 'earning' && !empty($c['in_esi_wage'])) {
            $esiRate += (float)$amt;
        }
    }
    return $who + ['esi_rate_wage' => $esiRate, 'pt_month' => (int)substr($month, 5, 2)];
}

/**
 * Payroll: income tax for the month. The tax on the projected year (taxable pay already paid, this month, and the
 * current salary for the months left), less tax already deducted, spread over the months left; HR can set it by hand.
 * Returns [calc with tds, taxable_year, tax_year, total_deductions and net, ['tds_auto' => ..., 'tds_override' => ...]].
 */
function in_payroll_tax(array $in, array $calc, float $taxableMonth): array
{
    $regime = $calc['regime'];
    $tr = $in['rules']['tax'][$regime];
    $left = max(0, (int)$in['months_left']);
    $year = (float)$in['ytd']['taxable'] + $taxableMonth + (float)$in['future_taxable'] * $left
        + (float)($in['who']['other_income'] ?? 0) - $tr['std'];
    if ($regime === 'old') {
        $year -= $calc['pt'] * ($left + 1) + (float)($in['ytd']['pt'] ?? 0) + (float)($in['who']['deductions'] ?? 0);
    }
    $year = max(0.0, $year);
    $taxYear = salary_income_tax($year, $regime, $in['rules']);
    $tdsDue = max(0.0, $taxYear - (float)$in['ytd']['tds']);
    $tds = round($tdsDue / ($left + 1));
    $override = $in['tds_override'] ?? null;
    if ($override !== null && $override !== '') {
        $tds = max(0.0, round((float)$override));
    }
    $calc['tds'] = $tds;
    $calc['taxable_year'] = $year;
    $calc['tax_year'] = $taxYear;
    $calc['total_deductions'] = $calc['pf_employee'] + $calc['esi_employee'] + $calc['pt'] + $tds + $calc['other_deductions'];
    $calc['net'] = $calc['gross'] - $calc['total_deductions'];
    return [$calc, [
        'tds_auto' => round($tdsDue / ($left + 1)),
        'tds_override' => $override !== null && $override !== '' ? round((float)$override) : null,
    ]];
}

/**
 * The statutory lines of a calculation, for every screen that shows pay: 'employee' (taken from pay) and
 * 'employer' (paid on top), each [code => [label, amount, hint]]. $estimate: a salary estimate (income tax always shown).
 * $rules (optional) adds hints such as "12% of ₹15,000"; $who adds the professional tax state.
 */
function in_pay_lines(array $c, ?array $rules = null, array $who = [], bool $estimate = false): array
{
    $g = fn(string $k) => (float)($c[$k] ?? 0);
    $taxLabel = $estimate ? t('Income tax (estimate)') : t('Income tax (TDS)');
    $regime = (string)($c['regime'] ?? '');
    return [
        'employee' => [
            'PF' => [t('Employee PF'), $g('pf_employee'), $rules && isset($c['pf_base'])
                ? '(' . t(':n% of :wage', ['n' => fmt_days((float)$rules['pf']['employee']), 'wage' => fmt_money((float)$c['pf_base'])]) . ')' : ''],
            'ESI' => [t('Employee ESI'), $g('esi_employee'), ''],
            'PT' => [t('Professional tax'), $g('pt'), ($who['pt_state'] ?? '') !== '' ? '(' . $who['pt_state'] . ')' : ''],
            'TDS' => [$taxLabel, $g('tds'), $estimate && $regime !== '' ? '(' . (tax_regimes()[$regime] ?? $regime) . ')' : '', $estimate],
        ],
        'employer' => [
            'PF_ER' => [t('Employer PF'), $g('pf_employer'), $rules
                ? '(' . t('pension :eps + PF :epf', ['eps' => fmt_money($g('eps')), 'epf' => fmt_money($g('epf_employer'))]) . ')' : ''],
            'PF_ADMIN' => [t('PF admin and EDLI'), $g('pf_admin') + $g('edli'), $rules ? '(' . fmt_money($g('pf_admin')) . ' + ' . fmt_money($g('edli')) . ')' : ''],
            'ESI_ER' => [t('Employer ESI'), $g('esi_employer'), ''],
            'GRATUITY' => [t('Gratuity provision'), $g('gratuity'), $rules
                ? '(' . t(':n% of Basic', ['n' => fmt_days((float)$rules['ctc']['gratuity_rate'])]) . ')' : ''],
        ],
    ];
}

/** Things to check before paying someone (India). */
function in_warnings(array $calc, array $hr, array $who, array $rules): array
{
    $warn = [];
    if ($calc['net'] > 0 && (trim($hr['bank_account'] ?? '') === '' || trim($hr['bank_ifsc'] ?? '') === '')) {
        $warn[] = t('No bank account or IFSC in their employee record.');
    }
    if ($calc['pf_employee'] > 0 && trim($hr['uan'] ?? '') === '') {
        $warn[] = t('PF is deducted but there is no UAN.');
    }
    if ($calc['esi_employee'] > 0 && trim($hr['esic_number'] ?? '') === '') {
        $warn[] = t('ESI is deducted but there is no ESI number.');
    }
    if ($calc['tds'] > 0 && trim($hr['pan'] ?? '') === '') {
        $warn[] = t('Income tax is deducted but there is no PAN (tax may need to be at 20%).');
    }
    if ((string)$who['pt_state'] === '') {
        $warn[] = t('No professional tax state in their employee record, so no professional tax is deducted.');
    } elseif (!salary_pt_known((string)$who['pt_state'], $rules)) {
        $warn[] = t('Professional tax for :state is not set up, so it is 0.', ['state' => pt_states()[$who['pt_state']] ?? $who['pt_state']]);
    }
    return $warn;
}

/** ID numbers printed on a payslip: [label, value] (empty values are left out). */
function in_payslip_ids(array $hr, array $calc): array
{
    return [
        [t('PAN'), strtoupper(trim($hr['pan'] ?? ''))],
        [t('UAN'), trim($hr['uan'] ?? '')],
        [t('ESI number'), !empty($calc['esi_employee']) ? trim($hr['esic_number'] ?? '') : ''],
    ];
}

/** The account shown (masked) on a payslip. */
function in_payslip_account(array $hr): string
{
    return mask_account((string)($hr['bank_account'] ?? ''));
}

/** Bank transfer sheet columns after name and employee ID: [label, value from the employee record]. */
function in_bank_columns(array $hr): array
{
    return [
        [t('Account number'), trim($hr['bank_account'] ?? '')],
        [t('IFSC'), strtoupper(trim($hr['bank_ifsc'] ?? ''))],
    ];
}

/** Statutory exports on a payroll run: type => label (the register and bank sheet are always there). */
function in_exports(): array
{
    return [
        'ecr' => t('PF ECR (text file)'),
        'esi' => t('ESI contributions (Excel)'),
        'pt' => t('Professional tax by state (Excel)'),
        'tds' => t('Income tax (TDS) (Excel)'),
    ];
}

/**
 * The year's income tax from locked pay ([month => item data]) for the salary statement and Form 16 Part B:
 * gross, the part not taxable, deductions the regime allows, taxable income, tax on it and income tax deducted.
 */
function in_year_tax(array $items, array $rules): ?array
{
    if (!$items) {
        return null;
    }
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
    $std = (float)$rules['tax'][$regime]['std'];
    $other = (float)($last['who']['other_income'] ?? 0);
    $ded = $regime === 'old' ? (float)($last['who']['deductions'] ?? 0) : 0.0;
    $income = max(0.0, $taxable + $other - $std - ($regime === 'old' ? $pt + $ded : 0));
    return ['months' => count($items), 'regime' => $regime, 'gross' => $gross, 'exempt' => $gross - $taxable, 'taxable_salary' => $taxable,
        'std' => $std, 'pt' => $pt, 'other_income' => $other, 'deductions' => $ded, 'taxable_income' => $income,
        'tax' => salary_income_tax($income, $regime, $rules), 'tds' => $tds];
}
