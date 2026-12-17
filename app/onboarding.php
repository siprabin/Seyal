<?php
/**
 * Onboarding and exit checklists (HR & Payroll, phase 1).
 *
 * - HR keeps checklist templates. Starting a checklist for a person copies a template into
 *   onboarding_tasks, with due dates counted from the joining date or the last working day.
 * - Each step has an owner: the employee, their manager, HR, or IT / admin.
 * - Some steps complete themselves: "details" when the employee sends their details to HR,
 *   "verify" when HR verifies them, "document" when a file of that type is uploaded.
 * - New joiners get an invite email with a "Set your password" link (72 hours) instead of a shared password.
 */
declare(strict_types=1);

const ONBOARDING_INVITE_HOURS = 72;

function onboarding_kinds(): array
{
    return ['onboarding' => t('Onboarding'), 'offboarding' => t('Exit')];
}

/** Owner key => [label, icon]. */
function onboarding_owners(): array
{
    return [
        'employee' => [t('Employee'), 'bi-person'],
        'manager'  => [t('Manager'), 'bi-person-badge'],
        'hr'       => [t('HR'), 'bi-person-vcard'],
        'it'       => [t('IT / admin'), 'bi-laptop'],
    ];
}

/** Step type key => how it gets done. */
function onboarding_types(): array
{
    return [
        'manual'      => t('Ticked by its owner'),
        'details'     => t('Done when the employee sends their details to HR'),
        'verify'      => t('Done when HR verifies the details'),
        'document'    => t('Done when the document is uploaded'),
        'acknowledge' => t('The employee reads it and accepts'),
    ];
}

function onboarding_status_badge(string $status): string
{
    $map = ['open' => [t('In progress'), 'primary'], 'done' => [t('Complete'), 'success'], 'cancelled' => [t('Cancelled'), 'secondary']];
    [$label, $color] = $map[$status] ?? $map['open'];
    return '<span class="badge bg-' . $color . '">' . e($label) . '</span>';
}

/* ---------- templates ---------- */

function onboarding_templates(?string $kind = null): array
{
    return $kind
        ? rows('SELECT * FROM onboarding_templates WHERE kind = ? ORDER BY is_default DESC, name', [$kind])
        : rows('SELECT t.*, (SELECT COUNT(*) FROM onboarding_template_items i WHERE i.template_id = t.id) AS items
                FROM onboarding_templates t ORDER BY t.kind, t.is_default DESC, t.name');
}

function onboarding_template_items(int $templateId): array
{
    return rows('SELECT * FROM onboarding_template_items WHERE template_id = ? ORDER BY sort_order, id', [$templateId]);
}

function onboarding_default_template(string $kind): ?array
{
    return row('SELECT * FROM onboarding_templates WHERE kind = ? ORDER BY is_default DESC, id LIMIT 1', [$kind]);
}

/* ---------- checklists ---------- */

function onboarding_case(int $caseId): ?array
{
    return row(
        'SELECT c.*, u.name, u.email, u.designation, u.reports_to, u.lang, u.is_active, u.last_login_at, d.name AS department_name
         FROM onboarding_cases c JOIN users u ON u.id = c.user_id LEFT JOIN departments d ON d.id = u.department_id
         WHERE c.id = ?',
        [$caseId]
    );
}

/** The person's open checklist of this kind, if any. */
function onboarding_open_case(int $userId, string $kind = 'onboarding'): ?array
{
    return row("SELECT * FROM onboarding_cases WHERE user_id = ? AND kind = ? AND status = 'open' ORDER BY id DESC LIMIT 1", [$userId, $kind]);
}

function onboarding_tasks(int $caseId): array
{
    return rows('SELECT * FROM onboarding_tasks WHERE case_id = ? ORDER BY sort_order, id', [$caseId]);
}

function onboarding_progress(array $tasks): int
{
    if (!$tasks) {
        return 100;
    }
    $done = count(array_filter($tasks, fn($t) => $t['done_at'] !== null));
    return (int)floor($done * 100 / count($tasks));
}

/**
 * Start a checklist for a person from a template. Returns the new case id.
 * $startDate is the joining date (onboarding) or the last working day (exit).
 */
function onboarding_start(int $userId, string $kind, int $templateId, string $startDate): int
{
    $tpl = row('SELECT * FROM onboarding_templates WHERE id = ? AND kind = ?', [$templateId, $kind]);
    $caseId = insert('onboarding_cases', [
        'user_id' => $userId, 'kind' => $kind, 'template_name' => $tpl['name'] ?? null,
        'start_date' => $startDate, 'status' => 'open', 'created_by' => uid() ?: null, 'created_at' => now(),
    ]);
    foreach ($tpl ? onboarding_template_items((int)$tpl['id']) : [] as $i => $item) {
        insert('onboarding_tasks', [
            'case_id' => $caseId, 'title' => $item['title'], 'description' => $item['description'],
            'owner' => $item['owner'], 'type' => $item['type'], 'doc_type' => $item['doc_type'],
            'due_date' => date('Y-m-d', strtotime($startDate . ' ' . sprintf('%+d', (int)$item['due_days']) . ' days')),
            'sort_order' => ($i + 1) * 10,
        ]);
    }
    $name = user_name($userId);
    audit('employee', $userId, $name, 'start_checklist', onboarding_kinds()[$kind] . ($tpl ? ': ' . $tpl['name'] : ''));
    onboarding_sync($userId);
    return $caseId;
}

/**
 * Tick the steps that complete themselves (employee details sent or verified, documents uploaded),
 * and mark checklists complete when every step is done. Cheap when the person has no open checklist.
 */
function onboarding_sync(int $userId): void
{
    $cases = rows("SELECT id FROM onboarding_cases WHERE user_id = ? AND status = 'open'", [$userId]);
    if (!$cases) {
        return;
    }
    $status = (string)(val('SELECT status FROM hr_profiles WHERE user_id = ?', [$userId]) ?: 'none');
    $docTypes = q('SELECT DISTINCT doc_type FROM hr_documents WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($cases as $c) {
        foreach (onboarding_tasks((int)$c['id']) as $task) {
            $met = match ($task['type']) {
                'details'  => in_array($status, ['submitted', 'verified'], true),
                'verify'   => $status === 'verified',
                'document' => in_array($task['doc_type'], $docTypes, true),
                default    => null,
            };
            if ($met === true && $task['done_at'] === null) {
                update('onboarding_tasks', ['done_at' => now(), 'done_by' => null], ['id' => $task['id']]);
            } elseif ($met === false && $task['done_at'] !== null && $task['done_by'] === null) {
                // Completed automatically, and no longer true (e.g. HR asked for changes): open it again.
                update('onboarding_tasks', ['done_at' => null], ['id' => $task['id']]);
            }
        }
        onboarding_check_complete((int)$c['id']);
    }
}

/** Mark the checklist complete when nothing is left, or open again when a step was undone. */
function onboarding_check_complete(int $caseId): void
{
    $case = row('SELECT * FROM onboarding_cases WHERE id = ?', [$caseId]);
    if (!$case || $case['status'] === 'cancelled') {
        return;
    }
    $left = (int)val('SELECT COUNT(*) FROM onboarding_tasks WHERE case_id = ? AND done_at IS NULL', [$caseId]);
    $total = (int)val('SELECT COUNT(*) FROM onboarding_tasks WHERE case_id = ?', [$caseId]);
    if ($case['status'] === 'open' && $total > 0 && $left === 0) {
        update('onboarding_cases', ['status' => 'done', 'completed_at' => now()], ['id' => $caseId]);
        audit('employee', (int)$case['user_id'], user_name((int)$case['user_id']), 'complete_checklist', onboarding_kinds()[$case['kind']] ?? $case['kind']);
    } elseif ($case['status'] === 'done' && $left > 0) {
        update('onboarding_cases', ['status' => 'open', 'completed_at' => null], ['id' => $caseId]);
    }
}

/* ---------- who can do what ---------- */

/** The person, HR, and anyone above them in "Reports to". */
function onboarding_can_view_case(array $case): bool
{
    $pid = (int)$case['user_id'];
    return $pid === uid() || hr_can_view() || in_array($pid, team_member_ids(), true);
}

/** IT / admin steps: HR, or anyone who manages Settings. */
function onboarding_is_it(): bool
{
    return hr_can_manage() || can('settings.manage');
}

/** May the current user tick (or untick) this step? HR may tick anything, also on someone's behalf. */
function onboarding_can_tick(array $task, array $case): bool
{
    if ($case['status'] === 'cancelled') {
        return false;
    }
    if (hr_can_manage()) {
        return true;
    }
    // Steps that complete themselves can only be overridden by HR.
    if (in_array($task['type'], ['details', 'verify', 'document'], true)) {
        return false;
    }
    $pid = (int)$case['user_id'];
    return match ($task['owner']) {
        'employee' => $pid === uid(),
        'manager'  => in_array($pid, team_member_ids(), true),
        'it'       => onboarding_is_it(),
        default    => false,
    };
}

/** Steps due today or earlier that the current user should do (for the menu badge). */
function onboarding_due_count(): int
{
    // Your own steps, your direct reports' manager steps, and HR / IT steps if that is you.
    $conds = ["(t.owner = 'employee' AND c.user_id = ?)", "(t.owner = 'manager' AND u.reports_to = ?)"];
    $params = [uid(), uid()];
    if (hr_can_manage()) {
        $conds[] = "t.owner IN ('hr', 'it')";
    } elseif (onboarding_is_it()) {
        $conds[] = "t.owner = 'it'";
    }
    return (int)val(
        "SELECT COUNT(*) FROM onboarding_tasks t JOIN onboarding_cases c ON c.id = t.case_id JOIN users u ON u.id = c.user_id
         WHERE c.status = 'open' AND u.is_active = 1 AND t.done_at IS NULL AND t.due_date <= ? AND t.type NOT IN ('details', 'verify', 'document')
           AND (" . implode(' OR ', $conds) . ')',
        array_merge([today()], $params)
    );
}

/** Does the current user have anything to see under Onboarding (HR, or a manager with a joiner or leaver)? */
function onboarding_menu_visible(): bool
{
    if (hr_can_view()) {
        return true;
    }
    $team = team_member_ids();
    return $team && (bool)val("SELECT 1 FROM onboarding_cases WHERE status = 'open' AND user_id IN (" . in_list($team) . ') LIMIT 1', $team);
}

/* ---------- invites ---------- */

/** A new "Set your password" link for the person; older unused invite links stop working. */
function onboarding_invite_link(int $userId): string
{
    q("UPDATE password_resets SET used_at = ? WHERE user_id = ? AND kind = 'invite' AND used_at IS NULL", [now(), $userId]);
    $token = bin2hex(random_bytes(32));
    insert('password_resets', [
        'user_id' => $userId, 'kind' => 'invite', 'token_hash' => hash('sha256', $token),
        'expires_at' => date('Y-m-d H:i:s', time() + ONBOARDING_INVITE_HOURS * 3600), 'created_at' => now(),
    ]);
    return base_url() . '/index.php?' . http_build_query(['p' => 'reset', 'token' => $token]);
}

/** The latest invite for the person: [created_at, expires_at, used_at] or null. */
function onboarding_last_invite(int $userId): ?array
{
    return row("SELECT created_at, expires_at, used_at FROM password_resets WHERE user_id = ? AND kind = 'invite' ORDER BY id DESC LIMIT 1", [$userId]);
}

/** Email the invite. Returns null when sent, or an error message (the caller can show the link instead). */
function onboarding_send_invite(array $person, ?string $joiningDate = null): ?string
{
    if (!mail_configured()) {
        return t('Email is not set up yet. Ask the administrator to fill in Settings → Email.');
    }
    $link = onboarding_invite_link((int)$person['id']);
    $company = setting('company_name', APP_NAME);
    $inviter = user()['name'] ?? $company;
    $err = with_lang($person['lang'] ?? null, function () use ($person, $link, $company, $inviter, $joiningDate) {
        $html = '<p>' . e(t('Hello :name,', ['name' => $person['name']])) . '</p>'
            . '<p>' . e(t(':inviter has set up your account at :company. Click the button below to choose your password. The link works for 3 days.', ['inviter' => $inviter, 'company' => $company])) . '</p>'
            . '<p><a href="' . e($link) . '" style="display:inline-block;background:#1f3a5f;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">' . e(t('Set your password')) . '</a></p>'
            . '<p>' . e(t('You will log in with this email address: :email', ['email' => $person['email']])) . '</p>'
            . ($joiningDate ? '<p>' . e(t('Your first day: :date', ['date' => fmt_date($joiningDate)])) . '</p>' : '')
            . '<p>' . e(t('After you log in, open My onboarding to see what to do in your first days.')) . '</p>';
        return send_mail($person['email'], t('Welcome to :company', ['company' => $company]), $html);
    });
    log_notification('onboarding_invite', 'email', (int)$person['id'], today(), null, $person['email'], $err);
    if (!$err) {
        audit('user', (int)$person['id'], $person['name'], 'invite');
    }
    return $err;
}

/** Tell the new joiner's manager what is coming and what they need to do. */
function onboarding_notify_manager(int $caseId): void
{
    $case = onboarding_case($caseId);
    $manager = $case && $case['reports_to'] ? row('SELECT id, name, email, lang FROM users WHERE id = ? AND is_active = 1', [$case['reports_to']]) : null;
    if (!$manager || !mail_configured()) {
        return;
    }
    $mine = array_filter(onboarding_tasks($caseId), fn($t) => $t['owner'] === 'manager');
    $link = base_url() . '/index.php?' . http_build_query(['p' => 'onboarding', 'a' => 'view', 'id' => $caseId]);
    $err = with_lang($manager['lang'], function () use ($case, $manager, $mine, $link) {
        $isExit = $case['kind'] === 'offboarding';
        $subject = $isExit
            ? t(':name is leaving: last working day :date', ['name' => $case['name'], 'date' => fmt_date($case['start_date'])])
            : t(':name joins your team on :date', ['name' => $case['name'], 'date' => fmt_date($case['start_date'])]);
        $html = '<p>' . e(t('Hello :name,', ['name' => $manager['name']])) . '</p><p>' . e($subject) . '</p>';
        if ($mine) {
            $html .= '<p>' . e(t('Your steps on the checklist:')) . '</p><ul>';
            foreach ($mine as $t) {
                $html .= '<li>' . e($t['title']) . ($t['due_date'] ? ' (' . e(t('by :date', ['date' => fmt_date($t['due_date'])])) . ')' : '') . '</li>';
            }
            $html .= '</ul>';
        }
        $html .= '<p><a href="' . e($link) . '">' . e(t('Open the checklist')) . '</a></p>';
        return send_mail($manager['email'], $subject, $html);
    });
    log_notification('onboarding_manager', 'email', (int)$manager['id'], today(), $caseId, $manager['email'], $err);
}
