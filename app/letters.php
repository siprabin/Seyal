<?php
/**
 * HR letters: appointment, confirmation, promotion, salary revision, transfer, experience, relieving, employment
 * certificate, warning, and letters HR adds. Each type has an English default text in code that HR can change in
 * Letters → Templates (stored in letter_templates under the same code). HR picks a person and a type, fills in the
 * few details the type needs, checks and edits the text, and issues it: the letter is kept as an encrypted snapshot
 * with a reference number, shown to the employee under My letters (unless HR keeps it internal) and printable.
 * Offer letters are separate (app/offer.php): they are sent before joining and accepted from a link.
 */
declare(strict_types=1);

/**
 * Built-in letter types. fields: what HR fills in for this type. salary: none / optional (HR may include it) /
 * required. annexure: a salary breakdown follows the text when salary is included. exit: needs the last working
 * day. certificate: addressed to whoever reads it, not to the employee. update: what "also update their record" does.
 */
function letter_builtins(): array
{
    return [
        'appointment' => ['name' => t('Appointment letter'), 'icon' => 'bi-file-earmark-person', 'fields' => ['effective_date'], 'salary' => 'optional', 'annexure' => true],
        'confirmation' => ['name' => t('Confirmation letter'), 'icon' => 'bi-patch-check', 'fields' => ['effective_date'], 'salary' => 'none', 'update' => t('Set their confirmation date to the effective date')],
        'promotion' => ['name' => t('Promotion letter'), 'icon' => 'bi-graph-up-arrow', 'fields' => ['effective_date', 'new_designation'], 'salary' => 'optional', 'annexure' => true, 'update' => t('Change their designation now')],
        'increment' => ['name' => t('Salary revision letter'), 'icon' => 'bi-cash-stack', 'fields' => ['effective_date'], 'salary' => 'required', 'annexure' => true],
        'transfer' => ['name' => t('Transfer letter'), 'icon' => 'bi-geo-alt', 'fields' => ['effective_date', 'new_location', 'new_department'], 'salary' => 'none', 'update' => t('Change their work location and department now')],
        'experience' => ['name' => t('Experience certificate'), 'icon' => 'bi-award', 'fields' => [], 'salary' => 'none', 'exit' => true, 'certificate' => true],
        'relieving' => ['name' => t('Relieving letter'), 'icon' => 'bi-box-arrow-right', 'fields' => [], 'salary' => 'none', 'exit' => true],
        'employment' => ['name' => t('Employment certificate'), 'icon' => 'bi-building-check', 'fields' => ['addressed_to', 'subject'], 'salary' => 'optional', 'certificate' => true],
        'warning' => ['name' => t('Warning letter'), 'icon' => 'bi-exclamation-triangle', 'fields' => ['subject', 'details'], 'salary' => 'none'],
    ];
}

/** English default text of a built-in type. {placeholders}: see letter_placeholders(). */
function letter_default_body(string $code): string
{
    return [
        'appointment' => "Dear {first_name},\n\n"
            . "We are pleased to appoint you as {designation} at {company} with effect from {effective_date}.\n\n"
            . "You will be part of the {department} team and report to {manager}.\n\n"
            . "Your place of work will be {location}.\n\n"
            . "Your employment type is {employment_type}.\n\n"
            . "You will be on probation until {probation_end}. When you complete it successfully, your confirmation will be given in writing.\n\n"
            . "Your annual cost to company (CTC) will be {ctc}, as set out in the salary annexure below.\n\n"
            . "You will follow the policies and rules of the company in force from time to time, including those on working hours, leave, confidentiality and conduct.\n\n"
            . "Please sign and return a copy of this letter as your acceptance of these terms. We wish you every success with us.",
        'confirmation' => "Dear {first_name},\n\n"
            . "We are pleased to inform you that, on successful completion of your probation, your employment as {designation} at {company} is confirmed with effect from {effective_date}.\n\n"
            . "All other terms of your employment remain unchanged.\n\n"
            . "We appreciate your contribution and look forward to your continued growth with us.",
        'promotion' => "Dear {first_name},\n\n"
            . "In recognition of your performance and contribution, we are pleased to promote you to {new_designation} with effect from {effective_date}.\n\n"
            . "Your previous designation was {old_designation}.\n\n"
            . "Your revised annual cost to company (CTC) will be {ctc}, as set out in the salary annexure below.\n\n"
            . "All other terms of your employment remain unchanged.\n\n"
            . "Congratulations, and we wish you continued success in your new role.",
        'increment' => "Dear {first_name},\n\n"
            . "We are pleased to inform you that your annual cost to company (CTC) has been revised to {ctc} with effect from {effective_date}.\n\n"
            . "Your previous annual CTC was {old_ctc}.\n\n"
            . "The revised salary breakdown is given in the annexure below.\n\n"
            . "All other terms of your employment remain unchanged.\n\n"
            . "Thank you for your contribution. We look forward to your continued success.",
        'transfer' => "Dear {first_name},\n\n"
            . "We wish to inform you that, with effect from {effective_date}, your place of work will be {new_location}.\n\n"
            . "From {effective_date} you will be part of the {new_department} team.\n\n"
            . "Your designation and all other terms of your employment remain unchanged.\n\n"
            . "We wish you all the best in your new role.",
        'experience' => "To whom it may concern\n\n"
            . "This is to certify that {name} worked with {company} from {joining_date} to {exit_date}.\n\n"
            . "Employee ID: {employee_code}\n\n"
            . "At the time of leaving, {first_name} held the position of {designation} in the {department} team.\n\n"
            . "During this period we found {first_name} sincere, hardworking and a valued member of the team.\n\n"
            . "We wish {first_name} every success in the future.",
        'relieving' => "Dear {first_name},\n\n"
            . "This is to confirm that you are relieved from your duties at {company} at the close of business on {exit_date}.\n\n"
            . "You worked with us from {joining_date} to {exit_date}, and your last position was {designation}.\n\n"
            . "Your full and final settlement will be made as per company policy.\n\n"
            . "We thank you for your contribution and wish you success in the future.",
        'employment' => "{addressed_to}\n\n"
            . "This is to certify that {name} has been working with {company} since {joining_date} and currently holds the position of {designation}.\n\n"
            . "Employee ID: {employee_code}\n\n"
            . "{first_name}'s current annual cost to company (CTC) is {ctc}.\n\n"
            . "This certificate is issued at the request of the employee for {subject}.",
        'warning' => "Dear {first_name},\n\n"
            . "Subject: {subject}\n\n"
            . "{details}\n\n"
            . "This is not in line with the standards expected at {company}. You are advised to take immediate steps to correct it.\n\n"
            . "Please note that any repetition may lead to further action as per company policy.\n\n"
            . "A copy of this letter will be kept in your personnel file.",
    ][$code] ?? "Dear {first_name},\n\n{details}";
}

/** Placeholder => what it is filled with (shown in the template editor). */
function letter_placeholders(): array
{
    return [
        'name' => t('Full name'), 'first_name' => t('First name'), 'employee_code' => t('Employee ID'),
        'designation' => t('Designation'), 'department' => t('Department'), 'manager' => t('Reports to'),
        'location' => t('Work location'), 'employment_type' => t('Employment type'), 'joining_date' => t('Date of joining'),
        'probation_end' => t('Probation end date'), 'confirmation_date' => t('Confirmation date'), 'exit_date' => t('Last working day'),
        'company' => t('Company'), 'today' => t('Date of the letter'), 'effective_date' => t('Effective date'),
        'old_designation' => t('Previous designation'), 'new_designation' => t('New designation'),
        'old_location' => t('Previous work location'), 'new_location' => t('New work location'),
        'old_department' => t('Previous department'), 'new_department' => t('New department'),
        'ctc' => t('Annual CTC'), 'old_ctc' => t('Previous annual CTC'), 'monthly_gross' => t('Monthly gross'),
        'subject' => t('Subject or purpose'), 'details' => t('Details'), 'addressed_to' => t('Addressed to'),
    ];
}

/** HR's own letter types (letter_templates rows with a c_ code). */
function letter_custom_templates(bool $activeOnly = true): array
{
    return rows("SELECT * FROM letter_templates WHERE code LIKE 'c\\_%'" . ($activeOnly ? ' AND is_active = 1' : '') . ' ORDER BY name');
}

/** Every type HR can issue now: code => definition (+ name, body). Built-ins first, then HR's own. */
function letter_types(bool $activeOnly = true): array
{
    $saved = [];
    foreach (rows('SELECT code, name, body, is_active FROM letter_templates') as $r) {
        $saved[$r['code']] = $r;
    }
    $out = [];
    foreach (letter_builtins() as $code => $def) {
        $body = trim((string)($saved[$code]['body'] ?? ''));
        $out[$code] = $def + ['code' => $code, 'builtin' => true, 'changed' => $body !== '', 'active' => true,
            'body' => $body !== '' ? $body : letter_default_body($code)];
    }
    foreach (letter_custom_templates($activeOnly) as $r) {
        $out[$r['code']] = ['code' => $r['code'], 'name' => $r['name'], 'icon' => 'bi-file-earmark-text', 'builtin' => false,
            'fields' => ['effective_date', 'subject', 'details'], 'salary' => 'optional', 'annexure' => false,
            'body' => (string)$r['body'], 'active' => (bool)$r['is_active'], 'id' => (int)$r['id']];
    }
    return $out;
}

function letter_type(string $code): ?array
{
    return letter_types(false)[$code] ?? null;
}

/** Can the current user issue this type? (salary letters need salary access) */
function letter_type_allowed(array $type): bool
{
    return $type['salary'] !== 'required' || salary_can_view();
}

/* ---------- Access ---------- */

function letter_can_manage(): bool
{
    return hr_can_manage();
}

/** HR who may see letters with salary in them, the person the letter is for (when shared and not withdrawn), or HR without salary access for the rest. */
function letter_can_view(array $l): bool
{
    if ((int)$l['user_id'] === uid()) {
        return (int)$l['shared'] === 1 && $l['status'] === 'issued';
    }
    return hr_can_view() && (!(int)$l['has_salary'] || salary_can_view());
}

function letter_statuses(): array
{
    return [
        'issued' => ['label' => t('Issued'), 'class' => 'bg-success-subtle text-success-emphasis'],
        'withdrawn' => ['label' => t('Withdrawn'), 'class' => 'bg-secondary-subtle text-secondary-emphasis'],
    ];
}

/* ---------- Building a letter ---------- */

/** Reference number prefix (Letters → Templates). */
function letter_ref_prefix(): string
{
    $p = trim((string)setting('letter_ref_prefix', 'HR'));
    return $p !== '' ? $p : 'HR';
}

/** The next reference number: PREFIX/YEAR/001, counting this prefix and year. */
function letter_next_ref(string $date): string
{
    $base = letter_ref_prefix() . '/' . substr($date, 0, 4) . '/';
    $last = 0;
    foreach (rows('SELECT ref_no FROM hr_letters WHERE ref_no LIKE ?', [addcslashes($base, '%_\\') . '%']) as $r) {
        $last = max($last, (int)substr($r['ref_no'], strlen($base)));
    }
    return $base . str_pad((string)($last + 1), 3, '0', STR_PAD_LEFT);
}

/**
 * The salary part of a letter for a revision: annual CTC, the lines and calculation for the annexure.
 * Shared with offer letters.
 */
function letter_salary_snapshot(int $userId, array $rev): array
{
    $b = salary_breakdown($userId, $rev);
    $c = $b['calc'];
    $lines = [];
    foreach ($b['lines'] as $l) {
        if ((float)$l['amount'] != 0.0) {
            $lines[] = ['name' => $l['name'], 'kind' => $l['kind'], 'amount' => (float)$l['amount']];
        }
    }
    $keep = ['gross', 'pf_employee', 'pf_employer', 'eps', 'epf_employer', 'edli', 'pf_admin', 'esi_employee', 'esi_employer',
        'gratuity', 'benefits', 'pt', 'tds', 'other_deductions', 'total_deductions', 'net', 'employer_cost', 'regime',
        'custom', 'contrib_employee', 'contrib_employer', 'tax_relief', 'tax_name', 'tax_method'];
    return [
        'ctc_annual' => (float)$rev['ctc_annual'] ?: $c['employer_cost'] * 12,
        'lines' => $lines, 'calc' => array_intersect_key($c, array_flip($keep)), 'pack' => payroll_pack(),
    ];
}

/** Departments for the transfer letter. */
function letter_departments(): array
{
    return rows('SELECT id, name FROM departments ORDER BY name');
}

/** What HR typed for a type, cleaned: field => value. */
function letter_inputs(array $type, array $in): array
{
    $out = [];
    foreach ($type['fields'] as $f) {
        $v = trim((string)($in[$f] ?? ''));
        $out[$f] = match ($f) {
            'details' => mb_substr($v, 0, 4000),
            'new_department' => (string)(int)$v === $v ? $v : '',
            default => mb_substr($v, 0, 200),
        };
    }
    $out['include_salary'] = match ($type['salary']) {
        'required' => true,
        'optional' => salary_can_view() && !empty($in['include_salary']),
        default => false,
    };
    return $out;
}

/** Default inputs when the form opens. */
function letter_input_defaults(array $type, array $person): array
{
    $eff = today();
    if ($type['code'] === 'appointment' && !empty($person['joining_date'])) {
        $eff = $person['joining_date'];
    } elseif ($type['code'] === 'confirmation' && !empty($person['probation_end'])) {
        $eff = $person['probation_end'];
    }
    return ['effective_date' => $eff, 'addressed_to' => t('To whom it may concern'),
        'include_salary' => $type['salary'] !== 'none' && salary_can_view() && in_array($type['code'], ['appointment', 'promotion'], true)];
}

/**
 * Build a letter for someone: [snapshot, errors]. $body: the text HR edited (null: fill the template).
 * The snapshot has everything the printed letter shows.
 */
function letter_build(int $userId, array $type, array $in, ?string $body = null): array
{
    $p = offer_person($userId);
    if (!$p) {
        return [null, [t('Person not found.')]];
    }
    $errors = [];
    $eff = (string)($in['effective_date'] ?? '');
    if (in_array('effective_date', $type['fields'], true) && $type['builtin'] && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eff)) {
        $errors[] = t('Enter the effective date.');
    }
    if ($eff !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $eff)) {
        $eff = '';
    }
    $exit = (string)($p['exit_date'] ?? '');
    if (!empty($type['exit']) && $exit === '') {
        $errors[] = t('Set their last working day in their employee details first.');
    }
    if ($type['code'] === 'promotion' && ($in['new_designation'] ?? '') === '') {
        $errors[] = t('Enter the new designation.');
    }
    if ($type['code'] === 'transfer' && ($in['new_location'] ?? '') === '' && ($in['new_department'] ?? '') === '') {
        $errors[] = t('Enter the new work location or choose the new department.');
    }
    if ($type['code'] === 'warning' && (($in['subject'] ?? '') === '' || ($in['details'] ?? '') === '')) {
        $errors[] = t('Enter the subject and what happened.');
    }
    $newDept = '';
    if (($in['new_department'] ?? '') !== '') {
        $newDept = (string)val('SELECT name FROM departments WHERE id = ?', [(int)$in['new_department']]);
    }

    $salary = null;
    $values = ['ctc' => '', 'old_ctc' => '', 'monthly_gross' => ''];
    if (!empty($in['include_salary'])) {
        $on = $eff !== '' ? $eff : today();
        $rev = salary_current($userId, $on);
        if (!$rev && $type['code'] === 'appointment') {
            $rev = array_reverse(salary_revisions($userId))[0] ?? null;   // the first salary, if it starts after the joining date
        }
        if (!$rev) {
            $errors[] = t('There is no salary for them on :date. Add it first.', ['date' => fmt_date($on)]);
        } else {
            $salary = letter_salary_snapshot($userId, $rev);
            $values['ctc'] = fmt_money($salary['ctc_annual']);
            $values['monthly_gross'] = fmt_money((float)($salary['calc']['gross'] ?? 0));
            foreach (salary_revisions($userId) as $r) {   // newest first: the first one before this revision
                if ($r['effective_from'] < $rev['effective_from']) {
                    $values['old_ctc'] = fmt_money((float)$r['ctc_annual'] ?: salary_breakdown($userId, $r)['calc']['employer_cost'] * 12);
                    break;
                }
            }
            if ($type['code'] === 'increment' && $values['old_ctc'] === '') {
                $errors[] = t('There is no earlier salary to compare with. Add the new salary with its effective date first.');
            }
        }
    }
    if ($errors) {
        return [null, $errors];
    }

    $types = hr_fields()['employment_type']['options'] ?? [];
    $company = (string)(setting('org_legal_name', '') ?: setting('company_name', APP_NAME));
    $date = fn($d) => $d ? fmt_date((string)$d) : '';
    $values += [
        'name' => $p['name'], 'first_name' => explode(' ', trim($p['name']))[0],
        'employee_code' => (string)($p['employee_code'] ?? ''), 'designation' => (string)$p['designation'],
        'department' => (string)$p['department'], 'manager' => (string)$p['manager'],
        'location' => (string)($p['work_location'] ?? ''), 'employment_type' => (string)($types[$p['employment_type'] ?? ''] ?? ''),
        'joining_date' => $date($p['joining_date'] ?? ''), 'probation_end' => $date($p['probation_end'] ?? ''),
        'confirmation_date' => $date($p['confirmation_date'] ?? ''), 'exit_date' => $date($exit),
        'company' => $company, 'today' => fmt_date(today()), 'effective_date' => $date($eff),
        'old_designation' => (string)$p['designation'], 'new_designation' => (string)($in['new_designation'] ?? ''),
        'old_location' => (string)($p['work_location'] ?? ''), 'new_location' => (string)($in['new_location'] ?? ''),
        'old_department' => (string)$p['department'], 'new_department' => $newDept,
        'subject' => (string)($in['subject'] ?? ''), 'details' => (string)($in['details'] ?? ''),
        'addressed_to' => (string)($in['addressed_to'] ?? ''),
    ];
    if ($type['code'] === 'promotion') {
        $values['designation'] = $values['new_designation'];
    }
    $text = $body !== null ? trim(str_replace("\r\n", "\n", $body)) : offer_fill($type['body'], $values);
    if ($text === '') {
        return [null, [t('The letter has no text.')]];
    }
    $snap = [
        'title' => $type['name'], 'type' => $type['code'], 'letter' => mb_substr($text, 0, 20000),
        'certificate' => !empty($type['certificate']),
        'name' => $p['name'], 'designation' => $values['designation'], 'employee_code' => $values['employee_code'],
        'company' => $company, 'address' => (string)setting('org_address', ''),
        'signatory' => (string)setting('offer_signatory_name', ''), 'signatory_title' => (string)setting('offer_signatory_title', ''),
        'date' => today(), 'effective_date' => $eff, 'new_location' => $values['new_location'], 'new_department_id' => ($in['new_department'] ?? '') !== '' ? (int)$in['new_department'] : null,
        'annexure' => $salary && !empty($type['annexure']),
    ];
    if ($salary) {
        $snap += $salary;
    }
    return [$snap, []];
}

/**
 * Issue a letter: [id, error]. $update: also change their record (promotion, confirmation, transfer).
 * $email: tell them it is ready (only when shared).
 */
function letter_issue(int $userId, array $type, array $snap, bool $shared, bool $update, bool $email): array
{
    $p = offer_person($userId);
    $id = null;
    for ($try = 0; $try < 5 && !$id; $try++) {
        try {
            $id = insert('hr_letters', [
                'user_id' => $userId, 'type' => $type['code'], 'title' => mb_substr($snap['title'], 0, 150),
                'ref_no' => letter_next_ref($snap['date']), 'issued_on' => $snap['date'],
                'effective_date' => $snap['effective_date'] !== '' ? $snap['effective_date'] : null,
                'data' => hr_encrypt(json_encode($snap, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
                'has_salary' => isset($snap['ctc_annual']) ? 1 : 0, 'shared' => $shared ? 1 : 0,
                'status' => 'issued', 'issued_by' => uid() ?: null, 'created_at' => now(),
            ]);
        } catch (PDOException $e) {
            if ((string)$e->getCode() !== '23000') {   // only a reference number taken at the same moment is retried
                throw $e;
            }
        }
    }
    if (!$id) {
        return [null, t('Could not give the letter a reference number. Please try again.')];
    }
    $note = [];
    if ($update && !empty($type['update'])) {
        $note = letter_update_record($userId, $type['code'], $snap, $p);
    }
    audit('letter', $id, $p['name'] . ' · ' . $snap['title'], 'issue', implode('; ', array_filter([$shared ? null : t('Kept internal'), ...$note])) ?: null);
    if ($shared && $email) {
        $l = letter($id);
        hr_request_mail(['id' => $userId, 'name' => $p['name'], 'email' => $p['email'], 'lang' => $p['lang']], 'hr_letter', $id, function () use ($l) {
            $subject = t('A letter for you: :title', ['title' => $l['title']]);
            return [$subject, '<p>' . e(t(':company has issued a letter for you: :title.', ['company' => $l['snap']['company'], 'title' => $l['title']])) . '</p>'
                . '<p><a href="' . e(app_link(['p' => 'letters', 'a' => 'view', 'id' => $l['id']])) . '">' . e(t('View your letter')) . '</a></p>'
                . '<p>' . e(t('You can print it or save it as a PDF from there.')) . '</p>'];
        });
    }
    return [$id, null];
}

/** Promotion: designation. Confirmation: confirmation date. Transfer: work location and department. Returns what changed. */
function letter_update_record(int $userId, string $code, array $snap, array $p): array
{
    $done = [];
    if ($code === 'promotion' && $snap['designation'] !== '' && $snap['designation'] !== (string)$p['designation']) {
        update('users', ['designation' => mb_substr($snap['designation'], 0, 120), 'updated_at' => now()], ['id' => $userId]);
        $done[] = t('Designation') . ': ' . ($p['designation'] ?: '—') . ' → ' . $snap['designation'];
    }
    if ($code === 'confirmation' && $snap['effective_date'] !== '') {
        hr_employment_save($userId, ['confirmation_date' => $snap['effective_date']]);
        $done[] = t('Confirmation date') . ': ' . fmt_date($snap['effective_date']);
    }
    if ($code === 'transfer') {
        $loc = (string)($snap['new_location'] ?? '');
        if ($loc !== '' && $loc !== (string)($p['work_location'] ?? '')) {
            hr_employment_save($userId, ['work_location' => mb_substr($loc, 0, 100)]);
            $done[] = t('Work location') . ': ' . $loc;
        }
        if (!empty($snap['new_department_id'])) {
            update('users', ['department_id' => (int)$snap['new_department_id'], 'updated_at' => now()], ['id' => $userId]);
            $done[] = t('Department') . ': ' . (string)val('SELECT name FROM departments WHERE id = ?', [(int)$snap['new_department_id']]);
        }
    }
    return $done;
}

/* ---------- Reading ---------- */

function letter_decode(array $row): array
{
    $data = json_decode(hr_decrypt((string)$row['data']), true);
    $row['snap'] = is_array($data) ? $data : [];
    unset($row['data']);
    return $row;
}

function letter(int $id): ?array
{
    $r = row('SELECT l.*, u.name, u.email, u.lang, i.name AS issued_by_name, w.name AS withdrawn_by_name
              FROM hr_letters l JOIN users u ON u.id = l.user_id LEFT JOIN users i ON i.id = l.issued_by LEFT JOIN users w ON w.id = l.withdrawn_by
              WHERE l.id = ?', [$id]);
    return $r ? letter_decode($r) : null;
}

/** Someone's letters (no snapshot), newest first. $forSelf: only those shared with them and not withdrawn. */
function letter_list(int $userId, bool $forSelf): array
{
    return rows('SELECT l.id, l.user_id, l.type, l.title, l.ref_no, l.issued_on, l.effective_date, l.has_salary, l.shared, l.status, l.created_at, i.name AS issued_by_name
                 FROM hr_letters l LEFT JOIN users i ON i.id = l.issued_by
                 WHERE l.user_id = ?' . ($forSelf ? " AND l.shared = 1 AND l.status = 'issued'" : '') . ' ORDER BY l.issued_on DESC, l.id DESC', [$userId]);
}

function letter_withdraw(array $l, string $reason): void
{
    update('hr_letters', ['status' => 'withdrawn', 'withdrawn_at' => now(), 'withdrawn_by' => uid(), 'withdraw_reason' => mb_substr($reason, 0, 255)], ['id' => $l['id']]);
    audit('letter', (int)$l['id'], $l['name'] . ' · ' . $l['title'], 'withdraw', $reason);
}

/** Does this person have any letter they can open (for the menu)? */
function letter_has_own(int $userId): bool
{
    return (bool)val("SELECT 1 FROM hr_letters WHERE user_id = ? AND shared = 1 AND status = 'issued' LIMIT 1", [$userId])
        || (bool)val('SELECT 1 FROM offer_letters WHERE user_id = ? LIMIT 1', [$userId]);
}
