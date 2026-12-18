<?php
/**
 * Offer letters for new joiners: the letter text comes from a template in Settings → HR & Payroll,
 * filled with the joiner's details and followed by a salary annexure. It is emailed as a link that
 * works without logging in (a random token, stored only as a hash), where the joiner can print the
 * letter and accept or decline it. Each letter is an encrypted snapshot, so later changes to the
 * template or the salary do not change a letter already sent.
 */
declare(strict_types=1);

/** The letter text used when Settings has none. {placeholders} are filled in; see offer_placeholders(). */
function offer_template_default(): string
{
    return "Dear {first_name},\n\n"
        . "We are pleased to offer you the position of {designation} at {company}. We enjoyed getting to know you and believe you will be a great addition to our team.\n\n"
        . "Your date of joining will be {joining_date}.\n\n"
        . "You will be part of the {department} team and report to {manager}.\n\n"
        . "Your place of work will be {location}.\n\n"
        . "Your annual cost to company (CTC) will be {ctc}. The salary breakdown is given in the annexure below. Income tax and other deductions are worked out as per the rules in force when salary is paid.\n\n"
        . "This offer is subject to the verification of your documents and references. Please accept or decline it by {valid_until} using the buttons on this letter.\n\n"
        . "We look forward to welcoming you.";
}

function offer_template(): string
{
    $tpl = trim((string)setting('offer_letter_template', ''));
    return $tpl !== '' ? $tpl : offer_template_default();
}

/** Placeholder => what it is filled with (shown in Settings). */
function offer_placeholders(): array
{
    return [
        'name' => t('Full name'), 'first_name' => t('First name'), 'designation' => t('Designation'),
        'department' => t('Department'), 'manager' => t('Reports to'), 'location' => t('Work location'),
        'employment_type' => t('Employment type'), 'joining_date' => t('Date of joining'),
        'ctc' => t('Annual CTC'), 'monthly_gross' => t('Monthly gross'), 'take_home' => t('Monthly take-home (estimate)'),
        'company' => t('Company'), 'valid_until' => t('Reply by'),
    ];
}

/** Days a letter can be accepted for. */
function offer_valid_days(): int
{
    return max(1, min(90, (int)setting('offer_valid_days', '7')));
}

/**
 * Fill the template. A paragraph (text between blank lines) that uses a placeholder with no value is
 * left out, so a joiner with no manager or location does not get a half sentence.
 */
function offer_fill(string $template, array $values): string
{
    $out = [];
    foreach (preg_split('/\n\s*\n/', str_replace("\r\n", "\n", $template)) as $para) {
        $skip = false;
        $text = preg_replace_callback('/\{([a-z_]+)\}/', function ($m) use ($values, &$skip) {
            if (!array_key_exists($m[1], $values)) {
                return $m[0];   // not a placeholder: keep as written
            }
            if (trim((string)$values[$m[1]]) === '') {
                $skip = true;
            }
            return (string)$values[$m[1]];
        }, $para);
        if (!$skip && trim($text) !== '') {
            $out[] = trim($text);
        }
    }
    return implode("\n\n", $out);
}

/** Who the letter is for: user, department, manager and employment details. */
function offer_person(int $userId): ?array
{
    $p = row("SELECT u.id, u.name, u.email, u.lang, u.designation, d.name AS department, m.name AS manager
              FROM users u LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN users m ON m.id = u.reports_to
              WHERE u.id = ?", [$userId]);
    return $p ? $p + hr_employment($userId) : null;
}

/**
 * Build the letter snapshot for someone: [snapshot, error]. Uses the salary in force on the joining
 * date (or the first one saved).
 */
function offer_build(int $userId): array
{
    $p = offer_person($userId);
    if (!$p) {
        return [null, t('Person not found.')];
    }
    $joining = (string)($p['joining_date'] ?? '');
    $rev = ($joining !== '' ? salary_current($userId, $joining) : null) ?? (array_reverse(salary_revisions($userId))[0] ?? null);
    if (!$rev) {
        return [null, t('Add their salary first: the offer letter shows it.')];
    }
    $b = salary_breakdown($userId, $rev);
    $c = $b['calc'];
    $ctcYear = (float)$rev['ctc_annual'] ?: $c['employer_cost'] * 12;
    $validUntil = date('Y-m-d', strtotime('+' . offer_valid_days() . ' days'));
    $types = hr_fields()['employment_type']['options'] ?? [];
    $values = [
        'name' => $p['name'], 'first_name' => explode(' ', trim($p['name']))[0],
        'designation' => (string)$p['designation'], 'department' => (string)$p['department'],
        'manager' => (string)$p['manager'], 'location' => (string)($p['work_location'] ?? ''),
        'employment_type' => (string)($types[$p['employment_type'] ?? ''] ?? ''),
        'joining_date' => $joining !== '' ? fmt_date($joining) : '',
        'ctc' => fmt_money($ctcYear), 'monthly_gross' => fmt_money($c['gross']), 'take_home' => fmt_money($c['net']),
        'company' => (string)(setting('org_legal_name', '') ?: setting('company_name', APP_NAME)),
        'valid_until' => fmt_date($validUntil),
    ];
    $lines = [];
    foreach ($b['lines'] as $l) {
        if ((float)$l['amount'] != 0.0) {
            $lines[] = ['name' => $l['name'], 'kind' => $l['kind'], 'amount' => (float)$l['amount']];
        }
    }
    $keep = ['gross', 'pf_employee', 'pf_employer', 'eps', 'epf_employer', 'edli', 'pf_admin', 'esi_employee', 'esi_employer',
        'gratuity', 'benefits', 'pt', 'tds', 'other_deductions', 'total_deductions', 'net', 'employer_cost', 'regime',
        'custom', 'contrib_employee', 'contrib_employer', 'tax_relief', 'tax_name', 'tax_method'];
    return [[
        'letter' => offer_fill(offer_template(), $values),
        'name' => $p['name'], 'designation' => (string)$p['designation'], 'joining_date' => $joining,
        'company' => $values['company'], 'address' => (string)setting('org_address', ''),
        'signatory' => (string)setting('offer_signatory_name', ''), 'signatory_title' => (string)setting('offer_signatory_title', ''),
        'date' => today(), 'valid_until' => $validUntil, 'ctc_annual' => $ctcYear,
        'lines' => $lines, 'calc' => array_intersect_key($c, array_flip($keep)), 'pack' => payroll_pack(),
    ], null];
}

function offer_link(string $token): string
{
    return base_url() . '/index.php?' . http_build_query(['p' => 'offer', 't' => $token]);
}

function offer_decode(array $row): array
{
    $data = json_decode(hr_decrypt((string)$row['data']), true);
    $row['snap'] = is_array($data) ? $data : [];
    $row['response_note'] = $row['response_note'] !== null && $row['response_note'] !== '' ? hr_decrypt((string)$row['response_note']) : '';
    unset($row['data']);
    return $row;
}

function offer_get(int $id): ?array
{
    $r = row('SELECT * FROM offer_letters WHERE id = ?', [$id]);
    return $r ? offer_decode($r) : null;
}

function offer_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
        return null;
    }
    $r = row('SELECT * FROM offer_letters WHERE token_hash = ?', [hash('sha256', $token)]);
    return $r ? offer_decode($r) : null;
}

/** Someone's letters, newest first (without the decrypted snapshot). */
function offer_list(int $userId): array
{
    return rows('SELECT o.id, o.user_id, o.status, o.sent_to, o.valid_until, o.responded_at, o.created_at, u.name AS sent_by
                 FROM offer_letters o LEFT JOIN users u ON u.id = o.created_by WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC', [$userId]);
}

/** sent / expired / accepted / declined / withdrawn. */
function offer_state(array $o): string
{
    return $o['status'] === 'sent' && $o['valid_until'] < today() ? 'expired' : $o['status'];
}

function offer_states(): array
{
    return ['sent' => t('Waiting for reply'), 'expired' => t('Expired'), 'accepted' => t('Accepted'), 'declined' => t('Declined'), 'withdrawn' => t('Withdrawn')];
}

function offer_badge(array $o): string
{
    $s = offer_state($o);
    $cls = ['sent' => 'bg-info-subtle text-info-emphasis', 'expired' => 'bg-secondary-subtle text-secondary-emphasis',
        'accepted' => 'bg-success-subtle text-success-emphasis', 'declined' => 'bg-danger-subtle text-danger-emphasis',
        'withdrawn' => 'bg-secondary-subtle text-secondary-emphasis'][$s];
    return '<span class="badge ' . $cls . '">' . e(offer_states()[$s]) . '</span>';
}

/**
 * Create a letter for someone and email the link: [offer id|null, error|null, link|null].
 * A letter still waiting for a reply is withdrawn first: only the newest one can be answered.
 * When the email cannot be sent the letter is still created and the link is returned to copy.
 */
function offer_send(int $userId, string $email): array
{
    [$snap, $err] = offer_build($userId);
    if (!$snap) {
        return [null, $err, null];
    }
    $p = offer_person($userId);
    $token = bin2hex(random_bytes(24));
    q("UPDATE offer_letters SET status = 'withdrawn' WHERE user_id = ? AND status = 'sent'", [$userId]);
    $id = insert('offer_letters', [
        'user_id' => $userId, 'token_hash' => hash('sha256', $token),
        'data' => hr_encrypt(json_encode($snap, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        'status' => 'sent', 'sent_to' => $email, 'valid_until' => $snap['valid_until'],
        'created_by' => uid(), 'created_at' => now(),
    ]);
    audit('offer', $userId, $p['name'], 'send_offer', $email);
    $link = offer_link($token);
    if (!mail_configured()) {
        return [$id, t('Email is not set up yet. Ask the administrator to fill in Settings → Email.'), $link];
    }
    $err = with_lang($p['lang'] ?? null, function () use ($p, $snap, $link, $email) {
        $html = '<p>' . e(t('Hello :name,', ['name' => $p['name']])) . '</p>'
            . '<p>' . e($snap['designation'] !== ''
                ? t(':company is pleased to offer you the position of :designation. Your offer letter is ready.', ['company' => $snap['company'], 'designation' => $snap['designation']])
                : t(':company is pleased to make you an offer. Your offer letter is ready.', ['company' => $snap['company']])) . '</p>'
            . '<p><a href="' . e($link) . '" style="display:inline-block;background:#1f3a5f;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">' . e(t('View your offer letter')) . '</a></p>'
            . '<p>' . e(t('You can print it or save it as a PDF from there. Please accept or decline it by :date.', ['date' => fmt_date($snap['valid_until'])])) . '</p>';
        return send_mail($email, t('Your offer letter from :company', ['company' => $snap['company']]), $html);
    });
    log_notification('offer_letter', 'email', $userId, today(), $id, $email, $err);
    return [$id, $err, $err ? $link : null];
}

/** The joiner's answer. Tells whoever sent the letter. */
function offer_respond(array $o, bool $accept, string $note): void
{
    $status = $accept ? 'accepted' : 'declined';
    update('offer_letters', ['status' => $status, 'responded_at' => now(), 'response_note' => $note !== '' ? hr_encrypt($note) : null], ['id' => $o['id']]);
    $p = offer_person((int)$o['user_id']);
    audit_raw((int)$o['user_id'], $p['name'] ?? null, 'offer', (int)$o['user_id'], $p['name'] ?? null, $accept ? 'accept' : 'decline', null, null, null, $note !== '' ? mb_substr($note, 0, 250) : null);
    $hr = $o['created_by'] ? row('SELECT id, name, email, lang FROM users WHERE id = ? AND is_active = 1', [$o['created_by']]) : null;
    if (!$hr || !mail_configured()) {
        return;
    }
    $link = base_url() . '/index.php?' . http_build_query(['p' => 'salary', 'a' => 'person', 'id' => $o['user_id']]);
    $err = with_lang($hr['lang'], function () use ($hr, $p, $accept, $note, $link) {
        $subject = $accept ? t(':name accepted the offer', ['name' => $p['name']]) : t(':name declined the offer', ['name' => $p['name']]);
        $html = '<p>' . e(t('Hello :name,', ['name' => $hr['name']])) . '</p><p>' . e($subject) . '.</p>'
            . ($note !== '' ? '<p><em>' . nl2br(e($note)) . '</em></p>' : '')
            . '<p><a href="' . e($link) . '">' . e(t('Open their salary page')) . '</a></p>';
        return send_mail($hr['email'], $subject, $html);
    });
    log_notification('offer_reply', 'email', (int)$hr['id'], today(), (int)$o['id'], $hr['email'], $err);
}

/** The company logo as a data: URL, so the letter shows it without logging in. */
function offer_logo_data(): string
{
    $path = org_logo_path();
    if (!$path || filesize($path) > ORG_LOGO_MAX_KB * 1024) {
        return '';
    }
    $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? '';
    return $mime ? 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($path)) : '';
}
