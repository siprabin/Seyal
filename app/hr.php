<?php
/**
 * Employee HR details: personal, ID, bank, emergency and employment information.
 *
 * - Employees fill in their own details ("My details") and send them to HR.
 * - People with "hr.view" see everyone's details; "hr.manage" also edits, verifies, locks and exports.
 * - A person's managers (anyone above them in "Reports to") see only blood group and emergency contacts.
 * - Every value and every uploaded document is encrypted with AES-256-GCM using a key derived
 *   from app_key in config.php. Losing app_key means losing this data, so back up config.php.
 * - The audit log records which fields changed, never the values.
 */
declare(strict_types=1);

const HR_DOC_MAX_MB = 5;
const HR_REVEAL_SECONDS = 300;

/** Section key => [title, icon]. */
function hr_groups(): array
{
    return [
        'personal'   => [t('Personal details'), 'bi-person-vcard'],
        'contact'    => [t('Contact and address'), 'bi-house'],
        'emergency'  => [t('Emergency contacts'), 'bi-heart-pulse'],
        'ids'        => [t('ID and statutory numbers'), 'bi-card-heading'],
        'bank'       => [t('Bank account (for salary)'), 'bi-bank'],
        'education'  => [t('Education and experience'), 'bi-mortarboard'],
        'nominee'    => [t('Nominee'), 'bi-people'],
        'employment' => [t('Employment (filled by HR)'), 'bi-briefcase'],
        'hr'         => [t('HR notes (not shown to the employee)'), 'bi-lock'],
    ];
}

/**
 * Field key => definition.
 *   group, label, type (text|email|tel|date|select|textarea|number), max, options (select),
 *   required (needed before sending to HR), sensitive (masked, "show full numbers" needed),
 *   hr_only (the employee sees it but cannot edit), private (hidden from the employee),
 *   emergency (also visible to the person's managers), check (validation rule), col (Bootstrap width),
 *   country ('IN': India only, 'intl': every other country).
 * Only the fields for the company's country are returned, unless $all.
 */
function hr_fields(bool $all = false): array
{
    $fields = hr_field_list();
    if ($all) {
        return $fields;
    }
    $country = company_country();
    $india = $country === 'IN';
    // 'country': 'IN' (India only), 'intl' (every other country) or a list of countries.
    $fields = array_filter($fields, fn($f) => !isset($f['country'])
        || (is_array($f['country']) ? in_array($country, $f['country'], true) : ($f['country'] === 'IN') === $india));
    if (!$india) {
        // Account numbers outside India can have letters and run longer; the IBAN may be all there is.
        $fields['bank_account'] = ['max' => 34, 'required' => false, 'check' => 'account_intl'] + $fields['bank_account'];
    }
    return $fields;
}

/** Why someone left (Saudi end-of-service gratuity is reduced on resignation). */
function hr_exit_reasons(): array
{
    return ['resigned' => t('Resigned'), 'terminated' => t('Ended by the company'), 'contract_end' => t('Contract ended'),
        'retired' => t('Retired'), 'other' => t('Other')];
}

/** Every employee field, for all countries (see hr_fields()). */
function hr_field_list(): array
{
    $blood = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    return [
        'full_name'      => ['group' => 'personal', 'label' => t('Full name (as in official records)'), 'max' => 150, 'required' => true],
        'dob'            => ['group' => 'personal', 'label' => t('Date of birth'), 'type' => 'date', 'required' => true],
        'gender'         => ['group' => 'personal', 'label' => t('Gender'), 'type' => 'select', 'required' => true, 'options' => [
            'female' => t('Female'), 'male' => t('Male'), 'other' => t('Other'), 'undisclosed' => t('Prefer not to say')]],
        'blood_group'    => ['group' => 'personal', 'label' => t('Blood group'), 'type' => 'select', 'required' => true, 'emergency' => true,
            'options' => array_combine($blood, $blood)],
        'marital_status' => ['group' => 'personal', 'label' => t('Marital status'), 'type' => 'select', 'options' => [
            'single' => t('Single'), 'married' => t('Married'), 'divorced' => t('Divorced'), 'widowed' => t('Widowed')]],
        'father_name'    => ['group' => 'personal', 'label' => t("Father's name"), 'max' => 150],
        'spouse_name'    => ['group' => 'personal', 'label' => t('Spouse name'), 'max' => 150],
        'nationality'    => ['group' => 'personal', 'label' => t('Nationality'), 'max' => 60],
        'medical_notes'  => ['group' => 'personal', 'label' => t('Medical conditions or allergies (optional)'), 'type' => 'textarea', 'max' => 500, 'col' => 12],

        'personal_email' => ['group' => 'contact', 'label' => t('Personal email'), 'type' => 'email', 'max' => 190, 'required' => true, 'check' => 'email'],
        'alt_phone'      => ['group' => 'contact', 'label' => t('Alternate phone'), 'type' => 'tel', 'max' => 20, 'check' => 'phone'],
        'current_address'   => ['group' => 'contact', 'label' => t('Current address'), 'type' => 'textarea', 'max' => 500, 'required' => true],
        'permanent_address' => ['group' => 'contact', 'label' => t('Permanent address'), 'type' => 'textarea', 'max' => 500, 'required' => true],

        'emergency_name'      => ['group' => 'emergency', 'label' => t('Emergency contact name'), 'max' => 150, 'required' => true, 'emergency' => true],
        'emergency_relation'  => ['group' => 'emergency', 'label' => t('Relationship'), 'max' => 60, 'required' => true, 'emergency' => true],
        'emergency_phone'     => ['group' => 'emergency', 'label' => t('Emergency contact phone'), 'type' => 'tel', 'max' => 20, 'required' => true, 'check' => 'phone', 'emergency' => true],
        'emergency2_name'     => ['group' => 'emergency', 'label' => t('Second emergency contact name'), 'max' => 150, 'emergency' => true],
        'emergency2_relation' => ['group' => 'emergency', 'label' => t('Second contact relationship'), 'max' => 60, 'emergency' => true],
        'emergency2_phone'    => ['group' => 'emergency', 'label' => t('Second emergency contact phone'), 'type' => 'tel', 'max' => 20, 'check' => 'phone', 'emergency' => true],

        'aadhaar'         => ['group' => 'ids', 'label' => t('Aadhaar number'), 'max' => 14, 'required' => true, 'sensitive' => true, 'check' => 'aadhaar', 'country' => 'IN'],
        'pan'             => ['group' => 'ids', 'label' => t('PAN'), 'max' => 10, 'required' => true, 'sensitive' => true, 'check' => 'pan', 'country' => 'IN'],
        'uan'             => ['group' => 'ids', 'label' => t('UAN (PF)'), 'max' => 12, 'sensitive' => true, 'check' => 'uan', 'country' => 'IN'],
        'pf_number'       => ['group' => 'ids', 'label' => t('PF number'), 'max' => 30, 'sensitive' => true, 'check' => 'code', 'country' => 'IN'],
        'esic_number'     => ['group' => 'ids', 'label' => t('ESIC number'), 'max' => 17, 'sensitive' => true, 'check' => 'digits', 'country' => 'IN'],
        'labour_id'       => ['group' => 'ids', 'label' => t('MOHRE person ID (labour card)'), 'max' => 14, 'sensitive' => true, 'check' => 'mohre', 'country' => ['AE']],
        'national_id'     => ['group' => 'ids', 'label' => t('National ID number'), 'max' => 30, 'sensitive' => true, 'check' => 'code', 'country' => 'intl'],
        'tax_id'          => ['group' => 'ids', 'label' => t('Tax number'), 'max' => 30, 'sensitive' => true, 'check' => 'code', 'country' => 'intl'],
        'passport_number' => ['group' => 'ids', 'label' => t('Passport number'), 'max' => 12, 'sensitive' => true, 'check' => 'code'],
        'passport_expiry' => ['group' => 'ids', 'label' => t('Passport expiry date'), 'type' => 'date'],
        'driving_licence' => ['group' => 'ids', 'label' => t('Driving licence number'), 'max' => 20, 'sensitive' => true, 'check' => 'code'],

        'bank_holder'  => ['group' => 'bank', 'label' => t('Account holder name'), 'max' => 150, 'required' => true],
        'bank_name'    => ['group' => 'bank', 'label' => t('Bank name'), 'max' => 100, 'required' => true],
        'bank_account' => ['group' => 'bank', 'label' => t('Account number'), 'max' => 18, 'required' => true, 'sensitive' => true, 'check' => 'account'],
        'bank_ifsc'    => ['group' => 'bank', 'label' => t('IFSC code'), 'max' => 11, 'required' => true, 'check' => 'ifsc', 'country' => 'IN'],
        'bank_iban'    => ['group' => 'bank', 'label' => t('IBAN'), 'max' => 42, 'sensitive' => true, 'check' => 'iban', 'country' => 'intl'],
        'bank_swift'   => ['group' => 'bank', 'label' => t('SWIFT / BIC'), 'max' => 11, 'check' => 'swift', 'country' => 'intl'],
        'bank_routing' => ['group' => 'bank', 'label' => t('Bank routing code (WPS)'), 'max' => 9, 'check' => 'routing', 'country' => ['AE']],
        'bank_branch'  => ['group' => 'bank', 'label' => t('Branch'), 'max' => 100],

        'qualification'    => ['group' => 'education', 'label' => t('Highest qualification'), 'max' => 100],
        'institution'      => ['group' => 'education', 'label' => t('College / university'), 'max' => 150],
        'passing_year'     => ['group' => 'education', 'label' => t('Year of passing'), 'type' => 'number', 'max' => 4, 'check' => 'year'],
        'prev_employer'    => ['group' => 'education', 'label' => t('Previous employer'), 'max' => 150],
        'experience_years' => ['group' => 'education', 'label' => t('Total experience before joining (years)'), 'type' => 'number', 'max' => 4, 'check' => 'years'],

        'nominee_name'     => ['group' => 'nominee', 'label' => t('Nominee name'), 'max' => 150],
        'nominee_relation' => ['group' => 'nominee', 'label' => t('Nominee relationship'), 'max' => 60],
        'nominee_dob'      => ['group' => 'nominee', 'label' => t('Nominee date of birth'), 'type' => 'date'],

        // Employment fields are 'plain': kept in the hr_employment table (not encrypted) so payroll can filter on them.
        'employee_code'   => ['group' => 'employment', 'label' => t('Employee ID'), 'max' => 30, 'hr_only' => true, 'plain' => true, 'check' => 'empcode'],
        'joining_date'    => ['group' => 'employment', 'label' => t('Date of joining'), 'type' => 'date', 'hr_only' => true, 'plain' => true],
        'employment_type' => ['group' => 'employment', 'label' => t('Employment type'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => [
            'full_time' => t('Full-time'), 'part_time' => t('Part-time'), 'contract' => t('Contract'), 'intern' => t('Intern'), 'consultant' => t('Consultant')]],
        'work_location'   => ['group' => 'employment', 'label' => t('Work location'), 'max' => 100, 'hr_only' => true, 'plain' => true],
        'probation_end'   => ['group' => 'employment', 'label' => t('Probation end date'), 'type' => 'date', 'hr_only' => true, 'plain' => true],
        'confirmation_date' => ['group' => 'employment', 'label' => t('Confirmation date'), 'type' => 'date', 'hr_only' => true, 'plain' => true],
        'exit_date'       => ['group' => 'employment', 'label' => t('Last working day'), 'type' => 'date', 'hr_only' => true, 'plain' => true],
        'exit_reason'     => ['group' => 'employment', 'label' => t('Reason for leaving'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => hr_exit_reasons()],
        'pt_state'        => ['group' => 'employment', 'label' => t('Professional tax state'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => pt_states(), 'country' => 'IN'],
        'on_payroll'      => ['group' => 'employment', 'label' => t('Paid through payroll'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => ['1' => t('Yes'), '0' => t('No')]],
        'pf_applicable'   => ['group' => 'employment', 'label' => t('PF applies'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => ['1' => t('Yes'), '0' => t('No')], 'country' => 'IN'],
        'esi_applicable'  => ['group' => 'employment', 'label' => t('ESI applies'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => ['1' => t('Yes'), '0' => t('No')], 'country' => 'IN'],
        // Contributions set up for nationals only (e.g. UAE pension, Saudi GOSI annuities) follow this.
        'is_national'     => ['group' => 'employment', 'label' => t('National of the company\'s country'), 'type' => 'select', 'hr_only' => true, 'plain' => true, 'options' => ['1' => t('Yes'), '0' => t('No')], 'country' => 'intl'],

        'hr_notes' => ['group' => 'hr', 'label' => t('HR notes'), 'type' => 'textarea', 'max' => 1000, 'hr_only' => true, 'private' => true, 'col' => 12],
    ];
}

/** States and union territories that levy professional tax (code => name). Names are proper nouns, not translated. */
function pt_states(): array
{
    return [
        'NONE' => t('No professional tax'),
        'AP' => 'Andhra Pradesh', 'AS' => 'Assam', 'BR' => 'Bihar', 'GJ' => 'Gujarat', 'JH' => 'Jharkhand',
        'KA' => 'Karnataka', 'KL' => 'Kerala', 'MP' => 'Madhya Pradesh', 'MH' => 'Maharashtra', 'MN' => 'Manipur',
        'ML' => 'Meghalaya', 'MZ' => 'Mizoram', 'NL' => 'Nagaland', 'OD' => 'Odisha', 'PY' => 'Puducherry',
        'PB' => 'Punjab', 'SK' => 'Sikkim', 'TN' => 'Tamil Nadu', 'TS' => 'Telangana', 'TR' => 'Tripura',
        'WB' => 'West Bengal',
    ];
}

/** Document types for the company's country; $all also gives the other countries' (for labels of saved documents). */
function hr_doc_types(bool $all = false): array
{
    $india = company_country() === 'IN';
    return [
        'photo'      => t('Photo'),
    ] + ($all || $india ? ['aadhaar' => t('Aadhaar card'), 'pan' => t('PAN card')] : [])
      + ($all || !$india ? ['national_id' => t('National ID card')] : []) + [
        'passport'   => t('Passport'),
        'licence'    => t('Driving licence'),
        'address'    => t('Address proof'),
        'bank'       => t('Bank proof (cancelled cheque or passbook)'),
        'education'  => t('Education certificate'),
        'experience' => t('Experience / relieving letter'),
        'payslip'    => t('Previous payslip'),
        'offer'      => t('Offer letter'),
        'appointment' => t('Appointment letter'),
        'other'      => t('Other'),
    ];
}

function hr_statuses(): array
{
    return [
        'none'      => [t('Not started'), 'secondary'],
        'draft'     => [t('Draft'), 'secondary'],
        'submitted' => [t('Waiting for HR'), 'warning'],
        'changes'   => [t('Changes requested'), 'danger'],
        'verified'  => [t('Verified'), 'success'],
    ];
}

function hr_status_badge(string $status): string
{
    [$label, $color] = hr_statuses()[$status] ?? hr_statuses()['none'];
    $text = $color === 'warning' ? 'text-dark' : '';
    return '<span class="badge bg-' . $color . ' ' . $text . '">' . e($label) . '</span>';
}

/* ---------- access ---------- */

/** Per-person HR access (users.hr_access), set by a Super Admin on the user's edit form. */
const HR_ACCESS_NONE = 0;
const HR_ACCESS_VIEW = 1;
const HR_ACCESS_MANAGE = 2;
const HR_ACCESS_PAYROLL = 3;

function hr_access_levels(): array
{
    return [
        HR_ACCESS_NONE    => t('Only what their role allows'),
        HR_ACCESS_VIEW    => t('View HR records'),
        HR_ACCESS_MANAGE  => t('View and manage HR records'),
        HR_ACCESS_PAYROLL => t('Manage HR records and payroll'),
    ];
}

function hr_user_access(): int
{
    return (int)(user()['hr_access'] ?? HR_ACCESS_NONE);
}

/** From the role (Roles & Permissions) or from the person's own HR access setting. */
function hr_can_view(): bool
{
    return can('hr.view') || hr_can_manage() || hr_user_access() >= HR_ACCESS_VIEW;
}

function hr_can_manage(): bool
{
    return can('hr.manage') || hr_user_access() >= HR_ACCESS_MANAGE;
}

/** Salaries, payroll runs and payroll settings. Super Admin, the payroll.manage permission, or HR access level 3. */
function payroll_can_manage(): bool
{
    return can('payroll.manage') || hr_user_access() >= HR_ACCESS_PAYROLL;
}

/** Read payroll registers and reports without changing anything. */
function payroll_can_view(): bool
{
    return payroll_can_manage() || can('payroll.view');
}

/** Blood group and emergency contacts: the person, HR, and anyone above them in "Reports to". */
function hr_can_see_emergency(int $personId): bool
{
    return $personId === uid() || hr_can_view() || in_array($personId, team_member_ids(), true);
}

/* ---------- encryption ---------- */

function hr_ready(): bool
{
    return strlen((string)config('app_key')) >= 32;
}

function hr_key(): string
{
    if (!hr_ready()) {
        abort(500, t('Employee details need an app_key in config.php. Please ask your administrator.'));
    }
    return hash_hkdf('sha256', (string)config('app_key'), 32, 'seyal-hr-details');
}

/** Raw binary: 12-byte IV + 16-byte tag + ciphertext. */
function hr_encrypt_raw(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', hr_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $iv . $tag . $cipher;
}

function hr_decrypt_raw(string $raw): ?string
{
    if (strlen($raw) < 28) {
        return null;
    }
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hr_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? null : $plain;
}

function hr_encrypt(string $plain): string
{
    return 'g1:' . base64_encode(hr_encrypt_raw($plain));
}

function hr_decrypt(string $stored): string
{
    if (!str_starts_with($stored, 'g1:')) {
        return '';
    }
    return hr_decrypt_raw((string)base64_decode(substr($stored, 3), true)) ?? '';
}

/* ---------- data ---------- */

function hr_profile(int $userId): array
{
    return row('SELECT * FROM hr_profiles WHERE user_id = ?', [$userId])
        ?? ['user_id' => $userId, 'status' => 'none', 'locked' => 0, 'hr_note' => null, 'submitted_at' => null, 'verified_at' => null, 'verified_by' => null, 'updated_at' => null];
}

/** Keys of the fields kept in hr_employment (plain columns) instead of encrypted hr_details rows. */
function hr_plain_fields(): array
{
    return array_keys(array_filter(hr_fields(true), fn($f) => !empty($f['plain'])));
}

/** The hr_employment row (column => value), or [] when there is none. */
function hr_employment(int $userId): array
{
    return row('SELECT * FROM hr_employment WHERE user_id = ?', [$userId]) ?? [];
}

/** field => plain value */
function hr_values(int $userId): array
{
    $out = [];
    foreach (rows('SELECT field, value FROM hr_details WHERE user_id = ?', [$userId]) as $r) {
        $out[$r['field']] = hr_decrypt($r['value']);
    }
    $emp = hr_employment($userId);
    foreach (hr_plain_fields() as $k) {
        if (isset($emp[$k]) && $emp[$k] !== null && $emp[$k] !== '') {
            $out[$k] = (string)$emp[$k];
        }
    }
    return $out;
}

/** Write the changed fields; returns the labels of what changed. Values never go to the audit log. */
function hr_store(int $userId, array $values): array
{
    $fields = hr_fields();
    $current = hr_values($userId);
    $changed = [];
    $plain = [];
    foreach ($values as $k => $v) {
        if (!isset($fields[$k]) || (string)($current[$k] ?? '') === (string)$v) {
            continue;
        }
        if (!empty($fields[$k]['plain'])) {
            $plain[$k] = $v === '' ? null : $v;
        } elseif ($v === '') {
            q('DELETE FROM hr_details WHERE user_id = ? AND field = ?', [$userId, $k]);
        } else {
            q('INSERT INTO hr_details (user_id, field, value, updated_at, updated_by) VALUES (?, ?, ?, ?, ?)
               ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at), updated_by = VALUES(updated_by)',
                [$userId, $k, hr_encrypt($v), now(), uid() ?: null]);
        }
        $changed[] = $fields[$k]['label'];
    }
    if ($plain) {
        hr_employment_save($userId, $plain);
        // A value that was never moved out of hr_details (see hr_employment_backfill) is now stale.
        q('DELETE FROM hr_details WHERE user_id = ? AND field IN (' . in_list(array_keys($plain)) . ')', array_merge([$userId], array_keys($plain)));
    }
    return array_values(array_unique($changed));
}

/** Insert or update some hr_employment columns for one person. */
function hr_employment_save(int $userId, array $cols): void
{
    $cols = array_intersect_key($cols, array_flip(hr_plain_fields()));
    if (!$cols) {
        return;
    }
    $cols['updated_at'] = now();
    $cols['updated_by'] = uid() ?: null;
    $names = array_keys($cols);
    q(
        'INSERT INTO hr_employment (user_id, ' . implode(', ', $names) . ') VALUES (?' . str_repeat(', ?', count($names)) . ')
         ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $names)),
        array_merge([$userId], array_values($cols))
    );
}

/** Is this employee ID already used by someone else? */
function hr_employee_code_taken(string $code, int $exceptUserId): bool
{
    return $code !== '' && (bool)val('SELECT 1 FROM hr_employment WHERE employee_code = ? AND user_id <> ?', [$code, $exceptUserId]);
}

/**
 * One-time move of the employment fields from encrypted hr_details rows into hr_employment
 * (migration 013). Safe to call on every request: it does nothing once done.
 * A value that cannot move (an employee ID already used by someone else) stays where it was,
 * so HR still sees it and is asked to fix it on the next save.
 */
function hr_employment_backfill(): void
{
    if (setting('hr_employment_moved') === '1' || !hr_ready()) {
        return;
    }
    $moved = ['employee_code', 'joining_date', 'employment_type', 'work_location', 'probation_end', 'confirmation_date', 'exit_date'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $userIds = array_map('intval', array_column(
            rows('SELECT DISTINCT user_id FROM hr_details WHERE field IN (' . in_list($moved) . ')', $moved), 'user_id'));
        foreach ($userIds as $userId) {
            $vals = [];
            foreach (rows('SELECT field, value FROM hr_details WHERE user_id = ? AND field IN (' . in_list($moved) . ')', array_merge([$userId], $moved)) as $r) {
                $v = hr_decrypt($r['value']);
                if ($v === '') {
                    continue;
                }
                if (in_array($r['field'], ['joining_date', 'probation_end', 'confirmation_date', 'exit_date'], true)
                    && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                    continue;
                }
                if ($r['field'] === 'employee_code' && hr_employee_code_taken($v, $userId)) {
                    continue;
                }
                $vals[$r['field']] = $v;
            }
            if ($vals) {
                hr_employment_save($userId, $vals);
                q('DELETE FROM hr_details WHERE user_id = ? AND field IN (' . in_list(array_keys($vals)) . ')', array_merge([$userId], array_keys($vals)));
            }
        }
        set_setting('hr_employment_moved', '1');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function hr_set_profile(int $userId, array $data): void
{
    $data['updated_at'] = now();
    $cols = array_keys($data);
    q(
        'INSERT INTO hr_profiles (user_id, ' . implode(', ', $cols) . ') VALUES (?' . str_repeat(', ?', count($cols)) . ')
         ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols)),
        array_merge([$userId], array_values($data))
    );
    onboarding_sync($userId); // "send details" and "verify" checklist steps
}

/** Fields the current viewer may edit for this person. */
function hr_editable_fields(int $personId): array
{
    $manage = hr_can_manage();
    $self = $personId === uid();
    return array_filter(hr_fields(), fn($f) => $manage || ($self && empty($f['hr_only'])));
}

/** Percentage of required fields filled. */
function hr_completeness(array $values): int
{
    $req = array_filter(hr_fields(), fn($f) => !empty($f['required']));
    $filled = count(array_filter(array_keys($req), fn($k) => ($values[$k] ?? '') !== ''));
    return $req ? (int)round($filled * 100 / count($req)) : 100;
}

function hr_missing_required(array $values): array
{
    $out = [];
    foreach (hr_fields() as $k => $f) {
        if (!empty($f['required']) && ($values[$k] ?? '') === '') {
            $out[] = $f['label'];
        }
    }
    return $out;
}

/**
 * Clean and validate one submitted value. Returns [value, error|null].
 * Numbers are stored without spaces and dashes; codes in upper case.
 */
function hr_clean(string $key, array $f, string $v): array
{
    $v = trim(str_replace(["\r\n", "\r"], "\n", $v));
    if (($f['type'] ?? 'text') !== 'textarea') {
        $v = preg_replace('/\s+/', ' ', $v);
    }
    $v = mb_substr($v, 0, $f['max'] ?? 255);
    if ($v === '') {
        return ['', null];
    }
    $label = $f['label'];
    $compact = strtoupper(preg_replace('/[\s-]+/', '', $v));
    switch ($f['type'] ?? 'text') {
        case 'date':
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? [$v, null] : ['', t(':field is not a valid date.', ['field' => $label])];
        case 'select':
            return isset($f['options'][$v]) ? [$v, null] : ['', t(':field: please choose from the list.', ['field' => $label])];
    }
    switch ($f['check'] ?? '') {
        case 'email':
            $v = mb_strtolower($v);
            return filter_var($v, FILTER_VALIDATE_EMAIL) ? [$v, null] : ['', t(':field is not a valid email address.', ['field' => $label])];
        case 'phone':
            return preg_match('/^\+?[0-9 ()-]{6,20}$/', $v) ? [$v, null] : ['', t(':field is not a valid phone number.', ['field' => $label])];
        case 'aadhaar':
            return preg_match('/^[2-9][0-9]{11}$/', $compact) ? [$compact, null] : ['', t('Aadhaar number must be 12 digits.')];
        case 'pan':
            return preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $compact) ? [$compact, null] : ['', t('PAN must look like ABCDE1234F.')];
        case 'uan':
            return preg_match('/^[0-9]{12}$/', $compact) ? [$compact, null] : ['', t('UAN must be 12 digits.')];
        case 'ifsc':
            return preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $compact) ? [$compact, null] : ['', t('IFSC code must look like SBIN0001234.')];
        case 'account':
            return preg_match('/^[0-9]{6,18}$/', $compact) ? [$compact, null] : ['', t('Account number must be 6 to 18 digits.')];
        case 'account_intl':
            return preg_match('/^[A-Z0-9]{4,34}$/', $compact) ? [$compact, null] : ['', t('Account number must be 4 to 34 letters or digits.')];
        case 'iban':
            return iban_valid($compact) ? [$compact, null] : ['', t('This IBAN is not valid. Please check it.')];
        case 'swift':
            return preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $compact) ? [$compact, null] : ['', t('SWIFT / BIC must be 8 or 11 letters or digits, like NBADAEAA.')];
        case 'mohre':
            return preg_match('/^[0-9]{14}$/', $compact) ? [$compact, null] : ['', t('MOHRE person ID must be 14 digits.')];
        case 'routing':
            return preg_match('/^[0-9]{9}$/', $compact) ? [$compact, null] : ['', t('Bank routing code must be 9 digits.')];
        case 'digits':
            return preg_match('/^[0-9]{6,17}$/', $compact) ? [$compact, null] : ['', t(':field: please enter a valid value.', ['field' => $label])];
        case 'empcode':
            $v = strtoupper(str_replace(' ', '', $v));
            return preg_match('/^[A-Z0-9][A-Z0-9\/_.-]{0,29}$/', $v) ? [$v, null] : ['', t('Employee ID can use letters, numbers and - / _ . only.')];
        case 'code':
            return preg_match('/^[A-Z0-9\/]{4,30}$/', $compact) ? [$compact, null] : ['', t(':field: please enter a valid value.', ['field' => $label])];
        case 'year':
            return (preg_match('/^[0-9]{4}$/', $v) && (int)$v >= 1950 && (int)$v <= (int)date('Y') + 1) ? [$v, null] : ['', t(':field: please enter a valid value.', ['field' => $label])];
        case 'years':
            return (is_numeric($v) && (float)$v >= 0 && (float)$v <= 60) ? [(string)(0 + $v), null] : ['', t(':field: please enter a valid value.', ['field' => $label])];
    }
    return [$v, null];
}

/** "•••• 1234" */
function hr_mask(string $v): string
{
    if ($v === '') {
        return '';
    }
    return mb_strlen($v) <= 4 ? '••••' : '•••• ' . mb_substr($v, -4);
}

/** Display text for a stored value (option labels, dates). */
function hr_display(array $f, string $v): string
{
    if ($v === '') {
        return '';
    }
    if (($f['type'] ?? '') === 'select') {
        return $f['options'][$v] ?? $v;
    }
    if (($f['type'] ?? '') === 'date') {
        return fmt_date($v);
    }
    return $v;
}

/** Full numbers are shown for a few minutes after "Show full numbers" (to the person, or to HR: audited). */
function hr_revealed(int $personId): bool
{
    return ($personId === uid() || hr_can_view()) && ($_SESSION['hr_reveal'][$personId] ?? 0) > time();
}

/** Number of records waiting for HR (for the menu badge). */
function hr_pending_count(): int
{
    return (int)val("SELECT COUNT(*) FROM hr_profiles h JOIN users u ON u.id = h.user_id WHERE h.status = 'submitted' AND u.is_active = 1");
}

function hr_doc_dir(): string
{
    return APP_ROOT . '/uploads/hr';
}

/* ---------- company details for payslips (Settings → HR & Payroll) ---------- */

const ORG_LOGO_MAX_KB = 1024;

/** Full path of the company logo file, or null when none is set. */
function org_logo_path(): ?string
{
    $name = (string)setting('org_logo', '');
    if (!preg_match('/^logo-[a-f0-9]{16}\.(png|jpg|webp)$/', $name)) {
        return null;
    }
    $path = APP_ROOT . '/uploads/org/' . $name;
    return is_file($path) ? $path : null;
}

/** URL that serves the logo to signed-in users (index.php?p=org&a=logo), or '' when none. */
function org_logo_url(): string
{
    $path = org_logo_path();
    return $path ? url('org', ['a' => 'logo', 'v' => substr(basename($path), 5, 8)]) : '';
}

/**
 * Store an uploaded logo (PNG, JPG or WEBP, up to 1 MB). Returns [file name, error|null].
 * The old logo is removed once the new one is saved.
 */
function save_org_logo(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['', t('The logo could not be uploaded. Please try again.')];
    }
    if ($file['size'] > ORG_LOGO_MAX_KB * 1024) {
        return ['', t('The logo must be 1 MB or smaller.')];
    }
    $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($types[$info[2]])) {
        return ['', t('The logo must be a PNG, JPG or WEBP image.')];
    }
    $dir = APP_ROOT . '/uploads/org';
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return ['', t('The uploads folder is not writable.')];
    }
    $name = 'logo-' . bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['', t('The uploads folder is not writable.')];
    }
    delete_org_logo();
    return [$name, null];
}

function delete_org_logo(): void
{
    $path = org_logo_path();
    if ($path) {
        @unlink($path);
    }
}
