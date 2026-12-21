<?php
/**
 * Loans and salary advances. Someone asks (or HR adds one for them), HR approves it with a repayment plan (a monthly
 * instalment from a first month; an advance is taken back in one go), marks it paid out, and each payroll then takes
 * the instalment back from the salary until it is repaid. Repayments are written when a payroll is locked. HR can change
 * the plan (for example to pause it), record money paid back directly, or write off the rest.
 * pending → approved (to be paid out) → active (being repaid) → closed; or rejected / cancelled.
 */
declare(strict_types=1);

function loan_kinds(): array
{
    return ['loan' => t('Loan'), 'advance' => t('Salary advance')];
}

function loan_statuses(): array
{
    return [
        'pending' => ['label' => t('Waiting for approval'), 'class' => 'bg-warning-subtle text-warning-emphasis'],
        'approved' => ['label' => t('To be paid out'), 'class' => 'bg-info-subtle text-info-emphasis'],
        'active' => ['label' => t('Being repaid'), 'class' => 'bg-primary-subtle text-primary-emphasis'],
        'closed' => ['label' => t('Repaid'), 'class' => 'bg-success-subtle text-success-emphasis'],
        'rejected' => ['label' => t('Rejected'), 'class' => 'bg-danger-subtle text-danger-emphasis'],
        'cancelled' => ['label' => t('Cancelled'), 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
    ];
}

function loan_repayment_kinds(): array
{
    return ['payroll' => t('From salary'), 'manual' => t('Paid back directly'), 'waiver' => t('Written off')];
}

/** HR who manage records, or payroll: approve, pay out, change plans, see everyone's loans. */
function loan_can_manage(): bool
{
    return hr_can_manage() || payroll_can_manage();
}

/** May employees ask for a loan or an advance themselves (Loans → Settings)? */
function loan_requests_on(): bool
{
    return setting('loan_requests', '1') === '1';
}

/** The most monthly instalments a loan may be spread over. */
function loan_max_installments(): int
{
    return max(1, min(120, (int)setting('loan_max_installments', '24')));
}

function loan(int $id): ?array
{
    return row('SELECT l.*, u.name, u.email, u.lang, d.name AS decided_by_name, p.name AS paid_out_by_name, c.name AS created_by_name
                FROM loans l JOIN users u ON u.id = l.user_id LEFT JOIN users d ON d.id = l.decided_by
                LEFT JOIN users p ON p.id = l.paid_out_by LEFT JOIN users c ON c.id = l.created_by WHERE l.id = ?', [$id]);
}

function loan_can_view(array $l): bool
{
    return (int)$l['user_id'] === uid() || loan_can_manage() || payroll_can_view();
}

/** HR decides, pays out and changes loans, never their own. */
function loan_can_act(array $l): bool
{
    return loan_can_manage() && (int)$l['user_id'] !== uid();
}

function loan_label(array $l): string
{
    return ($l['name'] ?? user_name((int)$l['user_id'])) . ' — ' . loan_kinds()[$l['kind']] . ' ' . fmt_money((float)$l['amount']);
}

/** Repaid so far (payroll repayments of $exceptRun left out: that payroll is being worked out again). */
function loan_repaid(int $loanId, ?int $exceptRun = null): float
{
    return (float)val('SELECT COALESCE(SUM(amount), 0) FROM loan_repayments WHERE loan_id = ? AND (payroll_run_id IS NULL OR payroll_run_id <> ?)',
        [$loanId, $exceptRun ?? 0]);
}

function loan_balance(array $l, ?int $exceptRun = null): float
{
    return max(0.0, money_round((float)$l['amount'] - loan_repaid((int)$l['id'], $exceptRun)));
}

/** The monthly instalment for an amount over n months, rounded up to the currency's unit so n instalments repay it. */
function loan_installment(float $amount, int $n): float
{
    $f = 10 ** money_decimals();
    return ceil(round($amount / max(1, $n) * $f, 6)) / $f;
}

function loan_month_valid(string $m): bool
{
    return (bool)preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $m);
}

/** Check a request or a new loan: [clean values, errors]. With $plan, also the instalments and first month HR set. */
function loan_validate(array $in, bool $plan = false): array
{
    $errors = [];
    $kind = isset(loan_kinds()[$in['kind'] ?? '']) ? (string)$in['kind'] : 'loan';
    $raw = amount_clean((string)($in['amount'] ?? ''));
    $amount = is_numeric($raw) ? money_round((float)$raw) : 0.0;
    if ($amount <= 0 || $amount > 1e9) {
        $errors[] = t('Enter an amount more than 0.');
    }
    $reason = mb_substr(trim((string)($in['reason'] ?? '')), 0, 500);
    if ($reason === '') {
        $errors[] = t('Say what it is for.');
    }
    $n = $kind === 'advance' ? 1 : (int)($in['installments'] ?? 0);
    if ($n < 1 || $n > loan_max_installments()) {
        $errors[] = t('Choose between 1 and :n monthly instalments.', ['n' => loan_max_installments()]);
    }
    $vals = ['kind' => $kind, 'amount' => $amount, 'reason' => $reason, 'installments' => max(1, $n)];
    if ($plan) {
        $start = (string)($in['start_month'] ?? '');
        if (!loan_month_valid($start)) {
            $errors[] = t('Choose the first month of repayment.');
        } elseif ($start < date('Y-m', strtotime('-1 month'))) {
            $errors[] = t('The first month of repayment cannot be in the past.');
        }
        $vals['start_month'] = $start;
    }
    return [$vals, $errors];
}

/** A request (pending), or with $plan set by HR an approved loan; HR is told about requests. */
function loan_create(int $userId, array $v): int
{
    $approved = isset($v['start_month']);
    $id = insert('loans', [
        'user_id' => $userId, 'kind' => $v['kind'], 'amount' => $v['amount'], 'currency' => currency_code(), 'reason' => $v['reason'],
        'installments' => $v['installments'], 'installment' => loan_installment($v['amount'], $v['installments']),
        'start_month' => $v['start_month'] ?? null, 'status' => $approved ? 'approved' : 'pending',
        'decided_by' => $approved ? uid() : null, 'decided_at' => $approved ? now() : null,
        'created_by' => uid(), 'created_at' => now(),
    ]);
    $l = loan($id);
    audit('loan', $id, loan_label($l), 'create', $v['reason']);
    if ($approved) {
        loan_notify_person($id);
    } else {
        loan_notify_managers($id);
    }
    return $id;
}

/** Approve with the plan (the amount may be lowered), or reject. */
function loan_approve(array $l, float $amount, int $n, string $start, ?string $note): void
{
    update('loans', ['status' => 'approved', 'amount' => $amount, 'installments' => $n, 'installment' => loan_installment($amount, $n),
        'start_month' => $start, 'decided_by' => uid(), 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now()], ['id' => $l['id']]);
    audit('loan', (int)$l['id'], loan_label(['amount' => $amount] + $l), 'approve',
        trim(t(':n × :amount from :month', ['n' => $n, 'amount' => fmt_money(loan_installment($amount, $n)), 'month' => payroll_month_label($start)]) . ($note ? '. ' . $note : '')));
    loan_notify_person((int)$l['id']);
}

function loan_reject(array $l, string $note): void
{
    update('loans', ['status' => 'rejected', 'decided_by' => uid(), 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now()], ['id' => $l['id']]);
    audit('loan', (int)$l['id'], loan_label($l), 'reject', $note);
    loan_notify_person((int)$l['id']);
}

/** The money was given: repayment starts with the plan's first month. */
function loan_pay_out(array $l, string $date, ?string $note): void
{
    update('loans', ['status' => 'active', 'paid_out_on' => $date, 'paid_out_by' => uid(), 'paid_out_note' => $note, 'updated_at' => now()], ['id' => $l['id']]);
    audit('loan', (int)$l['id'], loan_label($l), 'update', t('Paid out on :date', ['date' => fmt_date($date)]) . ($note ? ': ' . $note : ''));
    loan_notify_person((int)$l['id']);
}

function loan_cancel(array $l, ?string $note): void
{
    update('loans', ['status' => 'cancelled', 'decision_note' => $note ?? $l['decision_note'], 'updated_at' => now()], ['id' => $l['id']]);
    audit('loan', (int)$l['id'], loan_label($l), 'cancel', $note);
    if ((int)$l['user_id'] !== uid()) {
        loan_notify_person((int)$l['id']);
    }
}

/** A new instalment or first month (to pause repayment, choose a later month). */
function loan_change_plan(array $l, float $installment, string $start, ?string $note): void
{
    update('loans', ['installment' => $installment, 'start_month' => $start, 'updated_at' => now()], ['id' => $l['id']]);
    audit('loan', (int)$l['id'], loan_label($l), 'update',
        t('Plan: :amount a month from :month', ['amount' => fmt_money($installment), 'month' => payroll_month_label($start)]) . ($note ? '. ' . $note : ''));
}

/** Money paid back directly, or the rest written off. */
function loan_add_repayment(array $l, string $kind, float $amount, string $date, ?string $note): void
{
    insert('loan_repayments', ['loan_id' => $l['id'], 'kind' => $kind, 'amount' => $amount, 'paid_on' => $date, 'note' => $note,
        'created_by' => uid(), 'created_at' => now()]);
    audit('loan', (int)$l['id'], loan_label($l), 'update', loan_repayment_kinds()[$kind] . ' ' . fmt_money($amount) . ($note ? ': ' . $note : ''));
    loan_refresh((int)$l['id']);
}

/** Active while something is owed, closed once repaid. */
function loan_refresh(int $id): void
{
    $l = row('SELECT * FROM loans WHERE id = ?', [$id]);
    if (!$l || !in_array($l['status'], ['active', 'closed'], true)) {
        return;
    }
    $owed = loan_balance($l) > 0;
    if ($owed && $l['status'] === 'closed') {
        update('loans', ['status' => 'active', 'closed_at' => null, 'updated_at' => now()], ['id' => $id]);
    } elseif (!$owed && $l['status'] === 'active') {
        update('loans', ['status' => 'closed', 'closed_at' => now(), 'updated_at' => now()], ['id' => $id]);
    }
}

function loan_repayments(int $loanId): array
{
    return rows('SELECT r.*, u.name AS by_name, pr.month AS run_month FROM loan_repayments r LEFT JOIN users u ON u.id = r.created_by
                 LEFT JOIN payroll_runs pr ON pr.id = r.payroll_run_id WHERE r.loan_id = ? ORDER BY r.paid_on, r.id', [$loanId]);
}

/**
 * The months still to come: [month, instalment, balance after]. Starts with the plan's first month, or this month if
 * that has passed (the next month if this month's payroll has already taken a repayment).
 */
function loan_schedule(array $l): array
{
    if (!in_array($l['status'], ['approved', 'active'], true) || !$l['start_month']) {
        return [];
    }
    $left = loan_balance($l);
    $m = max((string)$l['start_month'], date('Y-m'));
    $taken = array_column(rows("SELECT pr.month FROM loan_repayments r JOIN payroll_runs pr ON pr.id = r.payroll_run_id WHERE r.loan_id = ?", [$l['id']]), 'month');
    $out = [];
    while ($left > 0 && count($out) < 240) {
        if (!in_array($m, $taken, true)) {
            $amt = min((float)$l['installment'], $left);
            $left = money_round($left - $amt);
            $out[] = [$m, $amt, $left];
        }
        $m = date('Y-m', strtotime($m . '-01 +1 month'));
    }
    return $out;
}

/* ---------- Payroll ---------- */

/**
 * What a payroll takes back from one person: [[loan, amount, balance after]]. Loans paid out by the month's end whose
 * plan has started, in the payroll's currency. Someone leaving in the month repays everything they still owe.
 */
function loan_due_for_run(array $run, int $userId, bool $leaving): array
{
    $end = date('Y-m-t', strtotime($run['month'] . '-01'));
    $out = [];
    foreach (rows("SELECT * FROM loans WHERE user_id = ? AND status IN ('active', 'closed') AND currency = ? AND paid_out_on <= ? AND start_month <= ?
                   ORDER BY id", [$userId, currency_code(), $end, $run['month']]) as $l) {
        $left = loan_balance($l, (int)$run['id']);
        if ($left <= 0) {
            continue;
        }
        $amt = $leaving ? $left : min((float)$l['installment'], $left);
        $out[] = [$l, $amt, money_round($left - $amt)];
    }
    return $out;
}

/** The pay line for a repayment. */
function loan_line_label(array $l, float $after): string
{
    if ($l['kind'] === 'advance') {
        return $after > 0 ? t('Salary advance repayment (:amount left)', ['amount' => fmt_money($after)]) : t('Salary advance repayment (final)');
    }
    return $after > 0 ? t('Loan repayment (:amount left)', ['amount' => fmt_money($after)]) : t('Loan repayment (final)');
}

/** When a payroll is locked: its repayments are written (replacing those of an earlier lock, if it was corrected). */
function loan_record_run(array $run): void
{
    $touched = array_map('intval', array_column(rows('SELECT loan_id FROM loan_repayments WHERE payroll_run_id = ?', [$run['id']]), 'loan_id'));
    q('DELETE FROM loan_repayments WHERE payroll_run_id = ?', [$run['id']]);
    $paidOn = date('Y-m-t', strtotime($run['month'] . '-01'));
    foreach (payroll_items((int)$run['id']) as $i) {
        foreach ($i['d']['lines'] ?? [] as $line) {
            if (!empty($line['loan']) && (float)$line['amount'] > 0) {
                insert('loan_repayments', ['loan_id' => (int)$line['loan'], 'kind' => 'payroll', 'amount' => (float)$line['amount'], 'paid_on' => $paidOn,
                    'payroll_run_id' => $run['id'], 'note' => payroll_month_label($run['month']), 'created_by' => uid(), 'created_at' => now()]);
                $touched[] = (int)$line['loan'];
            }
        }
    }
    foreach (array_unique($touched) as $id) {
        loan_refresh($id);
    }
}

/* ---------- Lists and emails ---------- */

/** For the menu badge (HR): requests to decide and approved loans to pay out. */
function loan_waiting_count(): int
{
    static $n = null;
    if ($n === null) {
        try {
            $n = loan_can_manage() ? (int)val("SELECT COUNT(*) FROM loans WHERE status IN ('pending', 'approved') AND user_id <> ?", [uid()]) : 0;
        } catch (PDOException $e) {
            $n = 0;
        }
    }
    return $n;
}

/** People told about new requests: HR who manage records or payroll, and Super Admins. */
function loan_managers(): array
{
    return rows('SELECT u.id, u.name, u.email, u.lang FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.is_active = 1 AND (u.hr_access >= ? OR r.slug = ?)', [HR_ACCESS_MANAGE, ROLE_SUPER_ADMIN]);
}

function loan_notify_managers(int $id): void
{
    $l = loan($id);
    if (!$l) {
        return;
    }
    foreach (loan_managers() as $to) {
        if ((int)$to['id'] === (int)$l['user_id']) {
            continue;
        }
        hr_request_mail($to, 'loan_request', $id, function () use ($l) {
            $p = ['name' => $l['name'], 'amount' => fmt_money((float)$l['amount'])];
            $subject = $l['kind'] === 'advance' ? t(':name asks for a salary advance of :amount', $p) : t(':name asks for a loan of :amount', $p);
            $html = '<p>' . e($subject) . ($l['kind'] === 'loan' ? ' (' . e(t(':n monthly instalments', ['n' => $l['installments']])) . ')' : '') . '.</p>'
                . '<p>' . nl2br(e($l['reason'])) . '</p>'
                . '<p><a href="' . e(app_link(['p' => 'loans', 'a' => 'view', 'id' => $l['id']])) . '">' . e(t('Approve or reject')) . '</a></p>';
            return [$subject, $html];
        });
    }
}

function loan_notify_person(int $id): void
{
    $l = loan($id);
    if (!$l || (int)$l['user_id'] === uid()) {   // never about their own action
        return;
    }
    $to = ['id' => $l['user_id'], 'name' => $l['name'], 'email' => $l['email'], 'lang' => $l['lang']];
    hr_request_mail($to, 'loan_' . $l['status'], $id, function () use ($l) {
        $p = ['amount' => fmt_money((float)$l['amount']), 'status' => loan_statuses()[$l['status']]['label']];
        $subject = $l['kind'] === 'advance' ? t('Your salary advance of :amount: :status', $p) : t('Your loan of :amount: :status', $p);
        $html = '<p>' . e($subject) . '</p>';
        if (in_array($l['status'], ['approved', 'active'], true) && $l['start_month']) {
            $html .= '<p>' . e(t('It is repaid from your salary: :amount a month from :month.',
                ['amount' => fmt_money((float)$l['installment']), 'month' => payroll_month_label($l['start_month'])])) . '</p>';
        }
        $html .= ($l['decision_note'] ? '<p>' . nl2br(e($l['decision_note'])) . '</p>' : '')
            . '<p><a href="' . e(app_link(['p' => 'loans', 'a' => 'view', 'id' => $l['id']])) . '">' . e(t('Open')) . '</a></p>';
        return [$subject, $html];
    });
}
