<?php
/**
 * Pay worked out by an outside payroll provider (any country but India), as is usual in much of Europe.
 * Seyal keeps attendance, salaries and adjustments and exports them as the provider's inputs; the provider works out
 * income tax and social contributions and sends back each person's results, which are imported into the payroll run.
 * Imported results replace Seyal's own estimate for that person: payslips, the register, totals and statements then show
 * the provider's figures. They are kept when the run is worked out again, unless that person's inputs changed since.
 */
declare(strict_types=1);

/** Is pay worked out by an outside provider? (Settings → HR & Payroll; never in India, whose rules are built in.) */
function payroll_by_provider(): bool
{
    return company_country() !== 'IN' && setting('payroll_provider', '0') === '1';
}

/** What the provider's results are worked out from: paid days, Seyal's pay lines and the adjustments. */
function provider_signature(array $data): string
{
    $lines = array_map(fn($l) => [(string)($l['code'] ?? ''), (string)$l['kind'], round((float)$l['amount'], 2)],
        array_values(array_filter($data['lines'] ?? [], fn($l) => empty($l['provider']))));
    return hash('sha256', json_encode([round((float)($data['paid_days'] ?? 0), 2), round((float)($data['unpaid_days'] ?? 0), 2), $lines]));
}

/**
 * Lay the provider's results over a person's pay ($data from payroll_build). $prov: net (required), and when the provider
 * sent them gross, tax, contributions (employee) and employer (contributions); the rest of the gap between
 * gross and net becomes "Other deductions (provider)", so the lines always add up to the provider's net pay.
 */
function provider_apply(array $data, array $prov): array
{
    $c = $data['calc'];
    $own = 0.0;
    foreach ($data['lines'] as $l) {
        if ($l['kind'] === 'deduction') {
            $own += (float)$l['amount'];
        }
    }
    $gross = isset($prov['gross']) ? (float)$prov['gross'] : (float)$c['gross'];
    if (abs($gross - (float)$c['gross']) >= 0.01) {
        $data['lines'][] = ['id' => 0, 'code' => 'PROVGROSS', 'name' => t('Difference in gross pay (provider)'), 'kind' => 'earning',
            'amount' => money_round($gross - (float)$c['gross']), 'taxable' => 0, 'in_pf_wage' => 0, 'in_esi_wage' => 0, 'adjustment' => true, 'provider' => true];
    }
    $net = (float)$prov['net'];
    $tax = (float)($prov['tax'] ?? 0);
    $ee = (float)($prov['contributions'] ?? 0);
    $er = (float)($prov['employer'] ?? 0);
    $rest = money_round($gross - $net - $tax - $ee - $own);   // what the provider took off that is neither tax, contributions nor Seyal's own deductions
    $employee = [];
    if ($ee != 0.0) {
        $employee['SOC'] = [t('Social contributions'), money_round($ee), ''];
    }
    if (abs($rest) >= 0.01) {
        $employee['PROVOTHER'] = [t('Other deductions (provider)'), $rest, ''];
    }
    $c['custom'] = ['employee' => $employee, 'employer' => $er != 0.0 ? ['SOC_ER' => [t('Employer contributions'), money_round($er), '']] : []];
    $c['gross'] = $gross;
    $c['tds'] = money_round($tax);
    $c['tax_name'] = isset($prov['tax']) ? t('Income tax') : '';
    $c['tax_method'] = 'provider';
    $c['contrib_employee'] = money_round($ee + $rest);
    $c['contrib_employer'] = money_round($er);
    $c['other_deductions'] = $own;
    $c['total_deductions'] = money_round($gross - $net);
    $c['net'] = money_round($net);
    $c['employer_cost'] = money_round($gross + $er + (float)$c['benefits']);
    $c['tax_relief'] = 0.0;
    $data['calc'] = $c;
    $data['tds_auto'] = $c['tds'];
    $data['tds_override'] = null;
    return $data;
}

/* ---------- Files ---------- */

/** The results columns Seyal reads: key => accepted headings (in English and the user's language, case and spaces ignored). */
function provider_columns(): array
{
    return [
        'code' => [t('Employee ID'), 'Employee ID', 'Employee code', 'ID'],
        'net' => [t('Net pay'), 'Net pay', 'Net'],
        'gross' => [t('Gross pay'), 'Gross pay', 'Gross'],
        'tax' => [t('Income tax'), 'Income tax', 'Tax'],
        'contributions' => [t('Employee contributions'), 'Employee contributions', 'Social contributions'],
        'employer' => [t('Employer contributions'), 'Employer contributions'],
    ];
}

/** A number as an accountant's file writes it: 1,234.56 · 1.234,56 · 1 234,56 · -12 · (12.00). Null when it is not one. */
function provider_number(string $v): ?float
{
    $v = trim(str_replace(["\u{00A0}", "\u{202F}", ' ', "'"], '', $v));
    $neg = false;
    if (preg_match('/^\((.*)\)$/', $v, $m)) {
        $v = $m[1];
        $neg = true;
    }
    $v = preg_replace('/[^\d.,\-]/', '', $v);   // currency signs and codes
    if ($v === '' || $v === '-') {
        return null;
    }
    $dot = strrpos($v, '.');
    $comma = strrpos($v, ',');
    if ($dot !== false && $comma !== false) {
        $dec = max($dot, $comma) === $dot ? '.' : ',';
        $v = str_replace($dec === '.' ? ',' : '.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif ($comma !== false) {
        // 1,234 or 1,234,567: thousands; 1234,5 or 12,34: decimal comma.
        $v = preg_match('/^-?\d{1,3}(,\d{3})+$/', $v) ? str_replace(',', '', $v) : str_replace(',', '.', $v);
    } elseif ($dot !== false && substr_count($v, '.') > 1) {
        $v = str_replace('.', '', $v);   // 1.234.567
    }
    if (!is_numeric($v)) {
        return null;
    }
    return ($neg ? -1 : 1) * (float)$v;
}

/**
 * Read a results file (rows from import_rows()) against a run's items.
 * Returns ['results' => [item id => values], 'unknown' => [employee IDs not in the run], 'errors' => [messages]].
 */
function provider_read(array $rows, array $items): array
{
    $norm = fn($s) => mb_strtolower(preg_replace('/[\s_.:-]+/u', '', (string)$s));
    $out = ['results' => [], 'unknown' => [], 'errors' => []];
    // The heading row is the first one that has an Employee ID and a Net pay column.
    $map = null;
    foreach (array_slice($rows, 0, 10, true) as $r => $cells) {
        $found = [];
        foreach ($cells as $i => $cell) {
            foreach (provider_columns() as $key => $names) {
                if (!isset($found[$key]) && in_array($norm($cell), array_map($norm, $names), true)) {
                    $found[$key] = $i;
                }
            }
        }
        if (isset($found['code'], $found['net'])) {
            $map = $found;
            $rows = array_slice($rows, $r + 1);
            break;
        }
    }
    if ($map === null) {
        $out['errors'][] = t('The file needs a heading row with at least "Employee ID" and "Net pay" columns.');
        return $out;
    }
    $byCode = [];
    foreach ($items as $i) {
        if ((string)$i['employee_code'] !== '') {
            $byCode[mb_strtoupper(trim((string)$i['employee_code']))] = $i;
        }
    }
    foreach ($rows as $n => $cells) {
        $code = mb_strtoupper(trim((string)($cells[$map['code']] ?? '')));
        if ($code === '') {
            continue;   // blank or total rows
        }
        $item = $byCode[$code] ?? null;
        if (!$item) {
            $out['unknown'][] = $code;
            continue;
        }
        $vals = [];
        foreach ($map as $key => $col) {
            if ($key === 'code') {
                continue;
            }
            $raw = trim((string)($cells[$col] ?? ''));
            if ($raw === '') {
                continue;
            }
            $num = provider_number($raw);
            if ($num === null) {
                $out['errors'][] = t(':name: ":value" is not an amount.', ['name' => $item['name'], 'value' => mb_substr($raw, 0, 30)]);
                continue 2;
            }
            $vals[$key] = money_round($num);
        }
        if (!isset($vals['net'])) {
            $out['errors'][] = t(':name: no net pay.', ['name' => $item['name']]);
            continue;
        }
        if (isset($out['results'][(int)$item['id']])) {
            $out['errors'][] = t(':name is in the file twice.', ['name' => $item['name']]);
            continue;
        }
        $out['results'][(int)$item['id']] = $vals;
    }
    return $out;
}

/** The inputs sheet for the provider: one row per person. [headings, rows] */
function provider_inputs(array $run, array $items): array
{
    $from = $run['month'] . '-01';
    $to = date('Y-m-t', strtotime($from));
    $comps = [];
    foreach ($items as $i) {
        foreach ($i['d']['lines'] as $l) {
            if (empty($l['adjustment']) && !empty($l['id'])) {
                $comps[(int)$l['id']] = $l['name'];
            }
        }
    }
    $heads = array_merge([t('Employee ID'), t('Name'), t('National ID'), t('Tax number'), t('IBAN'), t('Date of joining'), t('Last working day'),
        t('Changes this month'), t('Days in month'), t('Paid days'), t('Unpaid days'), t('Monthly salary')],
        array_values($comps), [t('Gross pay'), t('Additions'), t('Of which taxable'), t('Deductions'), t('Adjustment details')]);
    $rows = [];
    foreach ($items as $i) {
        $d = $i['d'];
        $v = hr_values((int)$i['user_id']);
        $byId = [];
        $add = $taxable = $ded = $monthly = 0.0;
        $notes = [];
        foreach ($d['lines'] as $l) {
            if (!empty($l['provider'])) {
                continue;
            }
            if (!empty($l['adjustment'])) {
                $l['kind'] === 'deduction' ? $ded += (float)$l['amount'] : $add += (float)$l['amount'];
                $taxable += $l['kind'] === 'earning' && !empty($l['taxable']) ? (float)$l['amount'] : 0;
            } else {
                $byId[(int)$l['id']] = (float)$l['amount'];
                $monthly += $l['kind'] === 'earning' ? (float)($l['full'] ?? 0) : 0;
            }
        }
        foreach ($d['adjustments'] ?? [] as $a) {
            $notes[] = ($a['kind'] === 'deduction' ? '−' : '+') . $a['label'] . ' ' . fmt_money((float)$a['amount'], false)
                . (!empty($a['note']) ? ' (' . $a['note'] . ')' : '');
        }
        foreach ($d['lines'] as $l) {
            if (!empty($l['expense']) || !empty($l['loan'])) {   // expense claims paid back (not taxed), loans repaid
                $notes[] = ($l['kind'] === 'deduction' ? '−' : '+') . $l['name'] . ' ' . fmt_money((float)$l['amount'], false);
            }
        }
        $changes = [];
        if (!empty($d['joining_date']) && $d['joining_date'] >= $from && $d['joining_date'] <= $to) {
            $changes[] = t('Joined');
        }
        if (!empty($d['exit_date']) && $d['exit_date'] <= $to) {
            $changes[] = t('Leaving');
        }
        $rev = val('SELECT effective_from FROM salary_structures WHERE user_id = ? AND effective_from BETWEEN ? AND ? ORDER BY effective_from DESC LIMIT 1', [$i['user_id'], $from, $to]);
        if ($rev && !in_array(t('Joined'), $changes, true)) {
            $changes[] = t('New salary from :date', ['date' => fmt_date((string)$rev)]);
        }
        $row = [(string)$i['employee_code'], $i['name'], trim($v['national_id'] ?? ''), trim($v['tax_id'] ?? ''),
            strtoupper(preg_replace('/\s+/', '', (string)($v['bank_iban'] ?? ''))), $d['joining_date'] ? fmt_date($d['joining_date']) : '',
            $d['exit_date'] ? fmt_date($d['exit_date']) : '', implode(', ', $changes), (int)$d['days_in_month'], (float)$d['paid_days'], (float)$d['unpaid_days'], $monthly];
        foreach (array_keys($comps) as $cid) {
            $row[] = $byId[$cid] ?? 0;
        }
        $seyalGross = 0.0;
        foreach ($d['lines'] as $l) {
            $seyalGross += $l['kind'] === 'earning' && empty($l['provider']) ? (float)$l['amount'] : 0;
        }
        array_push($row, $seyalGross, $add, $taxable, $ded, implode('; ', $notes));
        $rows[] = $row;
    }
    return [$heads, $rows];
}
