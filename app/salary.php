<?php
/**
 * Salary: the components master, each employee's salary as dated revisions (amounts encrypted),
 * and filling the amounts from a CTC or take-home pay. The calculation itself (statutory deductions, income tax)
 * comes from the country pack (app/countries/): salary_compute() and salary_rules() call it.
 *
 * salary_compute and salary_fill are pure: no database, no request. They take the rules as an argument.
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

/* ---------- Statutory rules ---------- */

/** The company country's dated statutory rule versions, newest first ([] before migration 017). */
function statutory_versions(bool $refresh = false): array
{
    static $cache = [];
    $country = company_country();
    if (!isset($cache[$country]) || $refresh) {
        try {
            $list = rows('SELECT s.*, u.name AS created_by_name FROM statutory_rules s LEFT JOIN users u ON u.id = s.created_by
                          WHERE s.country = ? ORDER BY s.effective_from DESC', [$country]);
        } catch (PDOException $e) {
            $list = [];
        }
        foreach ($list as &$v) {
            $d = json_decode((string)$v['data'], true);
            $v['rules'] = is_array($d) ? $d : [];
        }
        unset($v);
        $cache[$country] = $list;
    }
    return $cache[$country];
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

/**
 * The rules in use on a date (default today): the country pack's rules, with the statutory version in force then.
 */
function salary_rules(?string $date = null): array
{
    return pack_call('rules', $date);
}

/**
 * One month's pay from the component amounts, as the country pack works it out.
 * $lines: [['id','code','name','kind','amount','taxable','in_pf_wage','in_esi_wage'], ...] (monthly amounts)
 * Always returns gross, benefits, other_deductions, tds (income tax), total_deductions, net, employer_cost,
 * taxable_year and tax_year, plus the pack's own figures (India: PF, ESI, professional tax...).
 */
function salary_compute(array $lines, array $who, array $rules): array
{
    return pack_call('compute', $lines, $who, $rules);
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
            $amounts[$id] = money_round($g * (float)$c['rate'] / 100);
        } elseif ($c['calc'] === 'pct_ctc') {
            $amounts[$id] = money_round($m * (float)$c['rate'] / 100);
        }
        if ($c['code'] === 'BASIC') {
            $amounts[$id] ??= money_round((float)$c['rate']);   // a fixed Basic
            $basic = $amounts[$id];
        }
    }
    foreach ($components as $c) {
        $id = (int)$c['id'];
        if ($c['is_active'] && !isset($amounts[$id]) && $id !== $balanceId) {
            $amounts[$id] = $c['calc'] === 'pct_basic' ? money_round($basic * (float)$c['rate'] / 100) : money_round((float)$c['rate']);
        }
    }
    $known = 0.0;
    foreach ($components as $c) {
        if ($c['kind'] === 'earning' && isset($amounts[(int)$c['id']])) {
            $known += $amounts[(int)$c['id']];
        }
    }
    if ($balanceId !== null) {
        $amounts[$balanceId] = money_round($g - $known);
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
    // The search runs in the currency's smallest step (a rupee, a fils, a cent), counted as whole units.
    $unit = (float)money_step();
    $at = fn(int $n) => money_round($n * $unit);
    // Take-home mode with components as % of CTC: the CTC depends on the result, so settle it in a few rounds.
    for ($round = 0; $round < ($isCtc ? 1 : 4); $round++) {
        $lo = 0;
        $hi = (int)ceil(max(1000.0, $goal * 3) / $unit);
        while ($hi - $lo > 1) {
            $mid = intdiv($lo + $hi, 2);
            [$v] = $eval($at($mid));
            if ($v < $goal) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        // Steps (PT slabs, the ESI limit) can make the nearest unit either side the better fit.
        $best = null;
        for ($n = max(0, $hi - 3); $n <= $hi + 3; $n++) {
            [$v, $amounts, $calc] = $eval($at($n));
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

/** Who the calculation is for, from the employment record (India: PF and ESI flags, professional tax state). */
function salary_person(int $userId): array
{
    return pack_call('person', hr_employment($userId));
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
