<?php
/**
 * Salary: the components master, each employee's salary as dated revisions (amounts encrypted),
 * and the pay calculation (PF, ESI, professional tax, income tax) shared with payroll.
 *
 * The calculation functions (salary_compute, salary_from_ctc, salary_income_tax, salary_pt) are pure:
 * no database, no request. They take the statutory rules as an argument.
 */
declare(strict_types=1);

/* ---------- Access ---------- */

/** Salaries are seen by payroll people only (payroll.view / payroll.manage / HR access level 3). */
function salary_can_view(): bool
{
    return payroll_can_view();
}

function salary_can_manage(): bool
{
    return payroll_can_manage();
}

/* ---------- Money ---------- */

/** 1234567.5 → "₹12,34,568" (Indian grouping, whole rupees). */
function fmt_money(float $amount, bool $symbol = true): string
{
    $neg = $amount < 0;
    $n = (string)abs((int)round($amount));
    if (strlen($n) > 3) {
        $last = substr($n, -3);
        $rest = substr($n, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $n = $rest . ',' . $last;
    }
    return ($neg ? '−' : '') . ($symbol ? '₹' : '') . $n;
}

/* ---------- Components ---------- */

function salary_components(bool $activeOnly = false): array
{
    return rows('SELECT * FROM salary_components' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY kind = \'deduction\', sort_order, name');
}

function salary_components_by_id(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (salary_components() as $c) {
            $cache[(int)$c['id']] = $c;
        }
    }
    return $cache;
}

function salary_calcs(): array
{
    return [
        'pct_gross' => t('% of gross pay'),
        'pct_ctc'   => t('% of monthly CTC'),
        'pct_basic' => t('% of Basic'),
        'fixed'     => t('Fixed amount'),
        'balance'   => t('What is left of the gross pay'),
    ];
}

function salary_kinds(): array
{
    return ['earning' => t('Earning'), 'deduction' => t('Deduction'), 'benefit' => t('Employer benefit')];
}

/** What the amounts are filled from. */
function salary_fill_modes(): array
{
    return ['ctc' => t('Annual CTC'), 'take_home_month' => t('Monthly take-home'), 'take_home_year' => t('Yearly take-home')];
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

/** Dated statutory rule versions, newest first ([] before migration 017). */
function statutory_versions(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        try {
            $cache = rows('SELECT s.*, u.name AS created_by_name FROM statutory_rules s LEFT JOIN users u ON u.id = s.created_by ORDER BY s.effective_from DESC');
        } catch (PDOException $e) {
            $cache = [];
        }
        foreach ($cache as &$v) {
            $d = json_decode((string)$v['data'], true);
            $v['rules'] = is_array($d) ? $d : [];
        }
        unset($v);
    }
    return $cache;
}

/** The version in force on a date, or null. */
function statutory_version_on(string $date): ?array
{
    foreach (statutory_versions() as $v) {
        if ($v['effective_from'] <= $date) {
            return $v;
        }
    }
    return null;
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
 * The rules in use on a date (default today): the statutory version in force then, with the company's
 * choices: PF on the capped or full wage, and what the CTC includes.
 */
function salary_rules(?string $date = null): array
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
 * One month's pay from the component amounts.
 * $lines: [['id','code','name','kind','amount','taxable','in_pf_wage','in_esi_wage'], ...] (monthly amounts)
 * $who:   ['pf' => bool, 'esi' => bool, 'pt_state' => code, 'regime' => 'new'|'old',
 *          'other_income' => yearly, 'deductions' => yearly (old regime only)]
 * Returns gross, the statutory amounts, income tax for the year and a month, net pay and the cost to company
 * (gross + employer PF, ESI, PF admin and EDLI, gratuity provision and employer benefits, as the rules include them).
 */
function salary_compute(array $lines, array $who, array $rules): array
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

/** Component amounts for a monthly gross pay $g (and a monthly CTC $m for components set as % of CTC). */
function salary_split(float $g, float $m, array $components): array
{
    $amounts = [];
    $basic = 0.0;
    $balanceId = null;
    foreach ($components as $c) {
        if (!$c['is_active']) {
            continue;
        }
        $id = (int)$c['id'];
        if ($c['kind'] === 'earning' && $c['calc'] === 'balance') {
            $balanceId ??= $id;
        } elseif ($c['calc'] === 'pct_gross') {
            $amounts[$id] = round($g * (float)$c['rate'] / 100);
        } elseif ($c['calc'] === 'pct_ctc') {
            $amounts[$id] = round($m * (float)$c['rate'] / 100);
        }
        if ($c['code'] === 'BASIC') {
            $amounts[$id] ??= round((float)$c['rate']);   // a fixed Basic
            $basic = $amounts[$id];
        }
    }
    foreach ($components as $c) {
        $id = (int)$c['id'];
        if ($c['is_active'] && !isset($amounts[$id]) && $id !== $balanceId) {
            $amounts[$id] = $c['calc'] === 'pct_basic' ? round($basic * (float)$c['rate'] / 100) : round((float)$c['rate']);
        }
    }
    $known = 0.0;
    foreach ($components as $c) {
        if ($c['kind'] === 'earning' && isset($amounts[(int)$c['id']])) {
            $known += $amounts[(int)$c['id']];
        }
    }
    if ($balanceId !== null) {
        $amounts[$balanceId] = round($g - $known);
    }
    return $amounts;
}

/**
 * Fill the component amounts from a target: 'ctc' (yearly CTC), 'take_home_month' or 'take_home_year'.
 * Finds the monthly gross that gives the target, then splits it. Returns [amounts, warnings, ctc_annual].
 */
function salary_fill(string $mode, float $target, array $components, array $who, array $rules): array
{
    $active = array_values(array_filter($components, fn($c) => $c['is_active']));
    $byId = [];
    foreach ($active as $c) {
        $byId[(int)$c['id']] = $c;
    }
    $lines = function (array $amounts) use ($byId): array {
        $out = [];
        foreach ($amounts as $id => $a) {
            $c = $byId[$id];
            $out[] = ['id' => $id, 'code' => $c['code'], 'name' => $c['name'], 'kind' => $c['kind'], 'amount' => $a,
                'taxable' => $c['taxable'], 'in_pf_wage' => $c['in_pf_wage'], 'in_esi_wage' => $c['in_esi_wage']];
        }
        return $out;
    };
    $isCtc = $mode === 'ctc';
    $goal = $isCtc ? $target / 12 : ($mode === 'take_home_year' ? $target / 12 : $target);
    $m = $isCtc ? $goal : 0.0;   // monthly CTC, for components set as % of CTC
    $eval = function (float $g) use (&$m, $active, $lines, $who, $rules, $isCtc): array {
        $amounts = salary_split($g, $m, $active);
        $calc = salary_compute($lines($amounts), $who, $rules);
        return [$isCtc ? $calc['employer_cost'] : $calc['net'], $amounts, $calc];
    };
    $best = null;
    // Take-home mode with components as % of CTC: the CTC depends on the result, so settle it in a few rounds.
    for ($round = 0; $round < ($isCtc ? 1 : 4); $round++) {
        $lo = 0.0;
        $hi = max(1000.0, $goal * 3);
        while ($hi - $lo > 1) {
            $mid = floor(($lo + $hi) / 2);
            [$v] = $eval($mid);
            if ($v < $goal) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        // Steps (PT slabs, the ESI limit) can make the nearest whole rupee either side the better fit.
        $best = null;
        for ($g = max(0, $hi - 3); $g <= $hi + 3; $g++) {
            [$v, $amounts, $calc] = $eval($g);
            $d = abs($v - $goal);
            if ($best === null || $d < $best['diff'] - 0.001) {
                $best = ['diff' => $d, 'amounts' => $amounts, 'calc' => $calc];
            }
        }
        if ($isCtc) {
            break;
        }
        $m = $best['calc']['employer_cost'];
    }
    $warnings = [];
    $balance = array_filter($active, fn($c) => $c['kind'] === 'earning' && $c['calc'] === 'balance');
    if (!$balance) {
        $warnings[] = t('No earning takes what is left of the gross pay, so the amounts may not add up.');
    }
    foreach ($best['amounts'] as $id => $a) {
        if ($a < 0) {
            $warnings[] = t('The amount is too low for these percentages: :name would be below zero.', ['name' => $byId[$id]['name']]);
            $best['amounts'][$id] = 0.0;
        }
    }
    if ($best['diff'] >= 1) {
        $warnings[] = t('The closest the amounts can get is :amount away from the target.', ['amount' => fmt_money($best['diff'])]);
    }
    $ctcAnnual = $isCtc ? $target : $best['calc']['employer_cost'] * 12;
    return [$best['amounts'], $warnings, $ctcAnnual];
}

/* ---------- Revisions (encrypted) ---------- */

/** Who the calculation is for: PF/ESI flags and PT state from the employment record. */
function salary_person(int $userId): array
{
    $emp = hr_employment($userId);
    // Not filled in yet: PF and ESI are assumed to apply (ESI only matters up to its wage limit).
    $flag = fn($v) => $v === null || $v === '' || (int)$v === 1;
    return [
        'pf' => $flag($emp['pf_applicable'] ?? null),
        'esi' => $flag($emp['esi_applicable'] ?? null),
        'pt_state' => (string)($emp['pt_state'] ?? ''),
    ];
}

function salary_decode(array $row): array
{
    $data = json_decode(hr_decrypt((string)$row['data']), true);
    $data = is_array($data) ? $data : [];
    $row['ctc_annual'] = (float)($data['ctc_annual'] ?? 0);
    $row['amounts'] = array_map('floatval', (array)($data['amounts'] ?? []));
    $row['tax_regime'] = ($data['tax_regime'] ?? 'new') === 'old' ? 'old' : 'new';
    $row['other_income'] = (float)($data['other_income'] ?? 0);
    $row['deductions'] = (float)($data['deductions'] ?? 0);
    $row['fill_mode'] = array_key_exists($data['fill_mode'] ?? '', salary_fill_modes()) ? $data['fill_mode'] : 'ctc';
    $row['fill_amount'] = (float)($data['fill_amount'] ?? 0);
    unset($row['data']);
    return $row;
}

/** All revisions of one person, newest first. */
function salary_revisions(int $userId): array
{
    return array_map('salary_decode', rows(
        'SELECT s.*, u.name AS created_by_name FROM salary_structures s LEFT JOIN users u ON u.id = s.created_by
         WHERE s.user_id = ? ORDER BY s.effective_from DESC',
        [$userId]
    ));
}

/** The salary in force on a date (default today), or null. */
function salary_current(int $userId, ?string $date = null): ?array
{
    $r = row('SELECT * FROM salary_structures WHERE user_id = ? AND effective_from <= ? ORDER BY effective_from DESC LIMIT 1', [$userId, $date ?? today()]);
    return $r ? salary_decode($r) : null;
}

function salary_revision(int $id): ?array
{
    $r = row('SELECT * FROM salary_structures WHERE id = ?', [$id]);
    return $r ? salary_decode($r) : null;
}

/** Save a revision (new, or replace $id). $data: ctc_annual, amounts, tax_regime, other_income, deductions. */
function salary_save(int $userId, string $effectiveFrom, array $data, ?string $reason, ?int $id = null): int
{
    $json = json_encode([
        'ctc_annual' => (float)$data['ctc_annual'],
        'amounts' => array_map(fn($v) => (float)$v, array_filter((array)$data['amounts'], fn($v) => (float)$v != 0.0)),
        'tax_regime' => $data['tax_regime'] === 'old' ? 'old' : 'new',
        'other_income' => (float)($data['other_income'] ?? 0),
        'deductions' => (float)($data['deductions'] ?? 0),
        'fill_mode' => $data['fill_mode'] ?? 'ctc',
        'fill_amount' => (float)($data['fill_amount'] ?? 0),
    ], JSON_THROW_ON_ERROR);
    $cols = ['effective_from' => $effectiveFrom, 'data' => hr_encrypt($json), 'reason' => $reason];
    if ($id) {
        update('salary_structures', $cols + ['updated_at' => now()], ['id' => $id]);
        return $id;
    }
    return insert('salary_structures', $cols + ['user_id' => $userId, 'created_by' => uid(), 'created_at' => now()]);
}

/** Lines for salary_compute() from a revision's amounts (components with an amount, in display order). */
function salary_lines(array $amounts): array
{
    $lines = [];
    foreach (salary_components() as $c) {
        $a = (float)($amounts[(int)$c['id']] ?? 0);
        if ($a == 0.0 && !$c['is_active']) {
            continue;
        }
        if ($a == 0.0 && $c['calc'] !== 'balance' && $c['code'] !== 'BASIC') {
            continue;
        }
        $lines[] = ['id' => (int)$c['id'], 'code' => $c['code'], 'name' => $c['name'], 'kind' => $c['kind'], 'amount' => $a,
            'taxable' => (int)$c['taxable'], 'in_pf_wage' => (int)$c['in_pf_wage'], 'in_esi_wage' => (int)$c['in_esi_wage']];
    }
    return $lines;
}

/**
 * When the amounts no longer give what they were filled from (someone changed them by hand),
 * a sentence saying by how much; else null. $data has fill_mode and fill_amount (or only ctc_annual).
 */
function salary_target_gap(array $data, array $calc): ?string
{
    $mode = $data['fill_mode'] ?? 'ctc';
    $target = (float)(($data['fill_amount'] ?? 0) ?: ($mode === 'ctc' ? ($data['ctc_annual'] ?? 0) : 0));
    if ($target <= 0) {
        return null;
    }
    [$got, $label, $tolerance] = match ($mode) {
        'take_home_month' => [$calc['net'], t('monthly take-home'), 1],
        'take_home_year'  => [$calc['net'] * 12, t('yearly take-home'), 12],
        default           => [$calc['employer_cost'] * 12, t('annual CTC'), 12],
    };
    $diff = $got - $target;
    if (abs($diff) < $tolerance) {
        return null;
    }
    return t('These amounts give a :what of :got, which is :amount :diff the :target entered.', [
        'what' => $label, 'got' => fmt_money($got), 'amount' => fmt_money(abs($diff)),
        'diff' => $diff > 0 ? t('more than') : t('less than'), 'target' => fmt_money($target),
    ]);
}

/** The calculation for a revision of a person. */
function salary_breakdown(int $userId, array $rev): array
{
    $who = salary_person($userId) + ['regime' => $rev['tax_regime'], 'other_income' => $rev['other_income'], 'deductions' => $rev['deductions']];
    if (isset($rev['pt_state'])) {
        $who['pt_state'] = (string)$rev['pt_state'];   // the salary form's choice, before it is saved
    }
    $lines = salary_lines($rev['amounts']);
    return ['lines' => $lines, 'calc' => salary_compute($lines, $who, salary_rules()), 'who' => $who];
}

/** Set ctc_annual: the CTC entered, or (when filled from take-home) the yearly cost of the amounts. */
function salary_with_ctc(int $userId, array $data): array
{
    if ($data['fill_mode'] !== 'ctc') {
        $data['ctc_annual'] = salary_breakdown($userId, $data)['calc']['employer_cost'] * 12;
    }
    return $data;
}

/** People whose salary payroll handles: active staff on payroll (employed today or later). */
function salary_people(?array $onlyIds = null): array
{
    $sql = "SELECT u.id, u.name, u.email, u.department_id, d.name AS department, u.designation,
                   e.employee_code, e.joining_date, e.exit_date, e.pt_state, e.pf_applicable, e.esi_applicable
            FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN hr_employment e ON e.user_id = u.id
            WHERE u.is_active = 1 AND r.slug NOT IN ('client', 'super_admin')
              AND (e.on_payroll IS NULL OR e.on_payroll = 1)
              AND (e.exit_date IS NULL OR e.exit_date >= ?)";
    $params = [date('Y-m-01')];
    if ($onlyIds !== null) {
        if (!$onlyIds) {
            return [];
        }
        $sql .= ' AND u.id IN (' . in_list($onlyIds) . ')';
        $params = array_merge($params, array_values($onlyIds));
    }
    return rows($sql . ' ORDER BY u.name', $params);
}
