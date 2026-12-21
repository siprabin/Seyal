<?php
/**
 * Payroll: monthly runs (draft → approved → locked), each person's pay with adjustments, exports for the
 * bank and the statutory returns, and the statutory rules by date. Viewing needs payroll view access;
 * changing anything needs payroll manage access. Views and exports are recorded in the audit log.
 */
declare(strict_types=1);

if (!payroll_can_view()) {
    abort(403);
}
if (!hr_ready()) {
    abort(500, t('Employee details need an app_key in config.php. Please ask your administrator.'));
}

$manageOnly = function (): void {
    if (!payroll_can_manage()) {
        abort(403);
    }
};
$runOr404 = function (?int $id): array {
    $run = $id ? payroll_run($id) : null;
    if (!$run) {
        abort(404);
    }
    return $run;
};
$back = fn(array $run) => url('payroll', ['a' => 'run', 'id' => $run['id']]);

switch ($action) {
    case 'index':
        $runs = payroll_runs();
        $latest = $runs[0]['month'] ?? null;
        $suggest = $latest ? date('Y-m', strtotime($latest . '-01 +1 month')) : date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
        $totals = [];
        foreach ($runs as $r) {
            $totals[(int)$r['id']] = payroll_totals(payroll_items((int)$r['id']));
        }
        audit('payroll', null, t('Payroll'), 'view');
        $yearPeople = rows("SELECT DISTINCT u.id, u.name FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id JOIN users u ON u.id = i.user_id
                            WHERE r.status = 'locked' ORDER BY u.name");
        render('payroll/index', ['pageTitle' => t('Payroll'), 'runs' => $runs, 'suggest' => $suggest, 'totals' => $totals,
            'years' => fy_years(), 'yearPeople' => $yearPeople]);
        break;

    case 'start':
        $manageOnly();
        if (!is_post()) {
            abort(405);
        }
        $month = (string)input('month', '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            flash('danger', t('Please choose a month.'));
            redirect(url('payroll'));
        }
        if ($id = val('SELECT id FROM payroll_runs WHERE month = ?', [$month])) {
            flash('info', t('There is already a payroll for :month.', ['month' => payroll_month_label($month)]));
            redirect(url('payroll', ['a' => 'run', 'id' => $id]));
        }
        if ($month > date('Y-m')) {
            flash('danger', t('Payroll can be run for this month or an earlier one.'));
            redirect(url('payroll'));
        }
        $id = insert('payroll_runs', ['month' => $month, 'country' => company_country(), 'status' => 'draft', 'created_by' => uid(), 'created_at' => now()]);
        [$done, $skipped] = payroll_calculate(payroll_run($id));
        audit('payroll', $id, payroll_month_label($month), 'create', $done . ' people');
        flash('success', t('Payroll for :month worked out for :n people.', ['month' => payroll_month_label($month), 'n' => $done]));
        redirect(url('payroll', ['a' => 'run', 'id' => $id]));

    case 'run':
        $run = $runOr404(input_int('id'));
        $items = payroll_items((int)$run['id']);
        $prev = row('SELECT id FROM payroll_runs WHERE month < ? ORDER BY month DESC LIMIT 1', [$run['month']]);
        $prevNet = [];
        $prevTotals = null;
        if ($prev) {
            $prevItems = payroll_items((int)$prev['id']);
            foreach ($prevItems as $i) {
                $prevNet[(int)$i['user_id']] = (float)($i['d']['calc']['net'] ?? 0);
            }
            $prevTotals = payroll_totals($prevItems);
        }
        $inRun = array_map('intval', array_column($items, 'user_id'));
        $missing = array_values(array_filter(payroll_month_people($run['month']), fn($p) => !in_array((int)$p['id'], $inRun, true)));
        audit('payroll', (int)$run['id'], payroll_month_label($run['month']), 'view');
        render('payroll/run', [
            'pageTitle' => t('Payroll') . ' — ' . payroll_month_label($run['month']), 'run' => $run, 'items' => $items,
            'totals' => payroll_totals($items), 'prevTotals' => $prevTotals, 'prevNet' => $prevNet, 'missing' => $missing,
            'attendanceLocked' => attendance_locked($run['month'] . '-01'), 'expensesWaiting' => expense_waiting_for_run($run),
        ]);
        break;

    case 'recalculate':
        $manageOnly();
        $run = $runOr404(input_int('id'));
        if (!is_post() || $run['status'] !== 'draft') {
            abort(403);
        }
        [$done] = payroll_calculate($run);
        audit('payroll', (int)$run['id'], payroll_month_label($run['month']), 'recalculate', $done . ' people');
        flash('success', t('Worked out again from the latest salaries and attendance.'));
        redirect($back($run));

    case 'import':
        // The payroll provider's results (CSV or Excel): net pay and, when they send them, gross, tax and contributions.
        $manageOnly();
        $run = $runOr404(input_int('id'));
        if (!is_post() || $run['status'] !== 'draft' || !payroll_by_provider()) {
            abort(403);
        }
        $f = $_FILES['results'] ?? null;
        $rows = ($f && ($f['error'] ?? 1) === UPLOAD_ERR_OK && $f['size'] <= 5 * 1024 * 1024)
            ? import_rows((string)$f['tmp_name'], (string)$f['name']) : null;
        if (!$rows) {
            flash('danger', t('Choose a CSV or Excel (.xlsx) file of up to 5 MB.'));
            redirect($back($run));
        }
        $items = payroll_items((int)$run['id']);
        $read = provider_read($rows, $items);
        foreach (array_slice($read['errors'], 0, 8) as $err) {
            flash('danger', $err);
        }
        $byId = [];
        foreach ($items as $i) {
            $byId[(int)$i['id']] = $i;
        }
        $file = mb_substr(basename((string)$f['name']), 0, 100);
        foreach ($read['results'] as $itemId => $vals) {
            $i = $byId[$itemId];
            payroll_recalculate_item($run, $i, ['adjustments' => $i['d']['adjustments'] ?? [], 'tds_override' => null,
                'provider' => $vals + ['file' => $file, 'imported_at' => now(), 'imported_by' => uid()]]);
        }
        $n = count($read['results']);
        if ($n) {
            audit('payroll', (int)$run['id'], payroll_month_label($run['month']), 'upload', 'Provider results ' . $file . ': ' . $n . ' people');
            flash('success', t('Imported the provider\'s results for :n people.', ['n' => $n]));
        }
        if ($read['unknown']) {
            flash('warning', t('Not in this payroll (employee ID not found): :ids.', ['ids' => implode(', ', array_slice(array_unique($read['unknown']), 0, 20))]));
        }
        $noCode = array_filter($items, fn($i) => trim((string)$i['employee_code']) === '');
        if ($noCode) {
            flash('warning', t('These people have no employee ID, so their results cannot be matched: :names.', ['names' => implode(', ', array_column($noCode, 'name'))]));
        }
        redirect($back($run));

    case 'item':
        $item = payroll_item((int)input_int('id'));
        if (!$item) {
            abort(404);
        }
        $run = payroll_run((int)$item['run_id']);
        if (is_post() && input('add_gratuity')) {
            // Add the worked-out end-of-service gratuity as an adjustment (not taxable), once.
            $manageOnly();
            if ($run['status'] !== 'draft') {
                abort(403);
            }
            $g = !empty($item['d']['exit_date']) ? gratuity_for((int)$item['user_id'], (string)$item['d']['exit_date']) : null;
            $adj = (array)($item['d']['adjustments'] ?? []);
            if ($g && $g['amount'] > 0 && !in_array(gratuity_label(), array_column($adj, 'label'), true)) {
                $adj[] = ['kind' => 'earning', 'label' => gratuity_label(), 'amount' => $g['amount'], 'taxable' => false,
                    'note' => gratuity_service_text($g['days'])];
                payroll_recalculate_item($run, $item, ['adjustments' => $adj, 'tds_override' => $item['d']['tds_override'] ?? null]);
                audit('payroll', (int)$run['id'], $item['name'] . ' — ' . payroll_month_label($run['month']), 'adjust_pay', '+' . gratuity_label());
                flash('success', t('Saved. :name\'s pay is worked out again.', ['name' => $item['name']]));
            }
            redirect(url('payroll', ['a' => 'item', 'id' => $item['id']]));
        }
        if (is_post()) {
            $manageOnly();
            if ($run['status'] !== 'draft') {
                abort(403);
            }
            $adj = [];
            $errors = [];
            foreach ((array)($_POST['adj'] ?? []) as $a) {
                $label = mb_substr(trim((string)($a['label'] ?? '')), 0, 60);
                $raw = amount_clean((string)($a['amount'] ?? ''));
                if ($label === '' && $raw === '') {
                    continue;
                }
                if ($label === '' || !is_numeric($raw) || (float)$raw <= 0 || (float)$raw > 1e8) {
                    $errors[] = t('Each adjustment needs a name and an amount more than 0.');
                    continue;
                }
                $kind = ($a['kind'] ?? '') === 'deduction' ? 'deduction' : 'earning';
                $adj[] = ['kind' => $kind, 'label' => $label, 'amount' => money_round((float)$raw),
                    'taxable' => $kind === 'earning' && !empty($a['taxable']), 'note' => mb_substr(trim((string)($a['note'] ?? '')), 0, 200)];
            }
            $tdsRaw = pack_has('tax') ? amount_clean((string)input('tds_override', '')) : '';
            $tds = null;
            if ($tdsRaw !== '') {
                if (!is_numeric($tdsRaw) || (float)$tdsRaw < 0) {
                    $errors[] = t('Income tax must be 0 or more, or left empty to work it out.');
                } else {
                    $tds = money_round((float)$tdsRaw);
                }
            }
            if ($errors) {
                foreach (array_unique($errors) as $err) {
                    flash('danger', $err);
                }
                redirect(url('payroll', ['a' => 'item', 'id' => $item['id']]));
            }
            payroll_recalculate_item($run, $item, ['adjustments' => $adj, 'tds_override' => $tds]);
            $note = implode('; ', array_map(fn($a) => ($a['kind'] === 'deduction' ? '−' : '+') . $a['label'], $adj));
            audit('payroll', (int)$run['id'], $item['name'] . ' — ' . payroll_month_label($run['month']), 'adjust_pay',
                trim($note . ($tds !== null ? '; TDS set' : ''), '; ') ?: null);
            flash('success', t('Saved. :name\'s pay is worked out again.', ['name' => $item['name']]));
            redirect(url('payroll', ['a' => 'item', 'id' => $item['id']]));
        }
        audit('payroll', (int)$run['id'], $item['name'] . ' — ' . payroll_month_label($run['month']), 'view');
        $ids = array_column(rows('SELECT i.id FROM payroll_items i JOIN users u ON u.id = i.user_id WHERE i.run_id = ? ORDER BY u.name', [$run['id']]), 'id');
        $pos = array_search($item['id'], $ids);
        render('payroll/item', [
            'pageTitle' => $item['name'] . ' — ' . payroll_month_label($run['month']), 'item' => $item, 'run' => $run,
            'prevId' => $pos > 0 ? $ids[$pos - 1] : null, 'nextId' => $ids[$pos + 1] ?? null,
            'rules' => salary_rules(date('Y-m-t', strtotime($run['month'] . '-01'))),
            'gratuity' => !empty($item['d']['exit_date']) && $item['d']['exit_date'] <= date('Y-m-t', strtotime($run['month'] . '-01'))
                ? gratuity_for((int)$item['user_id'], (string)$item['d']['exit_date']) : null,
        ]);
        break;

    case 'approve':
    case 'reopen':
    case 'lock':
    case 'delete':
        $manageOnly();
        $run = $runOr404(input_int('id'));
        if (!is_post()) {
            abort(405);
        }
        $label = payroll_month_label($run['month']);
        if ($action === 'approve') {
            if ($run['status'] !== 'draft') {
                abort(403);
            }
            if (payroll_by_provider() && ($waiting = array_filter(payroll_items((int)$run['id']), fn($i) => empty($i['d']['provider'])))) {
                flash('danger', t('Import the payroll provider\'s results first. Still missing: :names.', ['names' => implode(', ', array_column($waiting, 'name'))]));
                redirect($back($run));
            }
            if (!attendance_locked($run['month'] . '-01')) {
                flash('danger', t('Lock the attendance for :month first (on the Attendance page), then work out the payroll again.', ['month' => $label]));
                redirect($back($run));
            }
            if (payroll_two_person()) {
                $editors = array_map('intval', array_column(rows('SELECT DISTINCT updated_by FROM payroll_items WHERE run_id = ? AND updated_by IS NOT NULL', [$run['id']]), 'updated_by'));
                if ((int)$run['calculated_by'] === uid() || in_array(uid(), $editors, true)) {
                    flash('danger', t('Someone else must approve this payroll: you worked it out or changed it.'));
                    redirect($back($run));
                }
            }
            update('payroll_runs', ['status' => 'approved', 'approved_by' => uid(), 'approved_at' => now()], ['id' => $run['id']]);
            audit('payroll', (int)$run['id'], $label, 'approve');
            flash('success', t('Payroll for :month approved. Lock it when the salaries are paid.', ['month' => $label]));
        } elseif ($action === 'reopen') {
            if ($run['status'] !== 'approved') {
                abort(403);
            }
            update('payroll_runs', ['status' => 'draft', 'approved_by' => null, 'approved_at' => null], ['id' => $run['id']]);
            audit('payroll', (int)$run['id'], $label, 'reopen');
            flash('success', t('Payroll for :month is a draft again.', ['month' => $label]));
        } elseif ($action === 'lock') {
            if ($run['status'] !== 'approved') {
                abort(403);
            }
            update('payroll_runs', ['status' => 'locked', 'locked_by' => uid(), 'locked_at' => now()], ['id' => $run['id']]);
            expense_paid_by_run($run);
            loan_record_run($run);
            audit('payroll', (int)$run['id'], $label, 'lock');
            flash('success', t('Payroll for :month is locked. Income tax for the next months counts what was paid in it.', ['month' => $label]));
        } else {
            // A corrected payroll was locked before: it stays, so its history and payslips are kept.
            if ($run['status'] !== 'draft' || (int)$run['revision'] > 0) {
                abort(403);
            }
            q('DELETE FROM payroll_runs WHERE id = ?', [$run['id']]);
            audit('payroll', (int)$run['id'], $label, 'delete');
            flash('success', t('Draft payroll for :month deleted.', ['month' => $label]));
            redirect(url('payroll'));
        }
        redirect($back($run));

    case 'export':
        $run = $runOr404(input_int('id'));
        $type = (string)input('type', 'register');
        $items = payroll_items((int)$run['id']);
        $label = payroll_month_label($run['month']);
        $base = 'payroll-' . $run['month'] . ($run['status'] === 'locked' ? '' : '-' . $run['status']);
        $rules = salary_rules(date('Y-m-t', strtotime($run['month'] . '-01')));
        $hr = function (int $uid, array $keys): array {
            $v = hr_values($uid);
            return array_map(fn($k) => trim((string)($v[$k] ?? '')), $keys);
        };
        if (in_array($type, ['bank', 'wps', 'inputs'], true)) {
            $manageOnly();
        }
        if (!in_array($type, ['register', 'bank'], true) && !isset(pack_call('exports')[$type])) {
            abort(404);
        }
        audit('payroll', (int)$run['id'], $label, 'export', $type);
        switch ($type) {
            case 'bank':
                $out = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    if ($c['net'] <= 0) {
                        continue;
                    }
                    $v = hr_values((int)$i['user_id']);
                    $cols = pack_call('bank_columns', $v);
                    $out[] = array_merge([$i['name'], (string)$i['employee_code'], trim($v['bank_holder'] ?? '') ?: $i['name']],
                        array_column($cols, 1), [trim($v['bank_name'] ?? ''), $c['net']]);
                }
                export_xlsx($base . '-bank', t('Bank transfer'), array_merge([t('Name'), t('Employee ID'), t('Account holder')],
                    array_column(pack_call('bank_columns', []), 0), [t('Bank'), t('Net pay'), t('Currency')]),
                    array_map(fn($r) => array_merge($r, [currency_code()]), $out));
            case 'ecr':
                // EPFO ECR text: UAN#~#NAME#~#GROSS#~#EPF WAGES#~#EPS WAGES#~#EDLI WAGES#~#EPF#~#EPS#~#EPF-EPS DIFF#~#NCP DAYS#~#REFUND
                $lines = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    if ($c['pf_employee'] <= 0) {
                        continue;
                    }
                    [$uan] = $hr((int)$i['user_id'], ['uan']);
                    $epfWage = (float)$c['pf_base'];
                    $lines[] = implode('#~#', [$uan, mb_strtoupper($i['name']), (int)$c['gross'], (int)$epfWage,
                        (int)min($epfWage, $rules['pf']['eps_ceiling']), (int)min($epfWage, $rules['pf']['edli_ceiling']),
                        (int)$c['pf_employee'], (int)$c['eps'], (int)($c['pf_employer'] - $c['eps']), (int)round((float)$i['d']['unpaid_days']), 0]);
                }
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Content-Type: text/plain; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $base . '-pf-ecr.txt"');
                echo implode("\r\n", $lines);
                exit;
            case 'esi':
                $out = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    if ($c['esi_employee'] <= 0 && $c['esi_employer'] <= 0) {
                        continue;
                    }
                    [$ip] = $hr((int)$i['user_id'], ['esic_number']);
                    $out[] = [$ip, $i['name'], (float)$i['d']['paid_days'], $c['esi_wage'], $c['esi_employee'], $c['esi_employer']];
                }
                export_xlsx($base . '-esi', t('ESI'), [t('ESI number'), t('Name'), t('Paid days'), t('ESI wage'), t('Employee ESI'), t('Employer ESI')], $out);
            case 'pt':
                $by = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    $st = (string)($i['d']['who']['pt_state'] ?? '');
                    $by[$st] ??= [pt_states()[$st] ?? ($st !== '' ? $st : t('Not set')), 0, 0, 0.0, 0.0];
                    $by[$st][1]++;
                    $by[$st][2] += $c['pt'] > 0 ? 1 : 0;
                    $by[$st][3] += $c['gross'];
                    $by[$st][4] += $c['pt'];
                }
                export_xlsx($base . '-professional-tax', t('Professional tax'), [t('State'), t('People'), t('People paying'), t('Gross pay'), t('Professional tax')], array_values($by));
            case 'tds':
                $out = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    [$pan] = $hr((int)$i['user_id'], ['pan']);
                    $out[] = [$i['name'], (string)$i['employee_code'], strtoupper($pan), tax_regimes()[$c['regime']] ?? $c['regime'],
                        (float)$i['d']['taxable_month'], $c['taxable_year'], $c['tax_year'], $c['tds']];
                }
                export_xlsx($base . '-tds', t('Income tax'), [t('Name'), t('Employee ID'), t('PAN'), t('Tax regime'), t('Taxable pay this month'),
                    t('Taxable income (yearly, projected)'), t('Income tax for the year (projected)'), t('Income tax this month')], $out);
            case 'wps':
                [$file, $sif, $problems] = wps_sif($run, $items);
                if ($problems) {
                    foreach (array_slice($problems, 0, 8) as $p) {
                        flash('danger', $p);
                    }
                    if (count($problems) > 8) {
                        flash('danger', t('And :n more.', ['n' => count($problems) - 8]));
                    }
                    redirect(url('payroll', ['a' => 'run', 'id' => $run['id']]));
                }
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Content-Type: text/plain; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $file . '"');
                echo $sif;
                exit;
            case 'gratuity':
                // What the company owes in gratuity at the month's end, as if each contract ended then (for the accounts).
                $end = date('Y-m-t', strtotime($run['month'] . '-01'));
                $out = [];
                foreach ($items as $i) {
                    $asOf = min($end, (string)($i['d']['exit_date'] ?? '') ?: $end);
                    $g = gratuity_for((int)$i['user_id'], $asOf, ($i['d']['exit_date'] ?? null) ? null : '');
                    if (!$g) {
                        continue;
                    }
                    $out[] = [$i['name'], (string)$i['employee_code'], fmt_date($g['joining_date']), fmt_date($g['as_of']),
                        round($g['years'], 2), $g['wage'], $g['full'], $g['amount']];
                }
                export_xlsx($base . '-gratuity', t('End-of-service gratuity'), [t('Name'), t('Employee ID'), t('Date of joining'), t('Up to'),
                    t('Years of service'), t('Gratuity wage (monthly)'), t('Gratuity in full'), t('Gratuity due')], $out);
            case 'inputs':
                [$heads, $out] = provider_inputs($run, $items);
                export_xlsx($base . '-inputs', t('Payroll inputs'), $heads, $out);
            case 'results_template':
                // Filled in by the provider and imported back: only Employee ID and Net pay are needed.
                $out = array_map(fn($i) => [(string)$i['employee_code'], $i['name'], (float)$i['d']['calc']['gross'], '', '', '', ''], $items);
                export_xlsx($base . '-results', t('Results'), [t('Employee ID'), t('Name'), t('Gross pay'), t('Income tax'),
                    t('Employee contributions'), t('Employer contributions'), t('Net pay')], $out);
            case 'contributions':
                $cols = payroll_line_columns($items);
                $out = [];
                foreach ($items as $i) {
                    $c = $i['d']['calc'];
                    $pl = pack_call('pay_lines', $c);
                    [$taxId] = $hr((int)$i['user_id'], ['tax_id']);
                    $row = [$i['name'], (string)$i['employee_code'], $taxId, (float)$c['gross']];
                    foreach ($cols as $side => $list) {
                        foreach (array_keys($list) as $code) {
                            $row[] = (float)($pl[$side][$code][1] ?? 0);
                        }
                    }
                    $out[] = $row;
                }
                export_xlsx($base . '-contributions', t('Contributions and tax'), array_merge([t('Name'), t('Employee ID'), t('Tax number'), t('Gross pay')],
                    array_values($cols['employee']), array_values($cols['employer'])), $out);
            default:
                $cols = payroll_line_columns($items);
                $compIds = [];
                foreach ($items as $i) {
                    foreach ($i['d']['lines'] as $l) {
                        if (!empty($l['id']) && $l['kind'] === 'earning') {
                            $compIds[(int)$l['id']] = $l['name'];
                        }
                    }
                }
                $out = [];
                foreach ($items as $i) {
                    $d = $i['d'];
                    $c = $d['calc'];
                    $byId = [];
                    $adjE = $adjD = 0.0;
                    foreach ($d['lines'] as $l) {
                        if (!empty($l['adjustment'])) {
                            $l['kind'] === 'deduction' ? $adjD += $l['amount'] : $adjE += $l['amount'];
                        } else {
                            $byId[(int)$l['id']] = $l['amount'];
                        }
                    }
                    $row = [$i['name'], (string)$i['employee_code'], (string)$i['department'], (float)$d['paid_days'], (float)$d['unpaid_days']];
                    foreach (array_keys($compIds) as $cid) {
                        $row[] = $byId[$cid] ?? 0;
                    }
                    $pl = pack_call('pay_lines', $c);
                    $amounts = fn(string $side) => array_map(fn($code) => (float)($pl[$side][$code][1] ?? 0), array_keys($cols[$side]));
                    array_push($row, $adjE, $c['gross'], ...$amounts('employee'));
                    array_push($row, $c['other_deductions'], $c['net'], ...$amounts('employer'));
                    $row[] = $c['employer_cost'];
                    $out[] = $row;
                }
                // Statutory columns as the country has them (India: PF, ESI, professional tax, income tax; employer PF, ESI...).
                export_xlsx($base . '-register', t('Payroll register'), array_merge(
                    [t('Name'), t('Employee ID'), t('Department'), t('Paid days'), t('Unpaid days')], array_values($compIds),
                    [t('Adjustments'), t('Gross pay')], array_values($cols['employee']),
                    [t('Other deductions'), t('Net pay')], array_values($cols['employer']), [t('Cost to company')]), $out);
        }
        break;

    case 'unlock':
        $manageOnly();
        $run = $runOr404(input_int('id'));
        if (!is_post()) {
            abort(405);
        }
        if (!payroll_can_unlock($run)) {
            flash('danger', t('Only the latest locked payroll can be unlocked, and only while no later month is approved.'));
            redirect($back($run));
        }
        $reason = mb_substr(trim((string)input('reason', '')), 0, 255);
        if ($reason === '') {
            flash('danger', t('Please say why the payroll is being corrected.'));
            redirect($back($run));
        }
        payroll_unlock($run, $reason);
        audit('payroll', (int)$run['id'], payroll_month_label($run['month']), 'unlock', $reason);
        flash('success', t('Payroll for :month is a draft again. Correct it, then approve and lock it; people whose pay changes get a revised payslip.', ['month' => payroll_month_label($run['month'])]));
        redirect($back($run));

    case 'payslip':
        $item = payroll_item((int)input_int('id'));
        if (!$item) {
            abort(404);
        }
        $run = payroll_run((int)$item['run_id']);
        audit('payroll', (int)$run['id'], $item['name'] . ' — ' . payroll_month_label($run['month']), 'view', 'Payslip');
        render('payroll/payslip', ['ps' => payslip_data($item, $run), 'back' => url('payroll', ['a' => 'item', 'id' => $item['id']])], false);
        break;

    case 'statement':
        $uid = (int)input_int('user');
        $person = $uid ? row('SELECT id, name FROM users WHERE id = ?', [$uid]) : null;
        if (!$person) {
            abort(404);
        }
        $years = fy_years($uid);
        $fy = (int)(input_int('fy') ?: ($years[0] ?? fy_of(today())));
        audit('payroll', null, $person['name'] . ' — ' . fy_label($fy), 'view', 'Salary statement');
        render('payroll/statement', ['st' => salary_statement($uid, $fy), 'years' => $years,
            'yearUrl' => fn(int $y) => url('payroll', ['a' => 'statement', 'user' => $uid, 'fy' => $y]), 'back' => url('payroll')], false);
        break;

    case 'form_sixteen':
        $fy = (int)input_int('fy');
        if (!$fy || !pack_has('form16')) {
            abort(404);
        }
        $months = fy_months($fy);
        $rules = salary_rules(date('Y-m-t', strtotime(end($months) . '-01')));
        $out = [];
        foreach (rows("SELECT DISTINCT i.user_id, u.name, e.employee_code FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id JOIN users u ON u.id = i.user_id
                       LEFT JOIN hr_employment e ON e.user_id = i.user_id WHERE r.status = 'locked' AND r.month BETWEEN ? AND ? ORDER BY u.name",
            [$months[0], end($months)]) as $p) {
            $f = in_year_tax(fy_items((int)$p['user_id'], $fy), $rules);
            $pan = strtoupper(trim((string)(hr_values((int)$p['user_id'])['pan'] ?? '')));
            $out[] = [$p['name'], (string)$p['employee_code'], $pan, tax_regimes()[$f['regime']] ?? $f['regime'], $f['months'],
                $f['gross'], $f['exempt'], $f['taxable_salary'], $f['std'], $f['pt'], $f['other_income'], $f['deductions'],
                $f['taxable_income'], $f['tax'], $f['tds'], $f['tax'] - $f['tds']];
        }
        audit('payroll', null, fy_label($fy), 'export', 'form16');
        export_xlsx('form16-part-b-' . fy_label($fy), t('Form 16 Part B'), [t('Name'), t('Employee ID'), t('PAN'), t('Tax regime'), t('Months paid'),
            t('Gross salary'), t('Not taxable'), t('Taxable salary'), t('Standard deduction'), t('Professional tax'), t('Other income'),
            t('Declared deductions'), t('Taxable income'), t('Tax on income'), t('Income tax deducted'), t('Balance tax')], $out);

    case 'rules':
        if (!pack_has('statutory_rules')) {
            abort(404);
        }
        if (is_post()) {
            $manageOnly();
            $from = input_date('effective_from');
            $note = mb_substr(trim((string)input('note', '')), 0, 255) ?: null;
            $num = fn(string $k, float $max = 1e9) => max(0.0, min($max, round((float)str_replace(',', '', (string)input($k, '0')), 2)));
            $pairs = function (string $text, float $max): ?array {
                $out = [];
                foreach (preg_split('/\r?\n/', trim($text)) as $line) {
                    if (trim($line) === '') {
                        continue;
                    }
                    if (!preg_match('/^\s*([\d,]+(?:\.\d+)?)\s*[:=\s]\s*([\d,]+(?:\.\d+)?)\s*$/', $line, $m)) {
                        return null;
                    }
                    $out[] = [(float)str_replace(',', '', $m[1]), min($max, (float)str_replace(',', '', $m[2]))];
                }
                usort($out, fn($a, $b) => $a[0] <=> $b[0]);
                return $out;
            };
            $errors = [];
            if (!$from) {
                $errors[] = t('Please choose the date these rules start.');
            } elseif (val('SELECT 1 FROM statutory_rules WHERE country = ? AND effective_from = ?', [company_country(), $from])) {
                $errors[] = t('There are already rules from this date. Delete them first or choose another date.');
            } elseif (val("SELECT 1 FROM payroll_runs WHERE status = 'locked' AND month >= ?", [substr($from, 0, 7)])) {
                $errors[] = t('A locked payroll already uses the rules from this date. Choose a date after the last locked month.');
            }
            if (payroll_pack() === 'in') {
                $data = [
                    'pf' => ['employee' => $num('pf_employee', 100), 'employer' => $num('pf_employer', 100), 'ceiling' => $num('pf_ceiling'),
                        'eps' => $num('pf_eps', 100), 'eps_ceiling' => $num('pf_eps_ceiling'), 'edli' => $num('pf_edli', 100),
                        'edli_ceiling' => $num('pf_edli_ceiling'), 'admin' => $num('pf_admin', 100)],
                    'esi' => ['employee' => $num('esi_employee', 100), 'employer' => $num('esi_employer', 100), 'limit' => $num('esi_limit')],
                    'pt' => [],
                    'tax' => ['cess' => $num('tax_cess', 100)],
                ];
                foreach ((array)($_POST['pt'] ?? []) as $st => $cfg) {
                    $st = (string)$st;
                    if (!isset(pt_states()[$st]) || $st === 'NONE' || trim((string)($cfg['slabs'] ?? '')) === '') {
                        continue;
                    }
                    $slabs = $pairs((string)$cfg['slabs'], 1e6);
                    if ($slabs === null) {
                        $errors[] = t('Professional tax for :state: write one slab per line as "from amount", e.g. 25000 200.', ['state' => pt_states()[$st]]);
                        continue;
                    }
                    $data['pt'][$st] = ['basis' => ($cfg['basis'] ?? '') === 'half_year' ? 'half_year' : 'month', 'slabs' => $slabs];
                    if (trim((string)($cfg['feb'] ?? '')) !== '') {
                        $data['pt'][$st]['feb'] = (float)str_replace(',', '', (string)$cfg['feb']);
                    }
                }
                foreach (['new', 'old'] as $reg) {
                    $slabs = $pairs((string)input("tax_{$reg}_slabs", ''), 100);
                    $sur = $pairs((string)input("tax_{$reg}_surcharge", ''), 100);
                    if (!$slabs || $sur === null) {
                        $errors[] = t('Income tax slabs (:regime): write one per line as "from rate", e.g. 400000 5.', ['regime' => tax_regimes()[$reg]]);
                        continue;
                    }
                    $data['tax'][$reg] = ['std' => $num("tax_{$reg}_std"), 'rebate_limit' => $num("tax_{$reg}_rebate_limit"),
                        'rebate_max' => $num("tax_{$reg}_rebate_max"), 'marginal_relief' => (bool)input("tax_{$reg}_marginal"),
                        'slabs' => $slabs, 'surcharge' => $sur];
                }
                if ($data['pf']['ceiling'] <= 0 || $data['esi']['limit'] <= 0) {
                    $errors[] = t('The PF ceiling and the ESI wage limit must be more than 0.');
                }
            } else {
                [$data, $more] = generic_rules_from_post($_POST);
                $errors = array_merge($errors, $more);
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                remember_old();
                redirect(url('payroll', ['a' => 'rules', 'new' => 1]));
            }
            $id = insert('statutory_rules', ['country' => company_country(), 'effective_from' => $from, 'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                'note' => $note, 'created_by' => uid(), 'created_at' => now()]);
            audit('statutory_rule', $id, fmt_date($from), 'create', $note);
            flash('success', t('Statutory rules from :date saved.', ['date' => fmt_date($from)]));
            redirect(url('payroll', ['a' => 'rules']));
        }
        $versions = statutory_versions();
        $show = (int)input_int('v') ?: (int)(statutory_version_on(today())['id'] ?? 0);
        render(payroll_pack() === 'in' ? 'payroll/rules' : 'payroll/rules_custom', [
            'pageTitle' => t('Statutory rules'), 'versions' => $versions, 'show' => $show,
            'rules' => salary_rules(), 'adding' => (bool)input('new'),
            'lastLocked' => val("SELECT MAX(month) FROM payroll_runs WHERE status = 'locked'"),
        ]);
        break;

    case 'rules_delete':
        $manageOnly();
        if (!is_post()) {
            abort(405);
        }
        $v = row('SELECT * FROM statutory_rules WHERE id = ? AND country = ?', [input_int('id'), company_country()]);
        if (!$v) {
            abort(404);
        }
        $nextFrom = val('SELECT MIN(effective_from) FROM statutory_rules WHERE country = ? AND effective_from > ?', [$v['country'], $v['effective_from']]);
        $usedTo = $nextFrom ? substr(date('Y-m-d', strtotime($nextFrom . ' -1 day')), 0, 7) : '9999-12';
        if (val("SELECT 1 FROM payroll_runs WHERE status = 'locked' AND month >= ? AND month <= ?", [substr($v['effective_from'], 0, 7), $usedTo])) {
            flash('danger', t('A locked payroll used these rules, so they are kept.'));
            redirect(url('payroll', ['a' => 'rules']));
        }
        q('DELETE FROM statutory_rules WHERE id = ?', [$v['id']]);
        audit('statutory_rule', (int)$v['id'], fmt_date($v['effective_from']), 'delete', $v['note']);
        flash('success', t('Statutory rules from :date deleted.', ['date' => fmt_date($v['effective_from'])]));
        redirect(url('payroll', ['a' => 'rules']));

    default:
        abort(404);
}
