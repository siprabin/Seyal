<?php
/**
 * Payroll: a monthly run works out each person's pay from their salary revisions and the attendance sheet
 * (paid days, unpaid days, joining and leaving in the month), adds adjustments (bonus, arrears, recoveries),
 * and works out the statutory deductions and income tax through the country pack (India: PF, ESI, professional tax,
 * TDS projected over the financial year).
 * A run goes draft → approved → locked. Everything about pay is stored encrypted (hr_encrypt).
 */
declare(strict_types=1);

/* ---------- The calculation (no database: easy to test) ---------- */

/**
 * One person's pay for a month.
 * $in = [
 *   'month' => 'YYYY-MM',
 *   'components' => [id => component row (code, name, kind, taxable, in_pf_wage, in_esi_wage, prorate)],
 *   'days' => [date => ['employed' => bool, 'pay' => 0..1 paid share of the day, 'amounts' => [id => monthly amount] | null]],
 *   'who' => salary_person() + ['regime', 'other_income', 'deductions'],
 *   'rules' => salary_rules() for the month,
 *   'ytd' => ['taxable' => taxable pay already paid this financial year, 'tds' => income tax already deducted],
 *   'future_taxable' => taxable pay a month from now on (full month), 'months_left' => months after this one in the year,
 *   'adjustments' => [['kind' => 'earning'|'deduction', 'label', 'amount', 'taxable' => bool, 'expense' => claim id, 'loan' => loan id]],
 *   'tds_override' => float|null,
 * ]
 * Returns lines (the month's amounts), paid/unpaid/employed days, the salary_compute() figures with income tax
 * replaced by the projected TDS, and net pay.
 */
function payroll_compute(array $in): array
{
    $dim = count($in['days']);
    $sum = [];
    $paid = $unpaid = $employed = 0.0;
    $rateAmounts = null;
    foreach ($in['days'] as $d) {
        if (empty($d['employed'])) {
            continue;
        }
        $employed++;
        $pay = max(0.0, min(1.0, (float)$d['pay']));
        $paid += $pay;
        $unpaid += 1 - $pay;
        foreach ((array)($d['amounts'] ?? []) as $id => $amt) {
            $c = $in['components'][$id] ?? null;
            if (!$c) {
                continue;
            }
            $share = !empty($c['prorate']) && $c['kind'] === 'earning' ? $pay : 1.0;
            $sum[$id] = ($sum[$id] ?? 0.0) + (float)$amt / $dim * $share;
        }
        $rateAmounts = $d['amounts'] ?? $rateAmounts;   // the salary in force on the last day employed
    }
    $lines = [];
    foreach ($in['components'] as $id => $c) {
        if (!isset($sum[$id]) || money_round($sum[$id]) == 0) {
            continue;
        }
        $lines[] = ['id' => (int)$id, 'code' => $c['code'], 'name' => $c['name'], 'kind' => $c['kind'], 'amount' => money_round($sum[$id]),
            'taxable' => (int)$c['taxable'], 'in_pf_wage' => (int)$c['in_pf_wage'], 'in_esi_wage' => (int)$c['in_esi_wage'],
            'full' => money_round((float)($rateAmounts[$id] ?? 0))];
    }
    $adjLines = [];
    foreach ($in['adjustments'] ?? [] as $a) {
        $amt = money_round((float)$a['amount']);
        if ($amt == 0) {
            continue;
        }
        $adjLines[] = ['id' => 0, 'code' => 'ADJ', 'name' => (string)$a['label'], 'kind' => $a['kind'] === 'deduction' ? 'deduction' : 'earning',
            'amount' => $amt, 'taxable' => $a['kind'] === 'earning' && !empty($a['taxable']) ? 1 : 0, 'in_pf_wage' => 0, 'in_esi_wage' => 0, 'adjustment' => true]
            + (!empty($a['expense']) ? ['expense' => (int)$a['expense']] : []) + (!empty($a['loan']) ? ['loan' => (int)$a['loan']] : []);
    }
    $all = array_merge($lines, $adjLines);

    $who = pack_call('payroll_who', $in['who'], (array)$rateAmounts, $in['components'], $in['month']);
    $calc = salary_compute($all, $who, $in['rules']);

    // Income tax for the month, as the country pack works it out (India: TDS projected over the financial year).
    $taxableMonth = 0.0;
    foreach ($all as $l) {
        if ($l['kind'] === 'earning' && !empty($l['taxable'])) {
            $taxableMonth += (float)$l['amount'];
        }
    }
    [$calc, $tax] = pack_call('payroll_tax', $in, $calc, $taxableMonth);
    return [
        'lines' => $all, 'days_in_month' => $dim, 'employed_days' => $employed,
        'paid_days' => round($paid, 2), 'unpaid_days' => round($unpaid, 2),
        'taxable_month' => $taxableMonth, 'calc' => $calc, 'tds_auto' => $tax['tds_auto'], 'tds_override' => $tax['tds_override'],
    ];
}

/* ---------- Months and the financial year ---------- */

/** First month of the financial year: the setting, or the country's (India April, otherwise January). */
function payroll_fy_start_month(): int
{
    return max(1, min(12, (int)setting('fy_start_month', (string)pack_call('fy_start'))));
}

/** First month ('YYYY-MM') of the financial year a month falls in. */
function payroll_fy_first(string $month): string
{
    $start = payroll_fy_start_month();
    $y = (int)substr($month, 0, 4);
    $m = (int)substr($month, 5, 2);
    return sprintf('%04d-%02d', $m >= $start ? $y : $y - 1, $start);
}

/** Months after $month until the financial year ends (0 in its last month). */
function payroll_months_left(string $month): int
{
    $first = payroll_fy_first($month);
    $diff = ((int)substr($month, 0, 4) - (int)substr($first, 0, 4)) * 12 + (int)substr($month, 5, 2) - (int)substr($first, 5, 2);
    return 11 - $diff;
}

function payroll_month_label(string $month): string
{
    return month_names()[(int)substr($month, 5, 2)] . ' ' . substr($month, 0, 4);
}

/* ---------- Runs and items ---------- */

function payroll_statuses(): array
{
    return ['draft' => t('Draft'), 'approved' => t('Approved'), 'locked' => t('Locked')];
}

function payroll_status_badge(string $status): string
{
    $cls = ['draft' => 'bg-warning-subtle text-warning-emphasis', 'approved' => 'bg-info-subtle text-info-emphasis', 'locked' => 'bg-success-subtle text-success-emphasis'][$status] ?? 'bg-light';
    return '<span class="badge ' . $cls . '">' . e(payroll_statuses()[$status] ?? $status) . '</span>';
}

function payroll_runs(): array
{
    return rows('SELECT r.*, (SELECT COUNT(*) FROM payroll_items i WHERE i.run_id = r.id) AS people,
                        (SELECT COUNT(*) FROM payroll_items i WHERE i.run_id = r.id AND i.warnings > 0) AS flagged
                 FROM payroll_runs r ORDER BY r.month DESC');
}

function payroll_run(int $id): ?array
{
    return row('SELECT r.*, c.name AS created_by_name, k.name AS calculated_by_name, a.name AS approved_by_name, l.name AS locked_by_name
                FROM payroll_runs r LEFT JOIN users c ON c.id = r.created_by LEFT JOIN users k ON k.id = r.calculated_by
                LEFT JOIN users a ON a.id = r.approved_by LEFT JOIN users l ON l.id = r.locked_by WHERE r.id = ?', [$id]);
}

function payroll_item_decode(array $row): array
{
    $d = json_decode(hr_decrypt((string)$row['data']), true);
    $row['d'] = is_array($d) ? $d : [];
    unset($row['data']);
    return $row;
}

/** Items of a run with the person's name, code and department, by name. */
function payroll_items(int $runId): array
{
    return array_map('payroll_item_decode', rows(
        'SELECT i.*, u.name, u.email, u.designation, d.name AS department, e.employee_code, e.pt_state
         FROM payroll_items i JOIN users u ON u.id = i.user_id LEFT JOIN departments d ON d.id = u.department_id
         LEFT JOIN hr_employment e ON e.user_id = i.user_id WHERE i.run_id = ? ORDER BY u.name', [$runId]));
}

function payroll_item(int $id): ?array
{
    $r = row('SELECT i.*, u.name, u.email, u.designation, d.name AS department, e.employee_code, e.pt_state
              FROM payroll_items i JOIN users u ON u.id = i.user_id LEFT JOIN departments d ON d.id = u.department_id
              LEFT JOIN hr_employment e ON e.user_id = i.user_id WHERE i.id = ?', [$id]);
    return $r ? payroll_item_decode($r) : null;
}

/**
 * People paid in a month: on payroll, employed at some point in the month, not clients or the Super Admin.
 * Unlike the attendance sheet this ignores the attendance scope: everyone on payroll is paid.
 */
function payroll_month_people(string $month): array
{
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    return rows("SELECT u.id, u.name, u.email, u.is_active, e.employee_code, e.joining_date, e.exit_date
                 FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN hr_employment e ON e.user_id = u.id
                 WHERE r.slug NOT IN ('client', 'super_admin')
                   AND (e.on_payroll IS NULL OR e.on_payroll = 1)
                   AND (e.joining_date IS NULL OR e.joining_date <= ?)
                   AND (e.exit_date IS NULL OR e.exit_date >= ?)
                   AND (u.is_active = 1 OR e.exit_date IS NOT NULL)
                 ORDER BY u.name", [$to, $from]);
}

/** Taxable pay, TDS and PT already paid this financial year, from locked runs before $month. */
function payroll_ytd(int $userId, string $month): array
{
    $out = ['taxable' => 0.0, 'tds' => 0.0, 'pt' => 0.0, 'relief' => 0.0, 'months' => 0];
    $items = rows("SELECT i.data FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                   WHERE i.user_id = ? AND r.status = 'locked' AND r.month >= ? AND r.month < ?",
        [$userId, payroll_fy_first($month), $month]);
    foreach ($items as $i) {
        $d = json_decode(hr_decrypt((string)$i['data']), true) ?: [];
        $out['taxable'] += (float)($d['taxable_month'] ?? 0);
        $out['tds'] += (float)($d['calc']['tds'] ?? 0);
        $out['pt'] += (float)($d['calc']['pt'] ?? 0);
        $out['relief'] += (float)($d['calc']['tax_relief'] ?? 0);
        $out['months']++;
    }
    return $out;
}

/** Work out one person's item for a month: [data, warnings] or [null, reason] when they have no salary. */
function payroll_build(string $month, array $person, array $attendance, bool $tracked, array $keep = []): array
{
    $uid = (int)$person['id'];
    $from = $month . '-01';
    $to = date('Y-m-t', strtotime($from));
    $revs = array_reverse(salary_revisions($uid));   // oldest first
    if (!$revs || $revs[0]['effective_from'] > $to) {
        return [null, t('No salary from this month')];
    }
    $comps = salary_components_by_id();
    $days = [];
    $future = false;
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        $rev = null;
        foreach ($revs as $r) {
            if ($r['effective_from'] <= $d) {
                $rev = $r;
            }
        }
        $employed = !(($person['joining_date'] ?? null) && $d < $person['joining_date']) && !(($person['exit_date'] ?? null) && $d > $person['exit_date']);
        $cell = $attendance[$d] ?? null;
        if (!$tracked || $cell === null) {
            $pay = 1.0;
        } elseif ($cell['kind'] === '-') {
            $employed = false;
            $pay = 0.0;
        } elseif ($cell['kind'] === '') {
            $pay = 1.0;          // not over yet (today or later): counted as paid
            $future = $future || $employed;
        } else {
            $pay = (float)$cell['pay'];
        }
        $days[$d] = ['employed' => $employed && $rev !== null, 'pay' => $pay, 'amounts' => $rev['amounts'] ?? null];
    }
    $last = salary_current($uid, $to) ?? end($revs);
    $emp = salary_person($uid);
    $who = $emp + ['regime' => $last['tax_regime'], 'other_income' => $last['other_income'], 'deductions' => $last['deductions']];
    $futureTaxable = 0.0;
    foreach ($last['amounts'] as $id => $amt) {
        $c = $comps[$id] ?? null;
        if ($c && $c['kind'] === 'earning' && $c['taxable']) {
            $futureTaxable += (float)$amt;
        }
    }
    $left = payroll_months_left($month);
    if (!empty($person['exit_date']) && $person['exit_date'] <= $to) {
        $left = 0;   // leaving this month: no more salary this year
    }
    $ytd = payroll_ytd($uid, $month);
    // Approved expense claims this payroll pays back: not taxed, never part of contributions.
    $claims = !empty($keep['run_id']) ? expense_claims_for_run((int)$keep['run_id'], $uid) : [];
    $claimLines = array_map(fn($x) => ['kind' => 'earning', 'label' => t('Expense claim: :category', ['category' => $x['category']]),
        'amount' => (float)$x['amount'], 'taxable' => false, 'expense' => (int)$x['id']], $claims);
    // Loans and salary advances taken back from this salary (everything still owed when leaving this month).
    $leaving = !empty($person['exit_date']) && $person['exit_date'] <= $to;
    $loans = !empty($keep['run_id']) ? loan_due_for_run(['id' => (int)$keep['run_id'], 'month' => $month], $uid, $leaving) : [];
    $loanLines = array_map(fn($x) => ['kind' => 'deduction', 'label' => loan_line_label($x[0], $x[2]), 'amount' => $x[1], 'loan' => (int)$x[0]['id']], $loans);
    $res = payroll_compute([
        'month' => $month, 'components' => $comps, 'days' => $days, 'who' => $who, 'rules' => salary_rules($to),
        'ytd' => $ytd, 'future_taxable' => $futureTaxable, 'months_left' => $left,
        'adjustments' => array_merge($keep['adjustments'] ?? [], $claimLines, $loanLines), 'tds_override' => $keep['tds_override'] ?? null,
    ]);
    $res['expenses'] = array_column($claims, 'id');
    $res['loans'] = array_map(fn($x) => ['id' => (int)$x[0]['id'], 'amount' => $x[1], 'left' => $x[2]], $loans);
    $res['adjustments'] = $keep['adjustments'] ?? [];
    // Results imported from an outside payroll provider replace the estimate, as long as the inputs they were
    // worked out from (paid days, pay lines, adjustments) have not changed since.
    $providerDropped = false;
    if (!empty($keep['provider'])) {
        $prov = $keep['provider'];
        $sig = provider_signature($res);
        if (($prov['signature'] ?? $sig) === $sig) {
            $res['provider'] = ['signature' => $sig] + $prov;
            $res = provider_apply($res, $prov);
        } else {
            $providerDropped = true;
        }
    }
    $res['ytd'] = $ytd;
    $res['months_left'] = $left;
    $res['who'] = $emp + ['regime' => $who['regime'], 'other_income' => (float)$who['other_income'], 'deductions' => (float)$who['deductions']];
    $res['joining_date'] = $person['joining_date'] ?? null;
    $res['exit_date'] = $person['exit_date'] ?? null;
    $res['tracked'] = $tracked;

    // Things to check before paying.
    $c = $res['calc'];
    $warn = pack_call('warnings', $c, hr_values($uid), $emp, salary_rules($to));
    if ($c['net'] < 0) {
        $warn[] = $loans ? t('Net pay is below zero: lower or pause the loan repayment (on the loan\'s page) and work it out again.') : t('Net pay is below zero.');
    }
    if ($leaving && $loans) {
        $warn[] = t('Leaving this month: everything still owed on loans and advances (:amount) is taken back from this pay.',
            ['amount' => fmt_money(array_sum(array_column($loans, 1)))]);
    }
    if (!$tracked) {
        $warn[] = t('Attendance is not tracked for them: paid for every day employed.');
    }
    if ($future) {
        $warn[] = t('The month is not over: days from today on are counted as paid.');
    }
    if ($res['exit_date'] && $res['exit_date'] <= $to) {
        $warn[] = gratuity_on()
            ? t('Leaving on :date: check the end-of-service gratuity, and add leave encashment, notice pay or recoveries as adjustments if due.', ['date' => fmt_date($res['exit_date'])])
            : t('Leaving on :date: add leave encashment, notice pay or recoveries as adjustments if due.', ['date' => fmt_date($res['exit_date'])]);
    }
    if ($providerDropped) {
        $warn[] = t('Pay changed after the provider\'s results were imported: send them the inputs again and import their new results.');
    } elseif (payroll_by_provider() && empty($res['provider'])) {
        $warn[] = t('No results from the payroll provider yet: the figures are Seyal\'s estimate.');
    }
    $res['warnings'] = $warn;
    return [$res, null];
}

/**
 * Work out (or work out again) a run: every person paid in the month, keeping adjustments and income-tax
 * overrides already entered. Returns [people added or updated, people skipped with the reason].
 */
function payroll_calculate(array $run): array
{
    $month = $run['month'];
    $people = payroll_month_people($month);
    $trackedIds = array_map('intval', array_column(attendance_month_people($month), 'id'));
    $sheet = attendance_month($month, array_values(array_filter($people, fn($p) => in_array((int)$p['id'], $trackedIds, true))));
    $existing = [];
    foreach (payroll_items((int)$run['id']) as $i) {
        $existing[(int)$i['user_id']] = $i;
    }
    $done = 0;
    $skipped = [];
    $seen = [];
    foreach ($people as $p) {
        $uid = (int)$p['id'];
        $old = $existing[$uid]['d'] ?? [];
        expense_reserve_for_run($run, [$uid]);
        [$data, $reason] = payroll_build($month, $p, $sheet[$uid]['days'] ?? [], in_array($uid, $trackedIds, true),
            ['adjustments' => $old['adjustments'] ?? [], 'tds_override' => $old['tds_override'] ?? null, 'provider' => $old['provider'] ?? null, 'run_id' => (int)$run['id']]);
        if (!$data) {
            // Not paid this month: their claims wait for a later payroll.
            q("UPDATE expense_claims SET payroll_run_id = NULL WHERE payroll_run_id = ? AND user_id = ? AND status = 'approved'", [$run['id'], $uid]);
            $skipped[] = ['name' => $p['name'], 'reason' => $reason];
            continue;
        }
        $seen[] = $uid;
        $cols = ['data' => hr_encrypt(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
            'warnings' => min(255, count($data['warnings'])), 'updated_by' => uid(), 'updated_at' => now()];
        if (isset($existing[$uid])) {
            update('payroll_items', $cols, ['id' => $existing[$uid]['id']]);
        } else {
            insert('payroll_items', $cols + ['run_id' => $run['id'], 'user_id' => $uid]);
        }
        $done++;
    }
    // People no longer paid this month (salary removed, dates changed) leave the run.
    foreach ($existing as $uid => $i) {
        if (!in_array($uid, $seen, true)) {
            q("UPDATE expense_claims SET payroll_run_id = NULL WHERE payroll_run_id = ? AND user_id = ? AND status = 'approved'", [$run['id'], $uid]);
            q('DELETE FROM payroll_items WHERE id = ?', [$i['id']]);
        }
    }
    update('payroll_runs', ['calculated_by' => uid(), 'calculated_at' => now()], ['id' => $run['id']]);
    return [$done, $skipped];
}

/** Work out one item again (after an adjustment), from fresh salary and attendance. */
function payroll_recalculate_item(array $run, array $item, array $keep): ?array
{
    $keep += ['provider' => $item['d']['provider'] ?? null];   // kept while this person's inputs stay the same
    $keep += ['run_id' => (int)$run['id']];   // the run's expense claims
    $p = row('SELECT u.id, u.name, e.joining_date, e.exit_date FROM users u LEFT JOIN hr_employment e ON e.user_id = u.id WHERE u.id = ?', [$item['user_id']]);
    $tracked = in_array((int)$item['user_id'], array_map('intval', array_column(attendance_month_people($run['month'], [(int)$item['user_id']]), 'id')), true);
    $sheet = $tracked ? attendance_month($run['month'], [$p]) : [];
    [$data] = payroll_build($run['month'], $p, $sheet[(int)$p['id']]['days'] ?? [], $tracked, $keep);
    if (!$data) {
        return null;
    }
    update('payroll_items', ['data' => hr_encrypt(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        'warnings' => min(255, count($data['warnings'])), 'updated_by' => uid(), 'updated_at' => now()], ['id' => $item['id']]);
    return $data;
}

/**
 * Totals of a run's items, and of its statutory lines: 'employee' and 'employer' [code => [label, amount]]
 * (India: PF, ESI, professional tax, income tax; employer PF, PF admin and EDLI, ESI, gratuity).
 */
function payroll_totals(array $items): array
{
    $keys = ['gross', 'other_deductions', 'total_deductions', 'net', 'employer_cost', 'benefits', 'tds'];
    $t = array_fill_keys($keys, 0.0) + ['people' => count($items), 'paid_days' => 0.0, 'unpaid_days' => 0.0, 'employee' => [], 'employer' => []];
    foreach (pack_call('pay_lines', []) as $side => $lines) {
        foreach ($lines as $code => $l) {
            $t[$side][$code] = [$l[0], 0.0];
        }
    }
    foreach ($items as $i) {
        foreach ($keys as $k) {
            $t[$k] += (float)($i['d']['calc'][$k] ?? 0);
        }
        foreach (pack_call('pay_lines', $i['d']['calc'] ?? []) as $side => $lines) {
            foreach ($lines as $code => $l) {
                $t[$side][$code] ??= [$l[0], 0.0];
                $t[$side][$code][1] += (float)$l[1];
            }
        }
        $t['paid_days'] += (float)($i['d']['paid_days'] ?? 0);
        $t['unpaid_days'] += (float)($i['d']['unpaid_days'] ?? 0);
    }
    return $t;
}

/**
 * Statutory columns for a run's exports: 'employee' and 'employer' [code => label], today's lines first, then any other
 * line the items were worked out with (rules change over time; each item keeps its own lines).
 */
function payroll_line_columns(array $items): array
{
    $cols = ['employee' => [], 'employer' => []];
    foreach (pack_call('pay_lines', []) as $side => $lines) {
        foreach ($lines as $code => $l) {
            $cols[$side][$code] = $l[0];
        }
    }
    foreach ($items as $i) {
        foreach (pack_call('pay_lines', $i['d']['calc'] ?? []) as $side => $lines) {
            foreach ($lines as $code => $l) {
                $cols[$side][$code] ??= $l[0];
            }
        }
    }
    return $cols;
}

/** Settings asks for a second person to approve. */
function payroll_two_person(): bool
{
    return setting('payroll_two_person', '0') === '1';
}

/** Kinds of adjustment offered (the label can be changed). */
function payroll_adjustment_presets(): array
{
    return [
        'earning' => [t('Bonus'), t('Arrears'), t('Incentive'), t('Reimbursement'), t('Leave encashment'), t('Notice pay')],
        'deduction' => [t('Loan recovery'), t('Advance recovery'), t('Notice pay recovery'), t('Other deduction')],
    ];
}
