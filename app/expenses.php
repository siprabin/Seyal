<?php
/**
 * Expense claims: someone claims back money spent for work, with a receipt. Their approver (the person they report to, or
 * their department head) or HR approves or rejects it. Approved claims are paid in the next payroll as a reimbursement that
 * is not taxed (Settings on the Expenses page), or HR marks them paid directly. Receipts are stored encrypted.
 * pending → approved → paid; or rejected / cancelled.
 */
declare(strict_types=1);

const EXPENSE_RECEIPT_MAX_MB = 5;

function expense_statuses(): array
{
    return [
        'pending' => ['label' => t('Waiting for approval'), 'class' => 'bg-warning-subtle text-warning-emphasis'],
        'approved' => ['label' => t('Approved'), 'class' => 'bg-info-subtle text-info-emphasis'],
        'paid' => ['label' => t('Paid'), 'class' => 'bg-success-subtle text-success-emphasis'],
        'rejected' => ['label' => t('Rejected'), 'class' => 'bg-danger-subtle text-danger-emphasis'],
        'cancelled' => ['label' => t('Cancelled'), 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
    ];
}

function expense_status_badge(string $status): string
{
    $s = expense_statuses()[$status] ?? ['label' => $status, 'class' => 'bg-secondary'];
    return '<span class="badge ' . $s['class'] . '">' . e($s['label']) . '</span>';
}

/** The categories people choose from (Expenses → Settings), one per line. */
function expense_categories(): array
{
    $set = trim((string)setting('expense_categories', ''));
    $list = $set !== '' ? preg_split('/\r?\n/', $set)
        : [t('Travel'), t('Accommodation'), t('Meals'), t('Fuel and mileage'), t('Phone and internet'), t('Office supplies'), t('Training'), t('Other')];
    return array_values(array_unique(array_filter(array_map(fn($c) => mb_substr(trim($c), 0, 60), $list))));
}

/** Claims above this amount need a receipt (0: every claim). */
function expense_receipt_over(): float
{
    return max(0.0, (float)setting('expense_receipt_over', '0'));
}

/** Are approved claims paid through payroll? (Otherwise HR marks them paid.) */
function expense_via_payroll(): bool
{
    return setting('expense_via_payroll', '1') === '1';
}

/** HR who manage records, or payroll: see every claim, mark claims paid, change the settings. */
function expense_can_manage(): bool
{
    return hr_can_manage() || payroll_can_manage();
}

function expense_dir(): string
{
    return APP_ROOT . '/uploads/expenses';
}

function expense_claim(int $id): ?array
{
    return row('SELECT c.*, u.name, u.email, u.lang, a.name AS approver_name, d.name AS decided_by_name, pb.name AS paid_by_name, r.month AS run_month
                FROM expense_claims c JOIN users u ON u.id = c.user_id
                LEFT JOIN users a ON a.id = c.approver_id LEFT JOIN users d ON d.id = c.decided_by LEFT JOIN users pb ON pb.id = c.paid_by
                LEFT JOIN payroll_runs r ON r.id = c.payroll_run_id
                WHERE c.id = ?', [$id]);
}

function expense_can_view(array $c): bool
{
    return (int)$c['user_id'] === uid() || expense_can_manage() || can_decide_for((int)$c['user_id']);
}

/** Approve or reject: the approver, anyone above the person, or HR; never the person themself. */
function expense_can_decide(array $c): bool
{
    return $c['status'] === 'pending' && (expense_can_manage() ? (int)$c['user_id'] !== uid() : can_decide_for((int)$c['user_id']));
}

/** The person cancels while it waits; HR can also cancel an approved claim that no locked payroll has paid. */
function expense_can_cancel(array $c): bool
{
    if ($c['status'] === 'pending') {
        return (int)$c['user_id'] === uid() || expense_can_manage();
    }
    return $c['status'] === 'approved' && expense_can_manage() && !expense_run_locked($c);
}

/** HR marks an approved claim paid directly (bank transfer, cash) unless an approved payroll pays it. */
function expense_can_mark_paid(array $c): bool
{
    return $c['status'] === 'approved' && expense_can_manage() && !expense_run_locked($c);
}

function expense_run_locked(array $c): bool
{
    return $c['payroll_run_id'] && val("SELECT 1 FROM payroll_runs WHERE id = ? AND status <> 'draft'", [$c['payroll_run_id']]);
}

/** Check a new claim: [clean values, errors]. $file: the uploaded receipt ($_FILES entry) or null. */
function expense_validate(array $in, ?array $file): array
{
    $errors = [];
    $date = (string)($in['expense_date'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        $errors[] = t('Choose the date of the expense.');
    } elseif ($date > today()) {
        $errors[] = t('The expense date cannot be in the future.');
    } elseif ($date < date('Y-m-d', strtotime('-1 year'))) {
        $errors[] = t('Expenses older than a year cannot be claimed.');
    }
    $category = trim((string)($in['category'] ?? ''));
    if (!in_array($category, expense_categories(), true)) {
        $errors[] = t('Choose a category.');
    }
    $description = mb_substr(trim((string)($in['description'] ?? '')), 0, 500);
    if ($description === '') {
        $errors[] = t('Say what the expense was for.');
    }
    $raw = amount_clean((string)($in['amount'] ?? ''));
    $amount = is_numeric($raw) ? money_round((float)$raw) : 0.0;
    if ($amount <= 0 || $amount > 1e8) {
        $errors[] = t('Enter an amount more than 0.');
    }
    $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasFile && $amount > expense_receipt_over()) {
        $errors[] = expense_receipt_over() > 0
            ? t('Attach the receipt: it is needed for claims over :amount.', ['amount' => fmt_money(expense_receipt_over())])
            : t('Attach the receipt.');
    }
    return [['expense_date' => $date, 'category' => $category, 'description' => $description, 'amount' => $amount], $errors];
}

/**
 * Check and store an uploaded receipt (PDF or picture, encrypted). [stored name, original name, mime] or [null, error].
 */
function expense_store_receipt(array $f): array
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > EXPENSE_RECEIPT_MAX_MB * 1024 * 1024) {
        return [null, t('File is too large. The limit is :n MB.', ['n' => EXPENSE_RECEIPT_MAX_MB])];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return [null, t('Upload failed. Please try again.')];
    }
    $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $original = mb_substr(basename(str_replace('\\', '/', (string)$f['name'])), 0, 200);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $mime = function_exists('mime_content_type') ? (string)mime_content_type($f['tmp_name']) : ($allowed[$ext] ?? '');
    if (!isset($allowed[$ext]) || $mime !== $allowed[$ext]) {
        return [null, t('Only PDF, JPG, PNG or WEBP files are allowed.')];
    }
    $dir = expense_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $stored = bin2hex(random_bytes(16)) . '.enc';
    $data = file_get_contents($f['tmp_name']);
    if ($data === false || !is_dir($dir) || file_put_contents($dir . '/' . $stored, hr_encrypt_raw($data)) === false) {
        return [null, t('Could not save the file. Check that the uploads folder is writable.')];
    }
    return [[$stored, $original, $mime], null];
}

/** Create a claim (waiting for approval) and tell the approver. */
function expense_create(int $userId, array $v, ?array $receipt): int
{
    $approver = leave_approver_for($userId);
    $id = insert('expense_claims', $v + [
        'user_id' => $userId, 'currency' => currency_code(), 'status' => 'pending', 'approver_id' => $approver['id'] ?? null,
        'receipt_stored' => $receipt[0] ?? null, 'receipt_name' => $receipt[1] ?? null, 'receipt_mime' => $receipt[2] ?? null,
        'created_by' => uid(), 'created_at' => now(),
    ]);
    audit('expense', $id, user_name($userId) . ' — ' . $v['category'] . ' ' . fmt_money($v['amount']), 'create', $v['description']);
    expense_notify_approver($id);
    return $id;
}

function expense_label(array $c): string
{
    return $c['name'] . ' — ' . $c['category'] . ' ' . fmt_money((float)$c['amount']);
}

function expense_decide(array $c, bool $approve, ?string $note): void
{
    update('expense_claims', ['status' => $approve ? 'approved' : 'rejected', 'decided_by' => uid(), 'decided_at' => now(),
        'decision_note' => $note, 'updated_at' => now()], ['id' => $c['id']]);
    audit('expense', (int)$c['id'], expense_label($c), $approve ? 'approve' : 'reject', $note);
    expense_notify_decision((int)$c['id']);
}

/** Cancel; a claim already in a draft payroll leaves it (that person's pay is worked out again). */
function expense_cancel(array $c, ?string $note): void
{
    update('expense_claims', ['status' => 'cancelled', 'payroll_run_id' => null, 'decision_note' => $note ?? $c['decision_note'], 'updated_at' => now()], ['id' => $c['id']]);
    audit('expense', (int)$c['id'], expense_label($c), 'cancel', $note);
    expense_leave_run($c);
    if ((int)$c['user_id'] !== uid()) {
        expense_notify_decision((int)$c['id']);
    }
}

/** Paid outside payroll: a draft payroll that had taken it leaves it out. */
function expense_mark_paid(array $c, ?string $note): void
{
    update('expense_claims', ['status' => 'paid', 'payroll_run_id' => null, 'paid_by' => uid(), 'paid_at' => now(), 'paid_note' => $note, 'updated_at' => now()], ['id' => $c['id']]);
    audit('expense', (int)$c['id'], expense_label($c), 'update', t('Paid') . ($note ? ': ' . $note : ''));
    expense_leave_run($c);
    expense_notify_decision((int)$c['id']);
}

/** After a claim left the draft payroll that had taken it: that person's pay is worked out again without it. */
function expense_leave_run(array $c): void
{
    if (!$c['payroll_run_id'] || !($run = payroll_run((int)$c['payroll_run_id'])) || $run['status'] !== 'draft') {
        return;
    }
    $item = row('SELECT id FROM payroll_items WHERE run_id = ? AND user_id = ?', [$run['id'], $c['user_id']]);
    if ($item) {
        $item = payroll_item((int)$item['id']);
        payroll_recalculate_item($run, $item, ['adjustments' => $item['d']['adjustments'] ?? [], 'tds_override' => $item['d']['tds_override'] ?? null]);
    }
}

/* ---------- Payroll ---------- */

/**
 * Before a payroll is worked out: approved claims not yet paid or taken by another payroll go into this one, for the people
 * paid in it (claims in a currency other than the payroll's are left for HR to pay directly).
 */
function expense_reserve_for_run(array $run, array $userIds): void
{
    if (!expense_via_payroll() || !$userIds || $run['status'] !== 'draft') {
        return;
    }
    q("UPDATE expense_claims SET payroll_run_id = ?, updated_at = ? WHERE status = 'approved' AND payroll_run_id IS NULL AND currency = ?
       AND decided_at <= ? AND user_id IN (" . in_list($userIds) . ')',
        array_merge([$run['id'], now(), currency_code(), date('Y-m-t 23:59:59', strtotime($run['month'] . '-01'))], array_map('intval', $userIds)));
}

/** Claims a payroll pays one person: [id, category, description, amount]. */
function expense_claims_for_run(int $runId, int $userId): array
{
    return rows("SELECT id, category, description, amount FROM expense_claims WHERE payroll_run_id = ? AND user_id = ? AND status IN ('approved', 'paid')
                 ORDER BY expense_date, id", [$runId, $userId]);
}

/** When a payroll is locked its claims are paid. */
function expense_paid_by_run(array $run): void
{
    q("UPDATE expense_claims SET status = 'paid', paid_at = ?, updated_at = ? WHERE payroll_run_id = ? AND status = 'approved'", [now(), now(), $run['id']]);
}

/** Approved claims a draft payroll does not include yet (approved after it was worked out). */
function expense_waiting_for_run(array $run): int
{
    if (!expense_via_payroll() || $run['status'] !== 'draft') {
        return 0;
    }
    return (int)val("SELECT COUNT(*) FROM expense_claims c JOIN payroll_items i ON i.user_id = c.user_id AND i.run_id = ?
                     WHERE c.status = 'approved' AND c.payroll_run_id IS NULL AND c.currency = ? AND c.decided_at <= ?",
        [$run['id'], currency_code(), date('Y-m-t 23:59:59', strtotime($run['month'] . '-01'))]);
}

/* ---------- Lists ---------- */

/** Claims waiting for the current user's decision (HR: all of them). */
function expense_waiting(): array
{
    $sql = "SELECT c.*, u.name FROM expense_claims c JOIN users u ON u.id = c.user_id WHERE c.status = 'pending' AND c.user_id <> ?";
    if (expense_can_manage()) {
        return rows($sql . ' ORDER BY c.created_at', [uid()]);
    }
    $team = team_member_ids();
    if (!$team) {
        return [];
    }
    return rows($sql . ' AND c.user_id IN (' . in_list($team) . ') ORDER BY c.created_at', array_merge([uid()], $team));
}

/** Menu badge: claims waiting for me. */
function expense_waiting_count(): int
{
    static $n = null;
    if ($n === null) {
        try {
            $n = count(expense_waiting());
        } catch (PDOException $e) {
            $n = 0;
        }
    }
    return $n;
}

/* ---------- Emails ---------- */

function expense_notify_approver(int $id): void
{
    $c = expense_claim($id);
    if (!$c || !$c['approver_id']) {
        return;
    }
    $to = row('SELECT id, name, email, lang FROM users WHERE id = ? AND is_active = 1', [$c['approver_id']]);
    if (!$to) {
        return;
    }
    hr_request_mail($to, 'expense_request', $id, function () use ($c) {
        $subject = t(':name claims :amount for :category', ['name' => $c['name'], 'amount' => fmt_money((float)$c['amount']), 'category' => $c['category']]);
        $html = '<p>' . e($subject) . ' (' . e(fmt_date($c['expense_date'])) . ').</p><p>' . nl2br(e($c['description'])) . '</p>'
            . '<p><a href="' . e(app_link(['p' => 'expenses', 'a' => 'view', 'id' => $c['id']])) . '">' . e(t('Approve or reject')) . '</a></p>';
        return [$subject, $html];
    });
}

function expense_notify_decision(int $id): void
{
    $c = expense_claim($id);
    if (!$c) {
        return;
    }
    $to = ['id' => $c['user_id'], 'name' => $c['name'], 'email' => $c['email'], 'lang' => $c['lang']];
    hr_request_mail($to, 'expense_' . $c['status'], $id, function () use ($c) {
        $subject = t('Your expense claim of :amount for :category: :status', ['amount' => fmt_money((float)$c['amount']), 'category' => $c['category'],
            'status' => expense_statuses()[$c['status']]['label']]);
        $html = '<p>' . e($subject) . '</p>'
            . ($c['status'] === 'approved' && expense_via_payroll() ? '<p>' . e(t('It will be paid with your next salary.')) . '</p>' : '')
            . ($c['decision_note'] ? '<p>' . nl2br(e($c['decision_note'])) . '</p>' : '')
            . '<p><a href="' . e(app_link(['p' => 'expenses', 'a' => 'view', 'id' => $c['id']])) . '">' . e(t('Open the claim')) . '</a></p>';
        return [$subject, $html];
    });
}
