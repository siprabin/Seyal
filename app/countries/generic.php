<?php
/**
 * Country pack: generic, for every country without its own pack. Salaries are paid from the components
 * (earnings, fixed deductions, employer benefits). HR adds the country's rules as dated versions
 * (Payroll → Statutory rules, stored in statutory_rules for the company country):
 *   - contributions and deductions: a % of a wage (gross, taxable pay or chosen components), optionally capped,
 *     or a table of amounts by wage band; the employee part comes off pay, the employer part is paid on top;
 *   - each contribution can apply to everyone, to nationals of the company's country only, or to everyone else;
 *   - income tax (optional): yearly slabs with a tax-free allowance, spread over the year or worked out each month.
 * Gulf extras (gratuity, the UAE WPS file, ready-made rules) are in app/countries/gulf.php.
 * Without a version nothing statutory is worked out. Functions named generic_* are called through pack_call() (app/country.php).
 */
declare(strict_types=1);

/** What this pack offers: rule versions always, income tax when today's rules have it. */
function generic_features(): array
{
    return array_merge(['statutory_rules', 'custom_rules'], !empty(generic_rules()['tax']['enabled']) ? ['tax'] : []);
}

/** The financial year starts in January unless Settings says otherwise. */
function generic_fy_start(): int
{
    return 1;
}

/** Rules with nothing in them: no contributions, no income tax. */
function generic_empty_rules(): array
{
    return ['items' => [], 'tax' => ['enabled' => false, 'name' => '', 'method' => 'year', 'allowance' => 0.0, 'slabs' => [[0.0, 0.0]]], 'ctc' => []];
}

/** The company's rules on a date (default today): the version in force then, laid over empty rules. */
function generic_rules(?string $date = null): array
{
    $r = generic_empty_rules();
    $v = statutory_version_on($date ?? today());
    if ($v) {
        $r['items'] = array_values(array_filter((array)($v['rules']['items'] ?? []), 'is_array'));
        if (isset($v['rules']['tax']) && is_array($v['rules']['tax'])) {
            $r['tax'] = array_replace($r['tax'], $v['rules']['tax']);
        }
    }
    return $r;
}

/** Ways a contribution's wage is worked out. */
function generic_bases(): array
{
    return ['gross' => t('Gross pay'), 'taxable' => t('Taxable pay'), 'components' => t('Chosen components')];
}

/** Who contributions apply to: whether the person is a national of the company's country (not set: no). */
function generic_person(array $emp): array
{
    return ['national' => (string)($emp['is_national'] ?? '') === '1'];
}

/** Who a contribution can apply to. */
function generic_applies(): array
{
    return ['all' => t('Everyone'), 'nationals' => t('Nationals only'), 'others' => t('Everyone but nationals')];
}

/** Does a contribution apply to this person? Without a person (column headings, estimates for nobody yet) every one does. */
function generic_item_applies(array $item, array $who): bool
{
    $applies = (string)($item['applies'] ?? 'all');
    if ($applies === 'all' || !array_key_exists('national', $who)) {
        return true;
    }
    return ($applies === 'nationals') === (bool)$who['national'];
}

/** The wage a contribution is worked out on, from pay lines (adjustments never count). */
function generic_item_wage(array $item, array $lines): float
{
    $codes = array_map('strval', (array)($item['components'] ?? []));
    $wage = 0.0;
    foreach ($lines as $l) {
        if ($l['kind'] !== 'earning' || !empty($l['adjustment'])) {
            continue;
        }
        $base = $item['base'] ?? 'gross';
        if ($base === 'gross' || ($base === 'taxable' && !empty($l['taxable'])) || ($base === 'components' && in_array((string)$l['code'], $codes, true))) {
            $wage += (float)$l['amount'];
        }
    }
    return $wage;
}

/** One contribution: [employee amount, employer amount, hint]. $rateWage decides whether it is due (full month's wage). */
function generic_item_amounts(array $item, float $wage, float $rateWage): array
{
    $min = (float)($item['min_wage'] ?? 0);
    $max = (float)($item['max_wage'] ?? 0);
    if ($wage <= 0 || ($min > 0 && $rateWage < $min) || ($max > 0 && $rateWage > $max)) {
        return [0.0, 0.0, ''];
    }
    if (($item['mode'] ?? 'percent') === 'table') {
        $ee = $er = 0.0;
        foreach ((array)($item['table'] ?? []) as $band) {
            if ($wage >= (float)$band[0]) {
                $ee = (float)$band[1];
                $er = (float)$band[2];
            }
        }
        return [money_round($ee), money_round($er), ''];
    }
    $ceiling = (float)($item['ceiling'] ?? 0);
    $base = $ceiling > 0 ? min($wage, $ceiling) : $wage;
    $ee = money_round($base * (float)($item['employee'] ?? 0) / 100);
    $er = money_round($base * (float)($item['employer'] ?? 0) / 100);
    $pct = fn(float $n) => rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    $hint = fn(float $rate) => $rate > 0 ? '(' . t(':n% of :wage', ['n' => $pct($rate), 'wage' => fmt_money($base)]) . ')' : '';
    return [$ee, $er, $hint((float)($item['employee'] ?? 0)), $hint((float)($item['employer'] ?? 0))];
}

/** Income tax for a year on taxable income, from slabs [[from, rate %], ...]. */
function generic_income_tax(float $taxable, array $tax): float
{
    if ($taxable <= 0) {
        return 0.0;
    }
    $slabs = (array)($tax['slabs'] ?? []);
    $out = 0.0;
    foreach ($slabs as $i => [$from, $rate]) {
        $to = $slabs[$i + 1][0] ?? PHP_FLOAT_MAX;
        if ($taxable > $from) {
            $out += (min($taxable, (float)$to) - (float)$from) * (float)$rate / 100;
        }
    }
    return money_round($out);
}

/** The label of the income tax line. */
function generic_tax_name(array $tax): string
{
    $name = trim((string)($tax['name'] ?? ''));
    return $name !== '' ? $name : t('Income tax');
}

/**
 * One month's pay: gross, fixed deductions and employer benefits, the company's contributions and income tax.
 * The contribution lines are kept in the result ('custom'), so payslips show them as they were even after the rules change.
 * $who['rate_lines'] (payroll): the full month's pay lines, which decide whether a contribution with a wage range is due.
 */
function generic_compute(array $lines, array $who, array $rules): array
{
    $gross = $otherDed = $benefits = $taxableMonth = 0.0;
    foreach ($lines as $l) {
        $amt = (float)$l['amount'];
        if ($l['kind'] === 'deduction') {
            $otherDed += $amt;
        } elseif ($l['kind'] === 'benefit') {
            $benefits += $amt;
        } else {
            $gross += $amt;
            $taxableMonth += !empty($l['taxable']) ? $amt : 0;
        }
    }
    $custom = ['employee' => [], 'employer' => []];
    $eeTotal = $erTotal = $relief = 0.0;
    foreach ((array)($rules['items'] ?? []) as $item) {
        if (!generic_item_applies($item, $who)) {
            continue;
        }
        $wage = generic_item_wage($item, $lines);
        $rateWage = isset($who['rate_lines']) ? generic_item_wage($item, $who['rate_lines']) : $wage;
        $a = generic_item_amounts($item, $wage, $rateWage);
        [$ee, $er] = $a;
        $code = (string)$item['code'];
        $name = (string)$item['name'];
        if (($item['mode'] ?? 'percent') === 'table' || (float)($item['employee'] ?? 0) > 0) {
            $custom['employee'][$code] = [$name, $ee, $a[2] ?? ''];
        }
        if (($item['mode'] ?? 'percent') === 'table' || (float)($item['employer'] ?? 0) > 0) {
            $custom['employer'][$code . '_ER'] = [t(':name (employer)', ['name' => $name]), $er, $a[3] ?? ''];
        }
        $eeTotal += $ee;
        $erTotal += $er;
        $relief += !empty($item['tax_relief']) ? $ee : 0;
    }
    $tax = $rules['tax'] ?? [];
    $on = !empty($tax['enabled']);
    $taxableYear = $on ? max(0.0, ($taxableMonth - $relief) * 12 - (float)($tax['allowance'] ?? 0)) : 0.0;
    $taxYear = $on ? generic_income_tax($taxableYear, $tax) : 0.0;
    $tds = money_round($taxYear / 12);
    $totalDed = $eeTotal + $tds + $otherDed;
    return [
        'gross' => $gross, 'benefits' => $benefits, 'other_deductions' => $otherDed, 'tds' => $tds,
        'total_deductions' => $totalDed, 'net' => $gross - $totalDed, 'employer_cost' => $gross + $erTotal + $benefits,
        'taxable_year' => $taxableYear, 'tax_year' => $taxYear, 'regime' => '',
        'custom' => $custom, 'contrib_employee' => $eeTotal, 'contrib_employer' => $erTotal, 'tax_relief' => $relief,
        'tax_name' => $on ? generic_tax_name($tax) : '', 'tax_method' => $on ? (string)($tax['method'] ?? 'year') : '',
    ];
}

/** Payroll: the full month's pay lines (rate of wages), so a short month does not change whether a contribution is due. */
function generic_payroll_who(array $who, array $rateAmounts, array $components, string $month): array
{
    $lines = [];
    foreach ($rateAmounts as $id => $amt) {
        $c = $components[$id] ?? null;
        if ($c) {
            $lines[] = ['code' => $c['code'], 'kind' => $c['kind'], 'amount' => (float)$amt, 'taxable' => (int)$c['taxable']];
        }
    }
    return $who + ['rate_lines' => $lines];
}

/**
 * Payroll: income tax for the month. "year": the tax on the projected year (taxable pay already paid, this month and the
 * current salary for the months left, less tax relief and the allowance), less tax already deducted, spread over the months
 * left. "month": this month's taxable pay as if it were every month. HR can set it by hand.
 */
function generic_payroll_tax(array $in, array $calc, float $taxableMonth): array
{
    $tax = $in['rules']['tax'] ?? [];
    if (empty($tax['enabled'])) {
        return [$calc, ['tds_auto' => 0.0, 'tds_override' => null]];
    }
    $auto = (float)$calc['tds'];
    if (($tax['method'] ?? 'year') === 'year') {
        $left = max(0, (int)$in['months_left']);
        $full = generic_compute($in['who']['rate_lines'] ?? [], $in['who'], $in['rules']);
        $futureRelief = (float)$full['tax_relief'];
        $year = (float)$in['ytd']['taxable'] - (float)($in['ytd']['relief'] ?? 0) + $taxableMonth - (float)$calc['tax_relief']
            + ((float)$in['future_taxable'] - $futureRelief) * $left - (float)($tax['allowance'] ?? 0);
        $year = max(0.0, $year);
        $taxYear = generic_income_tax($year, $tax);
        $auto = money_round(max(0.0, $taxYear - (float)$in['ytd']['tds']) / ($left + 1));
        $calc['taxable_year'] = $year;
        $calc['tax_year'] = $taxYear;
    }
    $override = $in['tds_override'] ?? null;
    $set = $override !== null && $override !== '';
    $calc['tds'] = $set ? max(0.0, money_round((float)$override)) : $auto;
    $calc['total_deductions'] = $calc['contrib_employee'] + $calc['tds'] + $calc['other_deductions'];
    $calc['net'] = $calc['gross'] - $calc['total_deductions'];
    return [$calc, ['tds_auto' => $auto, 'tds_override' => $set ? max(0.0, money_round((float)$override)) : null]];
}

/**
 * The contribution and tax lines of a calculation: 'employee' and 'employer', each [code => [label, amount, hint, always?]].
 * From a calculation, the lines it was worked out with; without one (column headings), today's rules.
 */
function generic_pay_lines(array $c, ?array $rules = null, array $who = [], bool $estimate = false): array
{
    if (!isset($c['custom'])) {
        if ($c) {
            return ['employee' => [], 'employer' => []];   // worked out before the company had rules
        }
        $c = generic_compute([], [], generic_rules());
    }
    $out = ['employee' => (array)$c['custom']['employee'], 'employer' => (array)$c['custom']['employer']];
    if (($c['tax_name'] ?? '') !== '') {
        $out['employee']['TDS'] = [$estimate ? t(':name (estimate)', ['name' => $c['tax_name']]) : $c['tax_name'], (float)$c['tds'], '', $estimate];
    }
    return $out;
}

function generic_warnings(array $calc, array $hr, array $who, array $rules): array
{
    $out = [];
    if ($calc['net'] > 0 && trim($hr['bank_account'] ?? '') === '' && trim($hr['bank_iban'] ?? '') === '') {
        $out[] = t('No bank account or IBAN in their employee record.');
    }
    if ($calc['net'] > 0 && company_country() === 'AE' && (trim($hr['labour_id'] ?? '') === '' || trim($hr['bank_routing'] ?? '') === '')) {
        $out[] = t('No MOHRE person ID or bank routing code in their employee record: they cannot be in the WPS file.');
    }
    return $out;
}

function generic_payslip_ids(array $hr, array $calc): array
{
    $ids = [
        [t('Tax number'), trim($hr['tax_id'] ?? '')],
        [t('National ID'), trim($hr['national_id'] ?? '')],
    ];
    if (company_country() === 'AE') {
        $ids[] = [t('MOHRE person ID'), trim($hr['labour_id'] ?? '')];
    }
    return $ids;
}

/** The account shown (masked) on a payslip: the IBAN, or else the account number. */
function generic_payslip_account(array $hr): string
{
    $iban = (string)($hr['bank_iban'] ?? '');
    return mask_account($iban !== '' ? $iban : (string)($hr['bank_account'] ?? ''));
}

function generic_bank_columns(array $hr): array
{
    $cols = [
        [t('IBAN'), strtoupper(preg_replace('/\s+/', '', (string)($hr['bank_iban'] ?? '')))],
        [t('Account number'), trim($hr['bank_account'] ?? '')],
        [t('SWIFT / BIC'), strtoupper(trim($hr['bank_swift'] ?? ''))],
    ];
    if (company_country() === 'AE') {
        $cols[] = [t('Bank routing code'), trim($hr['bank_routing'] ?? '')];
    }
    return $cols;
}

/** Contributions sheet on a payroll run, once the company has contributions; the WPS file in the UAE; the gratuity provision in the Gulf. */
function generic_exports(): array
{
    $out = generic_rules()['items'] ? ['contributions' => t('Contributions and tax (Excel)')] : [];
    if (company_country() === 'AE') {
        $out['wps'] = t('WPS salary file (SIF)');
    }
    if (gratuity_on()) {
        $out['gratuity'] = t('End-of-service gratuity provision (Excel)');
    }
    if (payroll_by_provider()) {
        $out['inputs'] = t('Inputs for the payroll provider (Excel)');
        $out['results_template'] = t('Results template for the provider (Excel)');
    }
    return $out;
}

/**
 * The year's income tax from locked pay ([month => item data]) for the salary statement, when tax was deducted:
 * gross, the part not taxable, tax relief on contributions, the allowance, taxable income, tax on it and tax deducted.
 */
function generic_year_tax(array $items, array $rules): ?array
{
    $gross = $taxable = $relief = $tds = 0.0;
    $name = '';
    foreach ($items as $d) {
        $gross += (float)($d['calc']['gross'] ?? 0);
        $taxable += (float)($d['taxable_month'] ?? 0);
        $relief += (float)($d['calc']['tax_relief'] ?? 0);
        $tds += (float)($d['calc']['tds'] ?? 0);
        $name = (string)($d['calc']['tax_name'] ?? '') ?: $name;
    }
    $tax = $rules['tax'] ?? [];
    if ($name === '' || empty($tax['enabled'])) {
        return null;
    }
    $allowance = (float)($tax['allowance'] ?? 0);
    $income = max(0.0, $taxable - $relief - $allowance);
    return ['months' => count($items), 'regime' => '', 'name' => $name, 'gross' => $gross, 'exempt' => $gross - $taxable,
        'taxable_salary' => $taxable, 'std' => $allowance, 'pt' => 0.0, 'other_income' => 0.0, 'deductions' => $relief,
        'taxable_income' => $income, 'tax' => generic_income_tax($income, $tax), 'tds' => $tds];
}

/* ---------- The rules form (Payroll → Statutory rules) ---------- */

/** The form's rows for a set of rules: every value as text, as the form posts it. */
function generic_rules_form(array $rules): array
{
    $n = fn($v) => rtrim(rtrim(number_format((float)$v, 3, '.', ''), '0'), '.');
    $items = [];
    foreach ($rules['items'] as $it) {
        $items[] = [
            'code' => (string)$it['code'], 'name' => (string)$it['name'], 'base' => (string)($it['base'] ?? 'gross'),
            'components' => array_map('strval', (array)($it['components'] ?? [])), 'mode' => (string)($it['mode'] ?? 'percent'),
            'employee' => $n($it['employee'] ?? 0), 'employer' => $n($it['employer'] ?? 0), 'ceiling' => (float)($it['ceiling'] ?? 0) > 0 ? $n($it['ceiling']) : '',
            'table' => implode("\n", array_map(fn($b) => $n($b[0]) . ' ' . $n($b[1]) . ' ' . $n($b[2]), (array)($it['table'] ?? []))),
            'min_wage' => (float)($it['min_wage'] ?? 0) > 0 ? $n($it['min_wage']) : '', 'max_wage' => (float)($it['max_wage'] ?? 0) > 0 ? $n($it['max_wage']) : '',
            'tax_relief' => !empty($it['tax_relief']) ? '1' : '', 'applies' => (string)($it['applies'] ?? 'all'),
        ];
    }
    $tax = $rules['tax'];
    return ['items' => $items, 'tax' => [
        'enabled' => !empty($tax['enabled']) ? '1' : '', 'name' => (string)($tax['name'] ?? ''), 'method' => (string)($tax['method'] ?? 'year'),
        'allowance' => (float)($tax['allowance'] ?? 0) > 0 ? $n($tax['allowance']) : '',
        'slabs' => implode("\n", array_map(fn($s) => $n($s[0]) . ' ' . $n($s[1]), (array)($tax['slabs'] ?? []))),
    ]];
}

/** Rules from the posted form: [rules, errors]. */
function generic_rules_from_post(array $post): array
{
    $errors = [];
    $num = function ($v, float $max = 1e12): float {
        $v = str_replace([',', ' '], '', (string)$v);
        return is_numeric($v) ? max(0.0, min($max, round((float)$v, 3))) : 0.0;
    };
    $earnings = array_column(array_filter(salary_components(), fn($c) => $c['kind'] === 'earning'), 'code');
    $items = [];
    $codes = [];
    foreach ((array)($post['items'] ?? []) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $code = strtoupper(trim((string)($row['code'] ?? '')));
        $name = mb_substr(trim((string)($row['name'] ?? '')), 0, 60);
        if ($code === '' && $name === '') {
            continue;   // an empty row
        }
        $label = $name !== '' ? $name : $code;
        if (!preg_match('/^[A-Z][A-Z0-9]{0,11}$/', $code) || in_array($code, ['TDS', 'ADJ'], true)) {
            $errors[] = t(':name: the code must be 1 to 12 letters or digits, starting with a letter (not TDS or ADJ).', ['name' => $label]);
        } elseif (in_array($code, $codes, true)) {
            $errors[] = t('The code :code is used twice.', ['code' => $code]);
        }
        $codes[] = $code;
        if ($name === '') {
            $errors[] = t(':code: please give it a name.', ['code' => $code]);
        }
        $base = array_key_exists((string)($row['base'] ?? ''), generic_bases()) ? (string)$row['base'] : 'gross';
        $comps = array_values(array_intersect(array_map('strval', (array)($row['components'] ?? [])), $earnings));
        if ($base === 'components' && !$comps) {
            $errors[] = t(':name: choose the components its wage is made of.', ['name' => $label]);
        }
        $it = ['code' => $code, 'name' => $name, 'base' => $base, 'components' => $base === 'components' ? $comps : [],
            'mode' => ($row['mode'] ?? '') === 'table' ? 'table' : 'percent',
            'min_wage' => $num($row['min_wage'] ?? 0), 'max_wage' => $num($row['max_wage'] ?? 0), 'tax_relief' => !empty($row['tax_relief']),
            'applies' => array_key_exists((string)($row['applies'] ?? ''), generic_applies()) ? (string)$row['applies'] : 'all'];
        if ($it['mode'] === 'table') {
            $bands = [];
            foreach (preg_split('/\r?\n/', trim((string)($row['table'] ?? ''))) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if (!preg_match('/^\s*([\d,]+(?:\.\d+)?)[\s:=]+([\d,]+(?:\.\d+)?)(?:[\s:=]+([\d,]+(?:\.\d+)?))?\s*$/', $line, $m)) {
                    $bands = null;
                    break;
                }
                $bands[] = [$num($m[1]), $num($m[2]), $num($m[3] ?? 0)];
            }
            if (!$bands) {
                $errors[] = t(':name: write one band per line as "wage from, employee amount, employer amount", e.g. 20000 500 750.', ['name' => $label]);
                $bands = [];
            }
            usort($bands, fn($a, $b) => $a[0] <=> $b[0]);
            $it['table'] = $bands;
        } else {
            $it['employee'] = $num($row['employee'] ?? 0, 100);
            $it['employer'] = $num($row['employer'] ?? 0, 100);
            $it['ceiling'] = $num($row['ceiling'] ?? 0);
            if ($it['employee'] <= 0 && $it['employer'] <= 0) {
                $errors[] = t(':name: give an employee or employer rate.', ['name' => $label]);
            }
        }
        if ($it['max_wage'] > 0 && $it['min_wage'] > $it['max_wage']) {
            $errors[] = t(':name: the lowest wage is above the highest.', ['name' => $label]);
        }
        $items[] = $it;
    }
    $t = (array)($post['tax'] ?? []);
    $tax = ['enabled' => !empty($t['enabled']), 'name' => mb_substr(trim((string)($t['name'] ?? '')), 0, 40),
        'method' => ($t['method'] ?? '') === 'month' ? 'month' : 'year', 'allowance' => $num($t['allowance'] ?? 0), 'slabs' => []];
    foreach (preg_split('/\r?\n/', trim((string)($t['slabs'] ?? ''))) as $line) {
        if (trim($line) === '') {
            continue;
        }
        if (!preg_match('/^\s*([\d,]+(?:\.\d+)?)[\s:=]+([\d,]+(?:\.\d+)?)\s*$/', $line, $m)) {
            $tax['slabs'] = null;
            break;
        }
        $tax['slabs'][] = [$num($m[1]), $num($m[2], 100)];
    }
    if ($tax['slabs'] === null || ($tax['enabled'] && !$tax['slabs'])) {
        if ($tax['enabled']) {
            $errors[] = t('Income tax slabs: write one per line as "income from, rate %", e.g. 50000 10.');
        }
        $tax['slabs'] = [];
    }
    usort($tax['slabs'], fn($a, $b) => $a[0] <=> $b[0]);
    if ($tax['slabs'] && $tax['slabs'][0][0] > 0) {
        array_unshift($tax['slabs'], [0.0, 0.0]);
    }
    if (!$tax['slabs']) {
        $tax['slabs'] = [[0.0, 0.0]];
    }
    return [['items' => $items, 'tax' => $tax], $errors];
}
