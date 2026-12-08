<?php
/**
 * Team chat: channels, one chat per project, and direct messages.
 *
 * Who sees what:
 *   - public channels: everyone who can chat (#general is the default channel everyone is in);
 *   - private channels and direct messages: their members only (no admin override);
 *   - project chats: everyone who can see the project. People on the project team
 *     (its manager and members) are added automatically.
 *
 * New messages arrive by polling (assets/js/chat.js): shared hosting has no WebSockets.
 */
declare(strict_types=1);

const CHAT_MAX_LENGTH  = 4000;
const CHAT_PAGE_SIZE   = 50;
const CHAT_RATE_LIMIT  = 30;   // messages per minute per person
const CHAT_POLL_MS     = 3500; // conversation open and in view
const CHAT_BADGE_MS    = 30000; // any other page

function chat_can_use(): bool
{
    return user() !== null && user()['role'] !== ROLE_CLIENT && can('chat.use');
}

function chat_require_use(): void
{
    if (!chat_can_use()) {
        abort(403);
    }
}

/** Active people who can chat: [id => row(id, name, designation)]. */
function chat_people(): array
{
    static $people = null;
    if ($people === null) {
        $people = [];
        foreach (rows(
            "SELECT u.id, u.name, u.designation FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1 AND r.slug <> 'client'
               AND (r.slug = 'super_admin' OR EXISTS (SELECT 1 FROM role_permissions rp WHERE rp.role_id = u.role_id AND rp.perm = 'chat.use'))
             ORDER BY u.name"
        ) as $p) {
            $people[(int)$p['id']] = $p;
        }
    }
    return $people;
}

function chat_member(int $channelId, ?int $userId = null): ?array
{
    return row('SELECT * FROM chat_members WHERE channel_id = ? AND user_id = ?', [$channelId, $userId ?? uid()]);
}

function chat_add_member(int $channelId, int $userId): void
{
    q(
        'INSERT IGNORE INTO chat_members (channel_id, user_id, last_read_id, muted, joined_at)
         VALUES (?, ?, (SELECT COALESCE(MAX(id), 0) FROM chat_messages WHERE channel_id = ?), 0, ?)',
        [$channelId, $userId, $channelId, now()]
    );
}

/** The project's manager and team members. */
function chat_project_team(int $projectId): array
{
    return array_map('intval', q(
        'SELECT user_id FROM project_members WHERE project_id = ?
         UNION SELECT manager_id FROM projects WHERE id = ? AND manager_id IS NOT NULL',
        [$projectId, $projectId]
    )->fetchAll(PDO::FETCH_COLUMN));
}

/** The chat of a project, created on first use. */
function chat_project_channel(int $projectId): array
{
    $c = row('SELECT * FROM chat_channels WHERE project_id = ?', [$projectId]);
    if (!$c) {
        q("INSERT IGNORE INTO chat_channels (type, project_id, created_at) VALUES ('project', ?, ?)", [$projectId, now()]);
        $c = row('SELECT * FROM chat_channels WHERE project_id = ?', [$projectId]);
    }
    return $c;
}

/**
 * Put the signed-in person in #general and in the chats of the active projects they are on the team of.
 * Cheap enough for every chat page; the layout runs it at most once a minute.
 */
function chat_sync(): void
{
    $id = uid();
    $now = now();
    q(
        "INSERT INTO chat_channels (type, project_id, created_at)
         SELECT 'project', p.id, ? FROM projects p
         WHERE p.status NOT IN ('completed', 'cancelled')
           AND (p.manager_id = ? OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = ?))
           AND NOT EXISTS (SELECT 1 FROM chat_channels c WHERE c.project_id = p.id)",
        [$now, $id, $id]
    );
    q(
        "INSERT IGNORE INTO chat_members (channel_id, user_id, last_read_id, muted, joined_at)
         SELECT c.id, ?, (SELECT COALESCE(MAX(m.id), 0) FROM chat_messages m WHERE m.channel_id = c.id), 0, ?
         FROM chat_channels c LEFT JOIN projects p ON p.id = c.project_id
         WHERE c.archived_at IS NULL AND (
             c.is_default = 1
             OR (c.type = 'project' AND p.status NOT IN ('completed', 'cancelled')
                 AND (p.manager_id = ? OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = ?)))
         )",
        [$id, $now, $id, $id]
    );
    $_SESSION['chat_synced'] = time();
}

/** May the signed-in person read this conversation? */
function chat_can_read(array $c): bool
{
    if (!chat_can_use()) {
        return false;
    }
    if ($c['type'] === 'project') {
        $p = row('SELECT * FROM projects WHERE id = ?', [$c['project_id']]);
        return $p && can_view_project($p);
    }
    if ($c['type'] === 'dm' || $c['is_private']) {
        return chat_member((int)$c['id']) !== null;
    }
    return true;
}

/** Channel admin: whoever created it, or a chat moderator. Not for project chats or DMs. */
function chat_can_admin(array $c): bool
{
    return $c['type'] === 'channel' && ((int)$c['created_by'] === uid() || can('chat.moderate'));
}

/** Can the signed-in person leave? Not #general, not a DM, not a project they are on the team of. */
function chat_can_leave(array $c, ?array $member): bool
{
    if (!$member || $c['is_default'] || $c['type'] === 'dm') {
        return false;
    }
    return $c['type'] !== 'project' || !in_array(uid(), chat_project_team((int)$c['project_id']), true);
}

/** The conversation, with display fields, or 404/403. */
function chat_channel_or_404(int $id): array
{
    $c = row('SELECT * FROM chat_channels WHERE id = ?', [$id]) ?? abort(404);
    if (!chat_can_read($c)) {
        abort(403);
    }
    return chat_decorate($c);
}

/** Add label, icon and (for DMs) the other person. */
function chat_decorate(array $c): array
{
    $c['dm_user'] = null;
    if ($c['type'] === 'dm') {
        $other = row(
            'SELECT u.id, u.name, u.designation, u.is_active FROM chat_members m JOIN users u ON u.id = m.user_id
             WHERE m.channel_id = ? AND m.user_id <> ? LIMIT 1',
            [$c['id'], uid()]
        );
        $c['dm_user'] = $other ?: ['id' => uid(), 'name' => user()['name'], 'designation' => user()['designation'], 'is_active' => 1];
        $c['label'] = $other ? $other['name'] : t(':name (you)', ['name' => user()['name']]);
        $c['icon'] = null;
    } elseif ($c['type'] === 'project') {
        $c['project'] = row('SELECT * FROM projects WHERE id = ?', [$c['project_id']]);
        $c['label'] = $c['project']['name'] ?? '';
        $c['icon'] = 'bi-kanban';
    } else {
        $c['label'] = $c['name'];
        $c['icon'] = $c['is_private'] ? 'bi-lock' : 'bi-hash';
    }
    return $c;
}

/**
 * The signed-in person's conversations with unread counts, grouped:
 * ['channels' => [...], 'projects' => [...], 'dms' => [...]].
 */
function chat_sidebar(): array
{
    $id = uid();
    [$scope, $sp] = project_scope('p');
    $list = rows(
        "SELECT c.*, cm.last_read_id, cm.muted, p.name AS project_name, p.status AS project_status,
                ou.id AS dm_user_id, ou.name AS dm_user_name, ou.is_active AS dm_user_active,
                (SELECT COUNT(*) FROM chat_messages m WHERE m.channel_id = c.id AND m.id > cm.last_read_id
                    AND m.deleted_at IS NULL AND (m.user_id IS NULL OR m.user_id <> ?)) AS unread,
                (SELECT COUNT(*) FROM chat_mentions mn JOIN chat_messages m ON m.id = mn.message_id
                  WHERE mn.user_id = ? AND m.channel_id = c.id AND m.id > cm.last_read_id AND m.deleted_at IS NULL) AS mentions
         FROM chat_members cm
         JOIN chat_channels c ON c.id = cm.channel_id
         LEFT JOIN projects p ON p.id = c.project_id
         LEFT JOIN chat_members om ON c.type = 'dm' AND om.channel_id = c.id AND om.user_id <> cm.user_id
         LEFT JOIN users ou ON ou.id = om.user_id
         WHERE cm.user_id = ? AND c.archived_at IS NULL AND (c.type <> 'project' OR $scope)",
        array_merge([$id, $id, $id], $sp)
    );
    $out = ['channels' => [], 'projects' => [], 'dms' => []];
    foreach ($list as $c) {
        $c['unread'] = (int)$c['unread'];
        $c['mentions'] = (int)$c['mentions'];
        if ($c['type'] === 'dm') {
            $c['label'] = $c['dm_user_id'] ? $c['dm_user_name'] : t(':name (you)', ['name' => user()['name']]);
            $out['dms'][] = $c;
        } elseif ($c['type'] === 'project') {
            // Finished projects drop out of the list unless something new was said.
            if (in_array($c['project_status'], ['completed', 'cancelled'], true) && !$c['unread']) {
                continue;
            }
            $c['label'] = $c['project_name'];
            $out['projects'][] = $c;
        } else {
            $c['label'] = $c['name'];
            $out['channels'][] = $c;
        }
    }
    $byLabel = fn($a, $b) => strcasecmp((string)$a['label'], (string)$b['label']);
    usort($out['channels'], fn($a, $b) => ($b['is_default'] <=> $a['is_default']) ?: $byLabel($a, $b));
    usort($out['projects'], $byLabel);
    usort($out['dms'], fn($a, $b) => strcmp((string)$b['last_message_at'], (string)$a['last_message_at']) ?: $byLabel($a, $b));
    return $out;
}

/** Unread count for the menu badge: muted conversations count only when someone mentions you. */
function chat_unread_total(?array $sidebar = null): int
{
    $sidebar = $sidebar ?? chat_sidebar();
    $n = 0;
    foreach ($sidebar as $group) {
        foreach ($group as $c) {
            $n += $c['muted'] ? $c['mentions'] : $c['unread'];
        }
    }
    return $n;
}

/** Badge shown in the main menu. Joins new project chats at most once a minute. */
function chat_menu_badge(): int
{
    if (!chat_can_use()) {
        return 0;
    }
    if (($_SESSION['chat_synced'] ?? 0) < time() - 60) {
        chat_sync();
    }
    return chat_unread_total();
}

/** Find or create the direct message between the signed-in person and $otherId. */
function chat_dm_channel(int $otherId): array
{
    $a = min(uid(), $otherId);
    $b = max(uid(), $otherId);
    $key = $a . ':' . $b;
    $c = row('SELECT * FROM chat_channels WHERE dm_key = ?', [$key]);
    if (!$c) {
        q("INSERT IGNORE INTO chat_channels (type, dm_key, created_by, created_at) VALUES ('dm', ?, ?, ?)", [$key, uid(), now()]);
        $c = row('SELECT * FROM chat_channels WHERE dm_key = ?', [$key]);
    }
    chat_add_member((int)$c['id'], $a);
    chat_add_member((int)$c['id'], $b);
    return $c;
}

/**
 * People who can be @mentioned in this conversation: [id => name].
 * In #general and project chats people who have not opened Seyal since are added when mentioned.
 */
function chat_mention_candidates(array $c): array
{
    // In ordinary channels only members are suggested (they are the ones who will see it).
    if ($c['type'] === 'dm' || ($c['type'] === 'channel' && !$c['is_default'])) {
        return q(
            'SELECT u.id, u.name FROM chat_members m JOIN users u ON u.id = m.user_id
             WHERE m.channel_id = ? AND u.is_active = 1 ORDER BY u.name',
            [$c['id']]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $people = array_map(fn($p) => $p['name'], chat_people());
    if ($c['type'] === 'project') {
        $people = array_intersect_key($people, array_flip(chat_project_team((int)$c['project_id'])));
    }
    return $people;
}

/** Normalise a typed channel name: "Sales Team" -> "sales-team". Null if not usable. */
function chat_clean_name(string $name): ?string
{
    $name = mb_strtolower(trim($name));
    $name = preg_replace('/^#+/u', '', $name);
    $name = preg_replace('/[\s_]+/u', '-', $name);
    $name = preg_replace('/[^\p{L}\p{M}\p{N}-]/u', '', $name);
    $name = trim((string)preg_replace('/-+/', '-', $name), '-');
    return ($name !== '' && mb_strlen($name) <= 60) ? $name : null;
}

/**
 * Turn "@Full Name" into a mention token <@id> for the people who can be mentioned here.
 * Returns [body, mentioned user ids].
 */
function chat_encode_mentions(string $body, array $candidates): array
{
    // Nobody can forge a mention token by typing one.
    $body = str_replace('<@', '< @', $body);
    uasort($candidates, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $ids = [];
    foreach ($candidates as $id => $name) {
        $pattern = '/(?<![\p{L}\p{N}])@' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/iu';
        $body = preg_replace_callback($pattern, function () use ($id, &$ids) {
            $ids[(int)$id] = true;
            return '<@' . (int)$id . '>';
        }, $body);
    }
    return [$body, array_keys($ids)];
}

/** The stored text with mention tokens turned back into "@Name" (for editing). */
function chat_plain_text(string $body, array $names): string
{
    return preg_replace_callback('/<@(\d+)>/', fn($m) => '@' . ($names[(int)$m[1]] ?? t('someone')), $body);
}

/** Who sent what in the last minute: true when over the limit. */
function chat_rate_limited(): bool
{
    return (int)val(
        'SELECT COUNT(*) FROM chat_messages WHERE user_id = ? AND created_at > ?',
        [uid(), date('Y-m-d H:i:s', time() - 60)]
    ) >= CHAT_RATE_LIMIT;
}

/** Validate and store a message. Returns [message id, null] or [null, error]. */
function chat_post(array $c, string $text): array
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') {
        return [null, t('Type a message first.')];
    }
    if (mb_strlen($text) > CHAT_MAX_LENGTH) {
        return [null, t('Messages can be at most :n characters.', ['n' => CHAT_MAX_LENGTH])];
    }
    if (chat_rate_limited()) {
        return [null, t('You are sending messages too quickly. Please wait a moment.')];
    }
    [$body, $mentioned] = chat_encode_mentions($text, chat_mention_candidates($c));
    if ($c['is_default'] || $c['type'] === 'project') {
        foreach ($mentioned as $m) {
            chat_add_member((int)$c['id'], $m); // before the message, so it counts as unread for them
        }
    }
    $now = now();
    $id = insert('chat_messages', [
        'channel_id' => $c['id'], 'user_id' => uid(), 'body' => $body, 'created_at' => $now, 'updated_at' => $now,
    ]);
    foreach ($mentioned as $m) {
        if ($m !== uid()) {
            q('INSERT IGNORE INTO chat_mentions (message_id, user_id) VALUES (?, ?)', [$id, $m]);
        }
    }
    update('chat_channels', ['last_message_at' => $now], ['id' => $c['id']]);
    q('UPDATE chat_members SET last_read_id = GREATEST(last_read_id, ?) WHERE channel_id = ? AND user_id = ?', [$id, $c['id'], uid()]);
    return [$id, null];
}

/** Change the text of a message (mentions are worked out again). */
function chat_edit(array $c, array $m, string $text): ?string
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') {
        return t('Type a message first.');
    }
    if (mb_strlen($text) > CHAT_MAX_LENGTH) {
        return t('Messages can be at most :n characters.', ['n' => CHAT_MAX_LENGTH]);
    }
    [$body, $mentioned] = chat_encode_mentions($text, chat_mention_candidates($c));
    $now = now();
    update('chat_messages', ['body' => $body, 'edited_at' => $now, 'updated_at' => $now], ['id' => $m['id']]);
    q('DELETE FROM chat_mentions WHERE message_id = ?', [$m['id']]);
    foreach ($mentioned as $u) {
        if ($u !== (int)$m['user_id']) {
            q('INSERT IGNORE INTO chat_mentions (message_id, user_id) VALUES (?, ?)', [$m['id'], $u]);
        }
    }
    return null;
}

/** Remove a message: the text is wiped, a "deleted" line stays so the conversation still reads. */
function chat_delete(array $m): void
{
    $now = now();
    update('chat_messages', ['body' => '', 'deleted_at' => $now, 'updated_at' => $now], ['id' => $m['id']]);
    q('DELETE FROM chat_mentions WHERE message_id = ?', [$m['id']]);
}

/** Messages of a conversation with sender names. $where is extra SQL on alias m. */
function chat_messages(int $channelId, string $where = '1=1', array $params = [], string $order = 'm.id DESC', int $limit = CHAT_PAGE_SIZE): array
{
    $list = rows(
        "SELECT m.*, u.name AS user_name FROM chat_messages m LEFT JOIN users u ON u.id = m.user_id
         WHERE m.channel_id = ? AND $where ORDER BY $order LIMIT " . (int)$limit,
        array_merge([$channelId], $params)
    );
    usort($list, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);
    return $list;
}

/**
 * What the messages need to be shown: names of mentioned people and the tasks (#123) the reader may open.
 */
function chat_render_context(array $messages): array
{
    $userIds = [];
    $taskIds = [];
    foreach ($messages as $m) {
        if (preg_match_all('/<@(\d+)>/', (string)$m['body'], $mm)) {
            foreach ($mm[1] as $x) {
                $userIds[(int)$x] = true;
            }
        }
        if (preg_match_all('/(?<![\p{L}\p{N}&])#(\d{1,9})\b/u', (string)$m['body'], $mm)) {
            foreach ($mm[1] as $x) {
                $taskIds[(int)$x] = true;
            }
        }
    }
    $names = $userIds ? q('SELECT id, name FROM users WHERE id IN (' . in_list(array_keys($userIds)) . ')', array_keys($userIds))->fetchAll(PDO::FETCH_KEY_PAIR) : [];
    $tasks = [];
    if ($taskIds) {
        [$scope, $sp] = project_scope('p');
        $tasks = q(
            'SELECT t.id, t.title FROM tasks t JOIN projects p ON p.id = t.project_id WHERE t.id IN (' . in_list(array_keys($taskIds)) . ") AND $scope",
            array_merge(array_keys($taskIds), $sp)
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return ['names' => $names, 'tasks' => $tasks];
}

/**
 * Message text to HTML. Supports ```code blocks```, `code`, *bold*, _italic_, links,
 * @mentions and #123 task links. Everything else is escaped.
 */
function chat_format(string $body, array $ctx): string
{
    $out = '';
    $parts = preg_split('/```\n?(.*?)```/s', $body, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $part) {
        if ($i % 2) {
            $out .= '<pre class="chat-code">' . e(rtrim($part, "\n")) . '</pre>';
            continue;
        }
        $inline = preg_split('/`([^`\n]+)`/', $part, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($inline as $j => $piece) {
            $out .= $j % 2 ? '<code>' . e($piece) . '</code>' : chat_format_text($piece, $ctx);
        }
    }
    return $out;
}

function chat_format_text(string $text, array $ctx): string
{
    $re = '~(?<url>https?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]])'
        . '|(?<mention><@(?<uid>\d+)>)'
        . '|(?<task>(?<![\p{L}\p{N}&])#(?<tid>\d{1,9})\b)'
        . '|(?<bold>(?<![\p{L}\p{N}*])\*(?=\S)(?<btext>[^*\n]*?\S)\*(?![\p{L}\p{N}*]))'
        . '|(?<ital>(?<![\p{L}\p{N}_])_(?=\S)(?<itext>[^_\n]*?\S)_(?![\p{L}\p{N}_]))~u';
    if (!preg_match_all($re, $text, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL)) {
        return nl2br(e($text), false);
    }
    $out = '';
    $pos = 0;
    foreach ($all as $m) {
        [$whole, $at] = $m[0];
        $out .= nl2br(e(substr($text, $pos, $at - $pos)), false);
        $pos = $at + strlen($whole);
        if ($m['url'][0] !== null) {
            $out .= '<a href="' . e($whole) . '" target="_blank" rel="noopener noreferrer nofollow">' . e($whole) . '</a>';
        } elseif ($m['mention'][0] !== null) {
            $uid = (int)$m['uid'][0];
            $out .= '<span class="chat-mention' . ($uid === uid() ? ' me' : '') . '">@' . e($ctx['names'][$uid] ?? t('someone')) . '</span>';
        } elseif ($m['task'][0] !== null) {
            $tid = (int)$m['tid'][0];
            $out .= isset($ctx['tasks'][$tid])
                ? '<a href="' . e(url('tasks', ['a' => 'view', 'id' => $tid])) . '" class="chat-task" title="' . e($ctx['tasks'][$tid]) . '"><i class="bi bi-check2-square"></i> ' . e($ctx['tasks'][$tid]) . '</a>'
                : e($whole);
        } elseif ($m['bold'][0] !== null) {
            $out .= '<strong>' . e($m['btext'][0]) . '</strong>';
        } else {
            $out .= '<em>' . e($m['itext'][0]) . '</em>';
        }
    }
    return $out . nl2br(e(substr($text, $pos)), false);
}

/** "Today", "Yesterday" or the date: shown between days in a conversation. */
function chat_day_label(string $dt): string
{
    $d = substr($dt, 0, 10);
    if ($d === today()) {
        return t('Today');
    }
    if ($d === date('Y-m-d', strtotime('-1 day'))) {
        return t('Yesterday');
    }
    return fmt_date($d);
}

/** One message as HTML. $c is the conversation, $ctx from chat_render_context(). */
function chat_message_html(array $m, array $c, array $ctx): string
{
    $mine = (int)$m['user_id'] === uid();
    $deleted = $m['deleted_at'] !== null;
    $mentioned = !$deleted && str_contains((string)$m['body'], '<@' . uid() . '>');
    $name = $m['user_name'] ?? t('Former user');
    $canEdit = $mine && !$deleted && !$c['archived_at'];
    $canDelete = !$deleted && !$c['archived_at'] && ($mine || ($c['type'] !== 'dm' && can('chat.moderate')));
    $cls = 'chat-msg' . ($mine ? ' mine' : '') . ($mentioned ? ' mentioned' : '') . ($deleted ? ' deleted' : '');
    $h = '<div class="' . $cls . '" id="m' . (int)$m['id'] . '" data-id="' . (int)$m['id'] . '" data-user="' . (int)$m['user_id'] . '"'
        . ' data-ts="' . strtotime($m['created_at']) . '" data-day="' . e(substr($m['created_at'], 0, 10)) . '" data-day-label="' . e(chat_day_label($m['created_at'])) . '">'
        . '<div class="chat-avatar">' . avatar($name) . '</div>'
        . '<div class="chat-main">'
        . '<div class="chat-meta"><strong class="chat-name">' . e($name) . '</strong> '
        . '<time datetime="' . e(date('c', strtotime($m['created_at']))) . '" title="' . e(fmt_datetime($m['created_at'])) . '">' . e(date('h:i A', strtotime($m['created_at']))) . '</time>'
        . ($m['edited_at'] && !$deleted ? ' <span class="chat-edited" title="' . e(fmt_datetime($m['edited_at'])) . '">' . e(t('(edited)')) . '</span>' : '')
        . '</div>';
    if ($deleted) {
        $h .= '<div class="chat-text text-muted fst-italic">' . e(t('This message was deleted.')) . '</div>';
    } else {
        $h .= '<div class="chat-text" dir="auto">' . chat_format((string)$m['body'], $ctx) . '</div>';
    }
    $h .= '</div>';
    if ($canEdit || $canDelete) {
        $h .= '<div class="chat-actions">';
        if ($canEdit) {
            $h .= '<button type="button" class="btn btn-sm btn-light" data-chat-edit title="' . e(t('Edit')) . '" aria-label="' . e(t('Edit')) . '"><i class="bi bi-pencil"></i></button>'
                . '<template class="chat-raw">' . e(chat_plain_text((string)$m['body'], $ctx['names'])) . '</template>';
        }
        if ($canDelete) {
            $h .= '<button type="button" class="btn btn-sm btn-light text-danger" data-chat-delete title="' . e(t('Delete')) . '" aria-label="' . e(t('Delete')) . '"><i class="bi bi-trash"></i></button>';
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}

/** Messages as [{id, html}] for the browser. */
function chat_messages_json(array $messages, array $c): array
{
    $ctx = chat_render_context($messages);
    return array_map(fn($m) => ['id' => (int)$m['id'], 'html' => chat_message_html($m, $c, $ctx)], $messages);
}

/** Mark everything up to $upTo (default: the newest message) as read. */
function chat_mark_read(int $channelId, ?int $upTo = null): void
{
    $upTo = $upTo ?? (int)val('SELECT COALESCE(MAX(id), 0) FROM chat_messages WHERE channel_id = ?', [$channelId]);
    q('UPDATE chat_members SET last_read_id = GREATEST(last_read_id, ?) WHERE channel_id = ? AND user_id = ?', [$upTo, $channelId, uid()]);
}

/** Members of a conversation, for the channel settings page. */
function chat_members_list(int $channelId): array
{
    return rows(
        'SELECT u.id, u.name, u.designation, u.is_active, m.joined_at FROM chat_members m JOIN users u ON u.id = m.user_id
         WHERE m.channel_id = ? ORDER BY u.name',
        [$channelId]
    );
}
