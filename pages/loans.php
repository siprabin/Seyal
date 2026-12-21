<?php
/**
 * Loans and salary advances: my loans and a request, HR adding one for someone, approving with a repayment plan, paying
 * out, changing the plan, money paid back directly or written off, the list of everyone's loans (Excel) and the settings.
 */
declare(strict_types=1);

if (!hr_ready()) {
    abort(404);
}

function ln_or_404(): array
{
    $l = loan((int)input('id')) ?? abort(404);
    if (!loan_can_view($l)) {
        abort(403);
    }
    return $l;
}

function ln_act_or_403(array $l): void
{
    if (!is_post()) {
        abort(405);
    }
    if (!loan_can_act($l)) {
        abort(403);
    }
}

function ln_note(): ?string
{
    return mb_substr(trim((string)input('note', '')), 0, 255) ?: null;
}

function ln_back(array $l): string
{
    return url('loans', ['a' => 'view', 'id' => $l['id']]);
}

/** A typed amount: [amount, error]. */
function ln_amount(string $key, bool $zeroOk = false): array
{
    $raw = amount_clean((string)input($key, ''));
    $v = is_numeric($raw) ? money_round((float)$raw) : -1.0;
    return $v > 0 || ($zeroOk && $v == 0.0) ? [$v, null] : [0.0, t('Enter an amount more than 0.')];
}

/** People HR may add a loan for: those payroll pays (as payroll_month_people()), still working, except themself. */
function ln_people(): array
{
    return rows("SELECT u.id, u.name, e.employee_code FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN hr_employment e ON e.user_id = u.id
                 WHERE u.is_active = 1 AND r.slug NOT IN ('client', 'super_admin') AND (e.on_payroll IS NULL OR e.on_payroll = 1)
                   AND (e.exit_date IS NULL OR e.exit_date >= ?) AND u.id <> ? ORDER BY u.name", [today(), uid()]);
}

switch ($action) {
    case 'index':
        $mine = rows('SELECT * FROM loans WHERE user_id = ? ORDER BY created_at DESC, id DESC', [uid()]);
        foreach ($mine as &$l) {
            $l['balance'] = in_array($l['status'], ['active', 'closed'], true) ? loan_balance($l) : null;
        }
        unset($l);
        render('loans/index', ['pageTitle' => t('My loans'), 'loans' => $mine, 'waiting' => loan_waiting_count()]);
        break;

    case 'new':
        $forOther = loan_can_manage() && (input('for') === 'other' || (is_post() && (int)input('user_id') !== uid()));
        if (!$forOther && !loan_requests_on()) {
            abort(403);
        }
        if (is_post()) {
            $userId = $forOther ? (int)input('user_id') : uid();
            [$v, $errors] = loan_validate($_POST, $forOther);
            if ($forOther && !in_array($userId, array_map('intval', array_column(ln_people(), 'id')), true)) {
                $errors[] = t('Choose the person.');
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                remember_old();
                redirect(url('loans', ['a' => 'new'] + ($forOther ? ['for' => 'other'] : [])));
            }
            $id = loan_create($userId, $v);
            if ($forOther && input('paid_out')) {
                loan_pay_out(loan($id), today(), null);
            }
            flash('success', $forOther ? t('Loan added.') : t('Your request was sent to HR.'));
            redirect(url('loans', ['a' => 'view', 'id' => $id]));
        }
        render('loans/new', [
            'pageTitle' => $forOther ? t('Add a loan or advance') : t('Ask for a loan or advance'),
            'forOther' => $forOther, 'people' => $forOther ? ln_people() : [], 'maxN' => loan_max_installments(),
        ]);
        break;

    case 'view':
        $l = ln_or_404();
        render('loans/view', [
            'pageTitle' => loan_kinds()[$l['kind']], 'l' => $l, 'canAct' => loan_can_act($l),
            'balance' => loan_balance($l), 'repayments' => loan_repayments((int)$l['id']), 'schedule' => loan_schedule($l),
            'inDraft' => rows("SELECT r.month, i.id FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id WHERE r.status <> 'locked' AND i.user_id = ?", [$l['user_id']]),
            'history' => rows("SELECT * FROM audit_log WHERE entity_type = 'loan' AND entity_id = ? ORDER BY id DESC LIMIT 30", [$l['id']]),
            'maxN' => loan_max_installments(),
        ]);
        break;

    case 'decide':
        $l = ln_or_404();
        ln_act_or_403($l);
        if ($l['status'] !== 'pending') {
            flash('warning', t('This request was already decided.'));
            redirect(ln_back($l));
        }
        $note = ln_note();
        if (input('decision') === 'approve') {
            [$amount, $err] = ln_amount('amount');
            $n = $l['kind'] === 'advance' ? 1 : (int)input('installments');
            $start = (string)input('start_month', '');
            $errors = array_filter([$err,
                $n < 1 || $n > loan_max_installments() ? t('Choose between 1 and :n monthly instalments.', ['n' => loan_max_installments()]) : null,
                !loan_month_valid($start) ? t('Choose the first month of repayment.') : null]);
            if ($errors) {
                foreach ($errors as $e) {
                    flash('danger', $e);
                }
                redirect(ln_back($l));
            }
            loan_approve($l, $amount, $n, $start, $note);
            flash('success', t('Approved. Mark it paid out when the money is given.'));
        } else {
            if (!$note) {
                flash('danger', t('Please say why you are rejecting it.'));
                redirect(ln_back($l));
            }
            loan_reject($l, $note);
            flash('success', t('Request rejected.'));
        }
        redirect(ln_back($l));

    case 'payout':
        $l = ln_or_404();
        ln_act_or_403($l);
        $date = input_date('paid_out_on');
        if ($l['status'] !== 'approved' || !$date || $date > today()) {
            flash('danger', t('Choose the date it was paid out (today or earlier).'));
            redirect(ln_back($l));
        }
        loan_pay_out($l, $date, ln_note());
        flash('success', t('Marked as paid out. Repayment from the salary starts in :month.', ['month' => payroll_month_label($l['start_month'])]));
        redirect(ln_back($l));

    case 'plan':
        $l = ln_or_404();
        ln_act_or_403($l);
        if (!in_array($l['status'], ['approved', 'active'], true)) {
            abort(403);
        }
        [$inst, $err] = ln_amount('installment');
        $start = (string)input('start_month', '');
        if ($err || !loan_month_valid($start)) {
            flash('danger', $err ?? t('Choose the first month of repayment.'));
            redirect(ln_back($l));
        }
        loan_change_plan($l, $inst, $start, ln_note());
        flash('success', t('Repayment plan changed. Work out any draft payroll again to use it.'));
        redirect(ln_back($l));

    case 'repay':
        $l = ln_or_404();
        ln_act_or_403($l);
        $kind = input('kind') === 'waiver' ? 'waiver' : 'manual';
        $left = loan_balance($l);
        if ($l['status'] !== 'active' || $left <= 0) {
            abort(403);
        }
        if ($kind === 'waiver') {
            $amount = $left;
            $note = ln_note();
            if (!$note) {
                flash('danger', t('Please say why the rest is written off.'));
                redirect(ln_back($l));
            }
        } else {
            [$amount, $err] = ln_amount('amount');
            if ($err || $amount > $left) {
                flash('danger', $err ?? t('That is more than what is still owed (:amount).', ['amount' => fmt_money($left)]));
                redirect(ln_back($l));
            }
            $note = ln_note();
        }
        $date = input_date('paid_on') ?? today();
        loan_add_repayment($l, $kind, $amount, min($date, today()), $note);
        flash('success', $kind === 'waiver' ? t('The rest is written off.') : t('Repayment recorded.'));
        redirect(ln_back($l));

    case 'cancel':
        $l = ln_or_404();
        if (!is_post()) {
            abort(405);
        }
        $own = (int)$l['user_id'] === uid() && $l['status'] === 'pending';
        if (!$own && !(loan_can_act($l) && in_array($l['status'], ['pending', 'approved'], true))) {
            abort(403);
        }
        loan_cancel($l, ln_note());
        flash('success', t('Cancelled.'));
        redirect(ln_back($l));

    case 'all':
        if (!loan_can_manage() && !payroll_can_view()) {
            abort(403);
        }
        $f = ['status' => (string)input('status', 'open'), 'kind' => (string)input('kind', ''), 'q' => trim((string)input('q', ''))];
        $where = ['1 = 1'];
        $params = [];
        if ($f['status'] === 'open') {
            $where[] = "l.status IN ('pending', 'approved', 'active')";
        } elseif (isset(loan_statuses()[$f['status']])) {
            $where[] = 'l.status = ?';
            $params[] = $f['status'];
        }
        if (isset(loan_kinds()[$f['kind']])) {
            $where[] = 'l.kind = ?';
            $params[] = $f['kind'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR e.employee_code LIKE ?)';
            array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $list = rows('SELECT l.*, u.name, e.employee_code FROM loans l JOIN users u ON u.id = l.user_id LEFT JOIN hr_employment e ON e.user_id = l.user_id
                      WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(l.status, "pending", "approved", "active", "closed", "rejected", "cancelled"), l.created_at DESC LIMIT 1000', $params);
        foreach ($list as &$l) {
            $l['balance'] = in_array($l['status'], ['active', 'closed'], true) ? loan_balance($l) : null;
        }
        unset($l);
        if (input('export')) {
            $st = loan_statuses();
            $out = [];
            foreach ($list as $l) {
                $out[] = [$l['name'], (string)$l['employee_code'], loan_kinds()[$l['kind']], substr($l['created_at'], 0, 10), (float)$l['amount'], $l['currency'],
                    (int)$l['installments'], (float)$l['installment'], $l['start_month'] ? payroll_month_label($l['start_month']) : '', (string)$l['paid_out_on'],
                    $l['balance'] ?? '', $st[$l['status']]['label'] ?? $l['status'], $l['reason']];
            }
            audit('loan', null, t('Loans and advances'), 'export', count($out) . ' loans');
            export_xlsx('loans', t('Loans and advances'), [t('Name'), t('Employee ID'), t('Type'), t('Asked on'), t('Amount'), t('Currency'), t('Instalments'),
                t('Monthly instalment'), t('First month'), t('Paid out on'), t('Still owed'), t('Status'), t('Reason')], $out);
        }
        $owed = array_sum(array_map(fn($l) => $l['status'] === 'active' ? (float)$l['balance'] : 0, $list));
        render('loans/all', ['pageTitle' => t('Loans and advances'), 'f' => $f, 'list' => $list, 'owed' => $owed]);
        break;

    case 'settings':
        if (!loan_can_manage()) {
            abort(403);
        }
        if (is_post()) {
            $n = (int)input('loan_max_installments', 24);
            if ($n < 1 || $n > 120) {
                flash('danger', t('Choose between 1 and :n monthly instalments.', ['n' => 120]));
                redirect(url('loans', ['a' => 'settings']));
            }
            save_settings(['loan_requests' => input('loan_requests') ? '1' : '0', 'loan_max_installments' => (string)$n]);
            flash('success', t('Settings saved.'));
            redirect(url('loans', ['a' => 'settings']));
        }
        render('loans/settings', ['pageTitle' => t('Loan settings'), 'requestsOn' => loan_requests_on(), 'maxN' => loan_max_installments()]);
        break;

    default:
        abort(404);
}
