<?php
/**
 * Salaries (payroll people only): everyone's current salary, one person's salary with its revisions,
 * adding or changing a revision (filled from the CTC or the take-home pay, with a live estimate), and salary components.
 * Every view of someone's salary is recorded in the audit log; amounts never are.
 */
declare(strict_types=1);

// Everyone can see their own salary, offer letter, payslips and yearly statement; the rest is for payroll people.
$selfActions = ['mine', 'my_offer', 'payslip', 'statement'];
if (!in_array($action, $selfActions, true) && !salary_can_view()) {
    abort(403);
}
if (!hr_ready()) {
    abort(500, t('Employee details need an app_key in config.php. Please ask your administrator.'));
}

/** Read the edit form: [data, errors]. */
function salary_form_input(): array
{
    $errors = [];
    $num = function (string $key, float $max = 1e9) use (&$errors): float {
        $v = amount_clean((string)input($key, '0'));
        if ($v === '') {
            return 0.0;
        }
        if (!is_numeric($v) || (float)$v < 0 || (float)$v > $max) {
            $errors[$key] = t('Please enter an amount of 0 or more.');
            return 0.0;
        }
        return money_round((float)$v);
    };
    $amounts = [];
    foreach ((array)($_POST['amounts'] ?? []) as $id => $v) {
        $v = amount_clean((string)$v);
        if ($v === '') {
            continue;
        }
        if (!is_numeric($v) || (float)$v < 0 || (float)$v > 1e8) {
            $errors['amounts'] = t('Component amounts must be 0 or more.');
            continue;
        }
        $amounts[(int)$id] = money_round((float)$v);
    }
    $mode = (string)input('fill_mode', 'ctc');
    $data = [
        'fill_mode' => array_key_exists($mode, salary_fill_modes()) ? $mode : 'ctc',
        'fill_amount' => $num('fill_amount'),
        'amounts' => $amounts,
        'tax_regime' => input('tax_regime') === 'old' ? 'old' : 'new',
        'other_income' => $num('other_income'),
        'deductions' => $num('deductions'),
    ];
    $data['ctc_annual'] = $data['fill_mode'] === 'ctc' ? $data['fill_amount'] : 0.0;
    if (pack_has('pt') && input('pt_state') !== null) {
        $pt = (string)input('pt_state');
        $data['pt_state'] = isset(pt_states()[$pt]) ? $pt : '';
    }
    return [$data, $errors];
}

$personOr404 = function (?int $id): array {
    $p = $id ? (salary_people([$id])[0] ?? null) : null;
    if (!$p) {
        abort(404);
    }
    return $p;
};

switch ($action) {
    case 'index':
    case 'export':
        $q = trim((string)input('q', ''));
        $deptId = input_int('department');
        $missing = (bool)input('missing');
        $people = salary_people();
        $deptIds = array_values(array_unique(array_filter(array_map(fn($p) => (int)$p['department_id'], $people))));
        if ($deptId) {
            $people = array_values(array_filter($people, fn($p) => (int)$p['department_id'] === $deptId));
        }
        if ($q !== '') {
            $people = array_values(array_filter($people, fn($p) => mb_stripos($p['name'] . ' ' . $p['email'] . ' ' . $p['employee_code'], $q) !== false));
        }
        $list = [];
        foreach ($people as $p) {
            $rev = salary_current((int)$p['id']) ?? (salary_revisions((int)$p['id'])[0] ?? null);
            if ($missing && $rev) {
                continue;
            }
            $b = $rev ? salary_breakdown((int)$p['id'], $rev) : null;
            $list[] = ['person' => $p, 'rev' => $rev, 'calc' => $b['calc'] ?? null,
                'upcoming' => $rev && $rev['effective_from'] > today()];
        }
        if ($action === 'export') {
            $out = [];
            foreach ($list as $r) {
                $c = $r['calc'];
                $out[] = [$r['person']['name'], (string)$r['person']['employee_code'], (string)$r['person']['department'],
                    $r['rev'] ? $r['rev']['effective_from'] : '', $r['rev'] ? $r['rev']['ctc_annual'] : '',
                    $c ? $c['gross'] : '', $c ? $c['pf_employee'] : '', $c ? $c['esi_employee'] : '', $c ? $c['pt'] : '', $c ? $c['tds'] : '',
                    $c ? $c['net'] : '', $c ? $c['employer_cost'] : ''];
            }
            audit('salary', null, t('Salaries'), 'export', count($out) . ' people');
            export_xlsx('salaries-' . today(), t('Salaries'),
                [t('Name'), t('Employee ID'), t('Department'), t('Effective from'), t('Annual CTC'), t('Monthly gross'),
                 t('Employee PF'), t('Employee ESI'), t('Professional tax'), t('Income tax (estimate)'), t('Take-home (estimate)'), t('Monthly cost to company')],
                $out);
        }
        audit('salary', null, t('Salaries'), 'view', count($list) . ' people');
        render('salary/index', [
            'pageTitle' => t('Salaries'), 'list' => $list, 'q' => $q, 'deptId' => $deptId, 'missing' => $missing,
            'departments' => $deptIds ? rows('SELECT id, name FROM departments WHERE id IN (' . in_list($deptIds) . ') ORDER BY name', $deptIds) : [],
        ]);
        break;

    case 'person':
        $p = $personOr404(input_int('id'));
        $revs = salary_revisions((int)$p['id']);
        $current = salary_current((int)$p['id']);
        audit('salary', (int)$p['id'], $p['name'], 'view');
        render('salary/person', [
            'pageTitle' => $p['name'] . ' — ' . t('Salary'), 'person' => $p, 'revs' => $revs, 'current' => $current,
            'breakdown' => $current ? salary_breakdown((int)$p['id'], $current) : null,
            'upcoming' => array_values(array_filter($revs, fn($r) => $r['effective_from'] > today())),
            'rules' => salary_rules(), 'offers' => offer_list((int)$p['id']),
        ]);
        break;

    case 'edit':
        if (!salary_can_manage()) {
            abort(403);
        }
        $p = $personOr404(input_int('id'));
        $userId = (int)$p['id'];
        $revId = input_int('rev');
        $rev = $revId ? salary_revision($revId) : null;
        if ($revId && (!$rev || (int)$rev['user_id'] !== $userId)) {
            abort(404);
        }
        if (is_post()) {
            [$data, $errors] = salary_form_input();
            $effective = input_date('effective_from');
            $reason = mb_substr(trim((string)input('reason', '')), 0, 255) ?: null;
            if (!$effective) {
                $errors['effective_from'] = t('Please choose the date this salary starts.');
            } elseif ($p['joining_date'] && $effective < $p['joining_date']) {
                $errors['effective_from'] = t('This is before the joining date (:date).', ['date' => fmt_date($p['joining_date'])]);
            } elseif (val('SELECT 1 FROM salary_structures WHERE user_id = ? AND effective_from = ? AND id <> ?', [$userId, $effective, $revId ?? 0])) {
                $errors['effective_from'] = t('There is already a salary from this date. Change that one instead.');
            }
            if ($data['fill_amount'] <= 0) {
                $errors['fill_amount'] = t('Please enter the amount to fill from.');
            }
            $basicId = (int)val("SELECT id FROM salary_components WHERE code = 'BASIC'");
            if (($data['amounts'][$basicId] ?? 0) <= 0) {
                $errors['amounts'] = t('Basic must be more than 0.');
            }
            if ($errors) {
                remember_old();
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                redirect(url('salary', array_filter(['a' => 'edit', 'id' => $userId, 'rev' => $revId])));
            }
            if (isset($data['pt_state']) && $data['pt_state'] !== (string)($p['pt_state'] ?? '')) {
                hr_employment_save($userId, ['pt_state' => $data['pt_state'] !== '' ? $data['pt_state'] : null]);
                $states = pt_states();
                audit('employee', $userId, $p['name'], 'update', t('Professional tax state') . ': '
                    . ($states[$p['pt_state'] ?? ''] ?? '—') . ' → ' . ($states[$data['pt_state']] ?? '—'));
            }
            $data = salary_with_ctc($userId, $data);
            salary_save($userId, $effective, $data, $reason, $revId);
            audit('salary', $userId, $p['name'] . ' — ' . $effective, $revId ? 'update' : 'create', $reason);
            flash('success', t('Salary saved.'));
            if ($gap = salary_target_gap($data, salary_breakdown($userId, $data)['calc'])) {
                flash('warning', $gap);
            }
            redirect(url('salary', ['a' => 'person', 'id' => $userId]));
        }
        $base = $rev ?? salary_current($userId) ?? (salary_revisions($userId)[0] ?? null);
        $mode = (string)old('fill_mode', $base['fill_mode'] ?? 'ctc');
        $data = [
            'fill_mode' => array_key_exists($mode, salary_fill_modes()) ? $mode : 'ctc',
            'fill_amount' => (float)old('fill_amount', ($base['fill_amount'] ?? 0) ?: ($base['ctc_annual'] ?? 0)),
            'ctc_annual' => (float)($base['ctc_annual'] ?? 0),
            'amounts' => old('amounts', null) !== null ? array_map(fn($v) => (float)str_replace(',', '', (string)$v), (array)old('amounts')) : ($base['amounts'] ?? []),
            'tax_regime' => old('tax_regime', $base['tax_regime'] ?? 'new') === 'old' ? 'old' : 'new',
            'other_income' => (float)old('other_income', $base['other_income'] ?? 0),
            'deductions' => (float)old('deductions', $base['deductions'] ?? 0),
            'pt_state' => (string)old('pt_state', $p['pt_state'] ?? ''),
        ];
        if (!$base && !old('amounts')) {
            // First salary: nothing filled in yet.
            $data['amounts'] = [];
        }
        if (($base['fill_mode'] ?? 'ctc') !== $data['fill_mode'] && !old('fill_amount')) {
            $data['fill_amount'] = 0.0;
        }
        audit('salary', $userId, $p['name'], 'view');
        render('salary/edit', [
            'pageTitle' => ($rev ? t('Change salary') : t('Add salary')) . ' — ' . $p['name'],
            'person' => $p, 'rev' => $rev, 'data' => $data, 'isRevision' => !$rev && $base !== null,
            'effective' => old('effective_from', $rev['effective_from'] ?? ($base ? '' : ($p['joining_date'] ?: date('Y-m-01')))),
            'reason' => old('reason', $rev['reason'] ?? ''),
            'components' => salary_components(),
            'breakdown' => salary_breakdown($userId, $data),
            'rules' => salary_rules(),
        ]);
        break;

    case 'preview':
        if (!salary_can_manage() || !is_post()) {
            abort(403);
        }
        $p = $personOr404(input_int('id'));
        [$data] = salary_form_input();
        $out = [];
        if (input('fill') && $data['fill_amount'] > 0) {
            $who = array_merge(salary_person((int)$p['id']), array_intersect_key($data, ['pt_state' => 1])) + ['regime' => $data['tax_regime'], 'other_income' => $data['other_income'], 'deductions' => $data['deductions']];
            [$amounts, $warnings] = salary_fill($data['fill_mode'], $data['fill_amount'], salary_components(true), $who, salary_rules());
            $data['amounts'] = $amounts;
            $out['amounts'] = $amounts;
            $out['warnings'] = $warnings;
        }
        $data = salary_with_ctc((int)$p['id'], $data);
        $b = salary_breakdown((int)$p['id'], $data);
        ob_start();
        $breakdown = $b;
        $target = $data;
        $rules = salary_rules();
        $person = $p;
        require APP_ROOT . '/views/salary/_breakdown.php';
        $out['html'] = ob_get_clean();
        json_out($out);

    case 'quote':
        // New joiner form: what an amount gives, before the person exists (PF and ESI assumed to apply).
        if (!salary_can_manage() || !is_post()) {
            abort(403);
        }
        $mode = (string)input('offer_fill_mode', 'ctc');
        $mode = array_key_exists($mode, salary_fill_modes()) ? $mode : 'ctc';
        $amount = (float)amount_clean((string)input('offer_fill_amount', '0'));
        if ($amount <= 0 || $amount > 1e9) {
            json_out(['html' => '<div class="small text-muted p-3">' . e(t('Enter an amount to see the gross pay, take-home and CTC.')) . '</div>']);
        }
        $pt = (string)input('pt_state', '');
        $who = ['pf' => true, 'esi' => true, 'pt_state' => isset(pt_states()[$pt]) ? $pt : '', 'regime' => 'new', 'other_income' => 0, 'deductions' => 0];
        $rules = salary_rules();
        [$amounts, $warnings, $ctcYear] = salary_fill($mode, $amount, salary_components(true), $who, $rules);
        $c = salary_compute(salary_lines($amounts), $who, $rules);
        $r = fn(string $label, float $m, string $cls = '') => '<tr class="' . $cls . '"><td class="ps-3">' . e($label) . '</td><td class="text-end">' . e(fmt_money($m)) . '</td><td class="text-end pe-3">' . e(fmt_money($m * 12)) . '</td></tr>';
        $html = '<table class="table table-sm mb-0"><thead class="table-light"><tr><th class="ps-3"></th><th class="text-end">' . e(t('Monthly')) . '</th><th class="text-end pe-3">' . e(t('Yearly')) . '</th></tr></thead><tbody>'
            . $r(t('Gross pay'), $c['gross']) . $r(t('Take-home (estimate)'), $c['net'], 'fw-semibold table-success')
            . $r(t('Cost to company'), $ctcYear / 12, 'fw-semibold') . '</tbody></table>';
        foreach ($warnings as $w) {
            $html .= '<div class="small text-warning-emphasis px-3 pb-2">' . e($w) . '</div>';
        }
        json_out(['html' => $html]);

    case 'mine':
        $me = (int)uid();
        $current = salary_current($me);
        // Only salaries already in force are shown (a new joiner sees their first one); later revisions appear on their start date.
        $revs = array_values(array_filter(salary_revisions($me), fn($r) => $r['effective_from'] <= today()));
        if (!$current && !$revs) {
            $first = array_reverse(salary_revisions($me))[0] ?? null;
            $current = $first;
            $revs = $first ? [$first] : [];
        }
        if ($current) {
            audit('salary', $me, user()['name'], 'view', 'Own salary');
        }
        $offer = row("SELECT id, status, valid_until, created_at FROM offer_letters WHERE user_id = ? AND status IN ('sent', 'accepted') ORDER BY created_at DESC, id DESC LIMIT 1", [$me]);
        render('salary/mine', [
            'pageTitle' => t('My salary'), 'current' => $current, 'revs' => $revs, 'offer' => $offer,
            'payslips' => payslips_for($me), 'years' => fy_years($me),
            'breakdown' => $current ? salary_breakdown($me, $current) : null, 'rules' => salary_rules(),
            'person' => ['id' => $me],
        ]);
        break;

    case 'payslip':
        // Only your own, and only once the month's payroll is locked.
        $item = payroll_item((int)input_int('id'));
        $run = $item ? payroll_run((int)$item['run_id']) : null;
        if (!$item || (int)$item['user_id'] !== (int)uid() || $run['status'] !== 'locked') {
            abort(404);
        }
        audit('payroll', (int)$run['id'], $item['name'] . ' — ' . payroll_month_label($run['month']), 'view', 'Own payslip');
        render('payroll/payslip', ['ps' => payslip_data($item, $run), 'back' => url('salary', ['a' => 'mine'])], false);
        break;

    case 'statement':
        $me = (int)uid();
        $years = fy_years($me);
        $fy = (int)input_int('fy');
        if (!$years || !in_array($fy, $years, true)) {
            $fy = $years[0] ?? 0;
        }
        if (!$fy) {
            abort(404);
        }
        audit('payroll', null, user()['name'] . ' — ' . fy_label($fy), 'view', 'Own salary statement');
        render('payroll/statement', ['st' => salary_statement($me, $fy), 'years' => $years,
            'yearUrl' => fn(int $y) => url('salary', ['a' => 'statement', 'fy' => $y]), 'back' => url('salary', ['a' => 'mine'])], false);
        break;

    case 'my_offer':
    case 'offer':
        $o = offer_get((int)input_int('id'));
        if (!$o || ($action === 'my_offer' && (int)$o['user_id'] !== (int)uid())) {
            abort(404);
        }
        if ($action === 'offer') {
            $personOr404((int)$o['user_id']);
            audit('offer', (int)$o['user_id'], $o['snap']['name'] ?? '', 'view');
        }
        render('offer/letter', ['pageTitle' => t('Offer letter'), 'offer' => $o, 'token' => null, 'canReply' => false], false);
        break;

    case 'offer_send':
        if (!salary_can_manage() || !is_post()) {
            abort(403);
        }
        $p = $personOr404(input_int('id'));
        $to = mb_strtolower(trim((string)input('send_to', '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('danger', t('Please enter a valid email address.'));
            redirect(url('salary', ['a' => 'person', 'id' => $p['id']]));
        }
        [$id, $err, $link] = offer_send((int)$p['id'], $to);
        if (!$id) {
            flash('danger', $err);
        } elseif ($err) {
            $_SESSION['offer_link'][$id] = $link;
            flash('warning', t('The offer letter could not be emailed. Copy the link below and send it to :name another way.', ['name' => $p['name']]));
        } else {
            flash('success', t('Offer letter sent to :email.', ['email' => $to]));
        }
        redirect(url('salary', ['a' => 'person', 'id' => $p['id']]));

    case 'offer_withdraw':
        if (!salary_can_manage() || !is_post()) {
            abort(403);
        }
        $o = offer_get((int)input_int('offer'));
        if (!$o || $o['status'] !== 'sent') {
            abort(404);
        }
        $p = $personOr404((int)$o['user_id']);
        update('offer_letters', ['status' => 'withdrawn'], ['id' => $o['id']]);
        audit('offer', (int)$p['id'], $p['name'], 'withdraw');
        flash('success', t('Offer letter withdrawn. The link no longer works.'));
        redirect(url('salary', ['a' => 'person', 'id' => $p['id']]));

    case 'delete':
        if (!salary_can_manage() || !is_post()) {
            abort(403);
        }
        $rev = salary_revision((int)input_int('rev'));
        if (!$rev) {
            abort(404);
        }
        $p = $personOr404((int)$rev['user_id']);
        q('DELETE FROM salary_structures WHERE id = ?', [$rev['id']]);
        audit('salary', (int)$p['id'], $p['name'] . ' — ' . $rev['effective_from'], 'delete');
        flash('success', t('Salary revision deleted.'));
        redirect(url('salary', ['a' => 'person', 'id' => $p['id']]));

    case 'components':
        if (is_post()) {
            if (!salary_can_manage()) {
                abort(403);
            }
            $errors = [];
            $codes = [];
            $clean = [];
            $balances = 0;
            foreach ((array)($_POST['comp'] ?? []) as $key => $r) {
                $code = strtoupper(trim((string)($r['code'] ?? '')));
                $name = mb_substr(trim((string)($r['name'] ?? '')), 0, 60);
                if ($code === '' && $name === '') {
                    continue;
                }
                if (!preg_match('/^[A-Z0-9_]{1,12}$/', $code)) {
                    $errors[] = t('Code ":code": use 1 to 12 letters, digits or _.', ['code' => $code]);
                    continue;
                }
                if (isset($codes[$code])) {
                    $errors[] = t('The code :code is used twice.', ['code' => $code]);
                    continue;
                }
                $codes[$code] = true;
                if ($name === '') {
                    $errors[] = t('Please give :code a name.', ['code' => $code]);
                    continue;
                }
                $kind = array_key_exists($r['kind'] ?? '', salary_kinds()) ? $r['kind'] : 'earning';
                $calc = array_key_exists($r['calc'] ?? '', salary_calcs()) ? $r['calc'] : 'fixed';
                if ($kind !== 'earning') {
                    $calc = 'fixed';   // deductions and employer benefits are a fixed monthly amount
                }
                if ($code === 'BASIC') {
                    $kind = 'earning';
                    $calc = in_array($calc, ['pct_gross', 'pct_ctc', 'fixed'], true) ? $calc : 'pct_gross';
                }
                $active = !empty($r['is_active']) || $code === 'BASIC' ? 1 : 0;
                if ($calc === 'balance' && $active) {
                    $balances++;
                }
                $rate = max(0, min($calc === 'fixed' ? 1e8 : 100, round((float)str_replace(',', '', (string)($r['rate'] ?? 0)), 2)));
                $clean[] = [
                    'id' => ctype_digit((string)$key) ? (int)$key : null, 'code' => $code, 'name' => $name, 'kind' => $kind,
                    'calc' => $calc, 'rate' => $rate,
                    'taxable' => $kind === 'earning' && !empty($r['taxable']) ? 1 : 0,
                    'in_pf_wage' => $kind === 'earning' && $calc !== 'balance' && !empty($r['in_pf_wage']) ? 1 : 0,
                    'in_esi_wage' => $kind === 'earning' && !empty($r['in_esi_wage']) ? 1 : 0,
                    'prorate' => !empty($r['prorate']) ? 1 : 0, 'is_active' => $active,
                ];
            }
            if (!isset($codes['BASIC'])) {
                $errors[] = t('The BASIC component is needed.');
            }
            if ($balances > 1) {
                $errors[] = t('Only one earning can take what is left of the gross pay.');
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                redirect(url('salary', ['a' => 'components']));
            }
            $existing = salary_components_by_id();
            $order = 0;
            foreach ($clean as $c) {
                $id = $c['id'];
                unset($c['id']);
                $c['sort_order'] = ++$order;
                if ($id && isset($existing[$id])) {
                    if ($existing[$id]['code'] === 'BASIC') {
                        $c['code'] = 'BASIC';
                    }
                    $changed = array_filter($c, fn($v, $k) => (string)$existing[$id][$k] !== (string)$v && $k !== 'sort_order', ARRAY_FILTER_USE_BOTH);
                    update('salary_components', $c + ['updated_at' => now()], ['id' => $id]);
                    if ($changed) {
                        audit('salary_component', $id, $c['code'], 'update', implode(', ', array_keys($changed)));
                    }
                } elseif (!val('SELECT 1 FROM salary_components WHERE code = ?', [$c['code']])) {
                    $id = insert('salary_components', $c + ['created_at' => now()]);
                    audit('salary_component', $id, $c['code'], 'create', $c['name']);
                }
            }
            $rate = round((float)str_replace(',', '.', (string)input('gratuity_rate', '4.81')), 2);
            // PF and CTC options are India-only; other countries do not show or change them.
            $vals = !pack_has('pf_esi') ? [] : [
                'pf_wage_capped' => input('pf_wage_capped') === '0' ? '0' : '1',
                'ctc_pf_charges' => input('ctc_pf_charges') ? '1' : '0',
                'ctc_gratuity' => input('ctc_gratuity') ? '1' : '0',
                'gratuity_rate' => (string)($rate > 0 && $rate <= 20 ? $rate : 4.81),
            ];
            $defaults = ['pf_wage_capped' => '1', 'ctc_pf_charges' => '1', 'ctc_gratuity' => '1', 'gratuity_rate' => '4.81'];
            $changed = [];
            foreach ($vals as $k => $v) {
                if ($v !== (string)setting($k, $defaults[$k])) {
                    set_setting($k, $v);
                    $changed[] = "$k = $v";
                }
            }
            if ($changed) {
                audit('settings', null, t('Salary components'), 'update', implode(', ', $changed));
            }
            flash('success', t('Salary components saved.'));
            redirect(url('salary', ['a' => 'components']));
        }
        render('salary/components', ['pageTitle' => t('Salary components'), 'components' => salary_components(), 'rules' => salary_rules()]);
        break;

    default:
        abort(404);
}
