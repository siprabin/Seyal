<?php
/**
 * Expense claims: my claims and a new claim with its receipt, approving (the approver, anyone above the person, or HR),
 * cancelling, HR marking a claim paid, the list of everyone's (or my team's) claims with an Excel export, and the settings.
 */
declare(strict_types=1);

if (!hr_ready()) {
    abort(404);
}

/** Ids of people whose claims the user may list, or null for everyone. */
function ex_scope_ids(): ?array
{
    return expense_can_manage() || payroll_can_view() ? null : team_member_ids();
}

function ex_claim_or_404(): array
{
    $c = expense_claim((int)input('id')) ?? abort(404);
    if (!expense_can_view($c)) {
        abort(403);
    }
    return $c;
}

function ex_note(): ?string
{
    return mb_substr(trim((string)input('note', '')), 0, 500) ?: null;
}

switch ($action) {
    case 'index':
        $year = input_int('year');
        $year = $year && $year > 2000 && $year < 2100 ? $year : (int)date('Y');
        $mine = rows("SELECT c.*, r.month AS run_month FROM expense_claims c LEFT JOIN payroll_runs r ON r.id = c.payroll_run_id
                      WHERE c.user_id = ? AND YEAR(c.expense_date) = ? ORDER BY c.expense_date DESC, c.id DESC", [uid(), $year]);
        $totals = ['pending' => 0.0, 'approved' => 0.0, 'paid' => 0.0];
        foreach ($mine as $c) {
            if (isset($totals[$c['status']])) {
                $totals[$c['status']] += (float)$c['amount'];
            }
        }
        render('expenses/index', [
            'pageTitle' => t('My expenses'), 'year' => $year, 'claims' => $mine, 'totals' => $totals,
            'waiting' => expense_waiting_count(), 'approver' => leave_approver_for(uid()),
            'canList' => ex_scope_ids() === null || ex_scope_ids() !== [],
        ]);
        break;

    case 'new':
        if (is_post()) {
            $file = $_FILES['receipt'] ?? null;
            [$v, $errors] = expense_validate($_POST, $file);
            $receipt = null;
            if (!$errors && $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                [$receipt, $err] = expense_store_receipt($file);
                if ($err) {
                    $errors[] = $err;
                }
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                remember_old();
                redirect(url('expenses', ['a' => 'new']));
            }
            $id = expense_create(uid(), $v, $receipt);
            $approver = leave_approver_for(uid());
            flash('success', $approver ? t('Your claim was sent to :name.', ['name' => $approver['name']]) : t('Your claim was sent to HR.'));
            redirect(url('expenses', ['a' => 'view', 'id' => $id]));
        }
        render('expenses/new', [
            'pageTitle' => t('New expense claim'), 'categories' => expense_categories(),
            'approver' => leave_approver_for(uid()), 'receiptOver' => expense_receipt_over(),
        ]);
        break;

    case 'view':
        $c = ex_claim_or_404();
        render('expenses/view', [
            'pageTitle' => t('Expense claim'), 'c' => $c,
            'canDecide' => expense_can_decide($c), 'canCancel' => expense_can_cancel($c), 'canPay' => expense_can_mark_paid($c),
            'history' => rows("SELECT * FROM audit_log WHERE entity_type = 'expense' AND entity_id = ? ORDER BY id DESC LIMIT 20", [$c['id']]),
        ]);
        break;

    case 'receipt':
        $c = ex_claim_or_404();
        $path = expense_dir() . '/' . basename((string)$c['receipt_stored']);
        $raw = $c['receipt_stored'] && is_file($path) ? file_get_contents($path) : false;
        $data = $raw === false ? null : hr_decrypt_raw($raw);
        if ($data === null) {
            abort(404, t('The file is missing on the server.'));
        }
        if ((int)$c['user_id'] !== uid()) {
            audit('expense', (int)$c['id'], expense_label($c), 'download', $c['receipt_name']);
        }
        $mime = in_array($c['receipt_mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true) ? $c['receipt_mime'] : 'application/octet-stream';
        $name = str_replace(['"', "\r", "\n"], '', (string)$c['receipt_name']);
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen($data));
        header('Content-Disposition: ' . (input('download') ? 'attachment' : 'inline') . '; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode((string)$c['receipt_name']));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        header('Cache-Control: private, no-store');
        echo $data;
        exit;

    case 'decide':
        if (!is_post()) {
            abort(405);
        }
        $c = ex_claim_or_404();
        $back = input('back') === 'approvals' ? url('expenses', ['a' => 'approvals']) : url('expenses', ['a' => 'view', 'id' => $c['id']]);
        if ($c['status'] !== 'pending') {
            flash('warning', t('This claim was already decided.'));
            redirect($back);
        }
        if (!expense_can_decide($c)) {
            abort(403);
        }
        $note = ex_note();
        if (input('decision') === 'approve') {
            expense_decide($c, true, $note);
            flash('success', t('Claim approved.'));
        } else {
            if (!$note) {
                flash('danger', t('Please say why you are rejecting it.'));
                redirect($back);
            }
            expense_decide($c, false, $note);
            flash('success', t('Claim rejected.'));
        }
        redirect($back);

    case 'cancel':
        if (!is_post()) {
            abort(405);
        }
        $c = ex_claim_or_404();
        if (!expense_can_cancel($c)) {
            abort(403);
        }
        expense_cancel($c, ex_note());
        flash('success', t('Claim cancelled.'));
        redirect(url('expenses', ['a' => 'view', 'id' => $c['id']]));

    case 'paid':
        if (!is_post()) {
            abort(405);
        }
        $c = ex_claim_or_404();
        if (!expense_can_mark_paid($c)) {
            abort(403);
        }
        expense_mark_paid($c, ex_note());
        flash('success', t('Claim marked as paid.'));
        redirect(url('expenses', ['a' => 'view', 'id' => $c['id']]));

    case 'approvals':
        $waiting = expense_waiting();
        if (!$waiting && !team_member_ids() && !expense_can_manage()) {
            abort(403);
        }
        render('expenses/approvals', ['pageTitle' => t('Expenses to approve'), 'waiting' => $waiting]);
        break;

    case 'all':
        $ids = ex_scope_ids();
        if ($ids === []) {
            abort(403);
        }
        $f = [
            'status' => (string)input('status', 'all'), 'category' => (string)input('category', ''), 'q' => trim((string)input('q', '')),
            'month' => preg_match('/^\d{4}-\d{2}$/', (string)input('month', '')) ? (string)input('month') : '',
        ];
        $where = ['1 = 1'];
        $params = [];
        if ($ids !== null) {
            $where[] = 'c.user_id IN (' . in_list($ids) . ')';
            $params = $ids;
        }
        if ($f['month'] !== '') {
            $where[] = 'c.expense_date BETWEEN ? AND ?';
            array_push($params, $f['month'] . '-01', date('Y-m-t', strtotime($f['month'] . '-01')));
        }
        if (isset(expense_statuses()[$f['status']])) {
            $where[] = 'c.status = ?';
            $params[] = $f['status'];
        }
        if ($f['category'] !== '') {
            $where[] = 'c.category = ?';
            $params[] = $f['category'];
        }
        if ($f['q'] !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR c.description LIKE ?)';
            array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        $list = rows('SELECT c.*, u.name, e.employee_code, r.month AS run_month FROM expense_claims c JOIN users u ON u.id = c.user_id
                      LEFT JOIN hr_employment e ON e.user_id = c.user_id LEFT JOIN payroll_runs r ON r.id = c.payroll_run_id
                      WHERE ' . implode(' AND ', $where) . ' ORDER BY c.expense_date DESC, c.id DESC LIMIT 1000', $params);
        if (input('export')) {
            $statuses = expense_statuses();
            $out = [];
            foreach ($list as $c) {
                $out[] = [$c['name'], (string)$c['employee_code'], $c['expense_date'], $c['category'], $c['description'], (float)$c['amount'], $c['currency'],
                    $statuses[$c['status']]['label'] ?? $c['status'], $c['run_month'] ? payroll_month_label($c['run_month']) : '', $c['paid_at'] ? substr($c['paid_at'], 0, 10) : ''];
            }
            audit('expense', null, $f['month'] ?: t('All claims'), 'export', count($out) . ' claims');
            export_xlsx('expense-claims' . ($f['month'] ? '-' . $f['month'] : ''), t('Expense claims'),
                [t('Name'), t('Employee ID'), t('Date'), t('Category'), t('Description'), t('Amount'), t('Currency'), t('Status'), t('Payroll'), t('Paid on')], $out);
        }
        $categories = expense_categories();
        foreach (array_column($list, 'category') as $cat) {
            if (!in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }
        render('expenses/all', ['pageTitle' => t('Expense claims'), 'f' => $f, 'list' => $list, 'categories' => $categories]);
        break;

    case 'settings':
        if (!expense_can_manage()) {
            abort(403);
        }
        if (is_post()) {
            $cats = array_values(array_unique(array_filter(array_map(fn($c) => mb_substr(trim($c), 0, 60), preg_split('/\r?\n/', (string)input('expense_categories', ''))))));
            $over = amount_clean((string)input('expense_receipt_over', '0'));
            if (!$cats || count($cats) > 50) {
                flash('danger', t('Add between 1 and 50 categories, one per line.'));
                redirect(url('expenses', ['a' => 'settings']));
            }
            if ($over !== '' && (!is_numeric($over) || (float)$over < 0)) {
                flash('danger', t('Enter an amount of 0 or more.'));
                redirect(url('expenses', ['a' => 'settings']));
            }
            $vals = [
                'expense_categories' => implode("\n", $cats),
                'expense_receipt_over' => (string)money_round((float)$over),
                'expense_via_payroll' => input('expense_via_payroll') ? '1' : '0',
            ];
            save_settings($vals);
            flash('success', t('Settings saved.'));
            redirect(url('expenses', ['a' => 'settings']));
        }
        render('expenses/settings', [
            'pageTitle' => t('Expense settings'), 'categories' => expense_categories(),
            'receiptOver' => expense_receipt_over(), 'viaPayroll' => expense_via_payroll(),
        ]);
        break;

    default:
        abort(404);
}
