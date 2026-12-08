<?php
/**
 * Team chat. See app/chat.php for who can see what.
 *   chat                     conversation list (+ c=<id> opens a conversation)
 *   chat&a=poll|history      new / older messages as JSON (assets/js/chat.js)
 *   chat&a=badge             unread count for the menu badge (every page)
 *   chat&a=post|edit|delete  messages
 *   chat&a=dm&user=          open a direct message
 *   chat&a=project&id=       open a project's chat
 *   chat&a=create|settings   channels; join, leave, mute, archive, unarchive, add_member, remove_member
 *   chat&a=browse|search
 */
declare(strict_types=1);

chat_require_use();

$conv = fn(int $id, array $extra = []) => url('chat', ['c' => $id] + $extra);

/** A message the signed-in person may see, with its conversation. */
$messageOr404 = function (int $id): array {
    $m = row('SELECT * FROM chat_messages WHERE id = ?', [$id]) ?? abort(404);
    return [$m, chat_channel_or_404((int)$m['channel_id'])];
};

/** Who may write: members of a live conversation; DMs only while the other person is active. */
$canWrite = function (array $c, ?array $member): bool {
    if (!$member || $c['archived_at']) {
        return false;
    }
    return $c['type'] !== 'dm' || !empty($c['dm_user']['is_active']);
};

/** Sends JSON for script calls, otherwise goes back to the conversation with a message. */
$reply = function (array $json, ?string $error, string $to) {
    if (is_ajax()) {
        json_out($error ? ['ok' => false, 'error' => $error] : ['ok' => true] + $json, $error ? 422 : 200);
    }
    if ($error) {
        flash('danger', $error);
    }
    redirect($to);
};

switch ($action) {
    case 'badge':
        session_write_close();
        json_out(['ok' => true, 'total' => chat_menu_badge()]);

    case 'poll':
        $c = chat_channel_or_404((int)input('c'));
        $after = max(0, (int)input('after'));
        $since = (string)input('since', '');
        $since = preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $since) ? $since : now();
        $ts = now();
        session_write_close();
        $new = chat_messages((int)$c['id'], 'm.id > ?', [$after], 'm.id ASC', 100);
        $changed = $after ? chat_messages((int)$c['id'], 'm.id <= ? AND m.updated_at >= ? AND (m.edited_at IS NOT NULL OR m.deleted_at IS NOT NULL)', [$after, $since], 'm.id ASC', 100) : [];
        if (input('read') && chat_member((int)$c['id'])) {
            chat_mark_read((int)$c['id']);
        }
        $out = ['ok' => true, 'ts' => $ts, 'messages' => chat_messages_json($new, $c), 'changed' => chat_messages_json($changed, $c), 'archived' => (bool)$c['archived_at']];
        if (input('side')) {
            $side = chat_sidebar();
            $out['unread'] = [];
            foreach ($side as $group) {
                foreach ($group as $s) {
                    $out['unread'][(int)$s['id']] = ['n' => $s['unread'], 'm' => $s['mentions']];
                }
            }
            $out['total'] = chat_unread_total($side);
        }
        json_out($out);

    case 'history':
        $c = chat_channel_or_404((int)input('c'));
        session_write_close();
        $older = chat_messages((int)$c['id'], 'm.id < ?', [(int)input('before')], 'm.id DESC', CHAT_PAGE_SIZE + 1);
        $more = count($older) > CHAT_PAGE_SIZE;
        if ($more) {
            array_shift($older);
        }
        json_out(['ok' => true, 'messages' => chat_messages_json($older, $c), 'more' => $more]);

    case 'post':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        if (!$canWrite($c, chat_member((int)$c['id']))) {
            abort(403);
        }
        [$id, $err] = chat_post($c, (string)($_POST['body'] ?? ''));
        $json = $id ? ['messages' => chat_messages_json(chat_messages((int)$c['id'], 'm.id = ?', [$id]), $c)] : [];
        $reply($json, $err, $conv((int)$c['id']));

    case 'edit':
        if (!is_post()) {
            abort(405);
        }
        [$m, $c] = $messageOr404((int)input('id'));
        if ((int)$m['user_id'] !== uid() || $m['deleted_at'] || $c['archived_at']) {
            abort(403);
        }
        $err = chat_edit($c, $m, (string)($_POST['body'] ?? ''));
        $json = $err ? [] : ['message' => chat_messages_json(chat_messages((int)$c['id'], 'm.id = ?', [$m['id']]), $c)[0]];
        $reply($json, $err, $conv((int)$c['id']));

    case 'delete':
        if (!is_post()) {
            abort(405);
        }
        [$m, $c] = $messageOr404((int)input('id'));
        $mine = (int)$m['user_id'] === uid();
        if ($m['deleted_at'] || $c['archived_at'] || (!$mine && ($c['type'] === 'dm' || !can('chat.moderate')))) {
            abort(403);
        }
        chat_delete($m);
        if (!$mine) {
            audit('channel', (int)$c['id'], $c['label'], 'remove_message', t('Message by :name', ['name' => user_name((int)$m['user_id'])]));
        }
        $reply(['message' => chat_messages_json(chat_messages((int)$c['id'], 'm.id = ?', [$m['id']]), $c)[0]], null, $conv((int)$c['id']));

    case 'dm':
        $other = (int)input('user');
        if (!isset(chat_people()[$other])) {
            flash('warning', t('This person cannot use chat.'));
            redirect(url('chat'));
        }
        redirect($conv((int)chat_dm_channel($other)['id']));

    case 'project':
        $project = find_project_or_404((int)input('id'));
        $c = chat_project_channel((int)$project['id']);
        chat_add_member((int)$c['id'], uid());
        redirect($conv((int)$c['id']));

    case 'join':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        if ($c['type'] === 'dm' || $c['archived_at']) {
            abort(403);
        }
        chat_add_member((int)$c['id'], uid());
        redirect($conv((int)$c['id']));

    case 'leave':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        if (!chat_can_leave($c, chat_member((int)$c['id']))) {
            abort(403);
        }
        q('DELETE FROM chat_members WHERE channel_id = ? AND user_id = ?', [$c['id'], uid()]);
        flash('success', t('You left :name.', ['name' => $c['label']]));
        redirect(url('chat'));

    case 'mute':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        $member = chat_member((int)$c['id']) ?? abort(403);
        update('chat_members', ['muted' => $member['muted'] ? 0 : 1], ['channel_id' => $c['id'], 'user_id' => uid()]);
        redirect($conv((int)$c['id']));

    case 'archive':
    case 'unarchive':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        if (!chat_can_admin($c) || $c['is_default']) {
            abort(403);
        }
        update('chat_channels', ['archived_at' => $action === 'archive' ? now() : null], ['id' => $c['id']]);
        audit('channel', (int)$c['id'], '#' . $c['name'], $action);
        flash('success', $action === 'archive' ? t('Channel archived. Its messages can still be read.') : t('Channel restored.'));
        redirect($conv((int)$c['id']));

    case 'add_member':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        // Any member of a private channel may add people (as in Slack); public channels are open to everyone anyway.
        if ($c['type'] !== 'channel' || !$c['is_private'] || $c['archived_at'] || !chat_member((int)$c['id'])) {
            abort(403);
        }
        $added = [];
        foreach ((array)($_POST['members'] ?? []) as $pid) {
            $pid = (int)$pid;
            if (isset(chat_people()[$pid]) && !chat_member((int)$c['id'], $pid)) {
                chat_add_member((int)$c['id'], $pid);
                $added[] = chat_people()[$pid]['name'];
            }
        }
        if ($added) {
            audit('channel', (int)$c['id'], '#' . $c['name'], 'add_member', implode(', ', $added));
            flash('success', t('Added: :names', ['names' => implode(', ', $added)]));
        }
        redirect(url('chat', ['a' => 'settings', 'c' => $c['id']]));

    case 'remove_member':
        if (!is_post()) {
            abort(405);
        }
        $c = chat_channel_or_404((int)input('c'));
        $who = (int)input('user');
        if (!chat_can_admin($c) || !$c['is_private'] || $who === uid()) {
            abort(403);
        }
        if (q('DELETE FROM chat_members WHERE channel_id = ? AND user_id = ?', [$c['id'], $who])->rowCount()) {
            audit('channel', (int)$c['id'], '#' . $c['name'], 'remove_member', user_name($who));
        }
        redirect(url('chat', ['a' => 'settings', 'c' => $c['id']]));

    case 'create':
    case 'settings':
        $c = null;
        if ($action === 'create') {
            require_perm('chat.create_channel');
        } else {
            $c = chat_channel_or_404((int)input('c'));
            if ($c['type'] !== 'channel') {
                abort(404);
            }
        }
        $canAdmin = $c === null || chat_can_admin($c);
        if (is_post()) {
            if (!$canAdmin || ($c && $c['archived_at'])) {
                abort(403);
            }
            $name = chat_clean_name((string)input('name', ''));
            $topic = mb_substr((string)input('topic', ''), 0, 250);
            $error = null;
            if ($name === null) {
                $error = t('Enter a channel name (letters, numbers and dashes).');
            } elseif (val('SELECT COUNT(*) FROM chat_channels WHERE name = ? AND id <> ?', [$name, $c['id'] ?? 0])) {
                $error = t('A channel with this name already exists.');
            }
            if ($error) {
                remember_old();
                flash('danger', $error);
                redirect($c ? url('chat', ['a' => 'settings', 'c' => $c['id']]) : url('chat', ['a' => 'create']));
            }
            if ($c) {
                update('chat_channels', ['name' => $name, 'topic' => $topic !== '' ? $topic : null], ['id' => $c['id']]);
                audit_diff('channel', (int)$c['id'], '#' . $name, ['name' => $c['name'], 'topic' => $c['topic']], ['name' => $name, 'topic' => $topic !== '' ? $topic : null]);
                flash('success', t('Channel saved.'));
                redirect($conv((int)$c['id']));
            }
            $private = input('is_private') ? 1 : 0;
            $id = insert('chat_channels', [
                'type' => 'channel', 'name' => $name, 'topic' => $topic !== '' ? $topic : null, 'is_private' => $private,
                'created_by' => uid(), 'created_at' => now(),
            ]);
            chat_add_member($id, uid());
            foreach ((array)($_POST['members'] ?? []) as $pid) {
                if (isset(chat_people()[(int)$pid])) {
                    chat_add_member($id, (int)$pid);
                }
            }
            audit('channel', $id, '#' . $name, 'create', $private ? t('Private channel') : t('Public channel'));
            redirect($conv($id));
        }
        render('chat/index', [
            'pageTitle' => t('Chat'), 'pane' => 'form', 'c' => $c, 'canAdmin' => $canAdmin,
            'members' => $c ? chat_members_list((int)$c['id']) : [],
            'isMember' => $c ? chat_member((int)$c['id']) !== null : true,
            'sidebar' => chat_sidebar(),
        ]);
        break;

    case 'browse':
        chat_sync();
        $channels = rows(
            "SELECT c.*, (SELECT COUNT(*) FROM chat_members m WHERE m.channel_id = c.id) AS member_count,
                    EXISTS (SELECT 1 FROM chat_members m WHERE m.channel_id = c.id AND m.user_id = ?) AS joined
             FROM chat_channels c
             WHERE c.type = 'channel' AND (c.is_private = 0 OR EXISTS (SELECT 1 FROM chat_members m WHERE m.channel_id = c.id AND m.user_id = ?))
             ORDER BY c.archived_at IS NOT NULL, c.name",
            [uid(), uid()]
        );
        render('chat/index', ['pageTitle' => t('Chat'), 'pane' => 'browse', 'channels' => $channels, 'sidebar' => chat_sidebar()]);
        break;

    case 'search':
        $term = mb_substr((string)input('q', ''), 0, 100);
        $results = [];
        if (mb_strlen($term) >= 2) {
            // Only conversations the person belongs to (plus project chats they can see).
            [$scope, $sp] = project_scope('p');
            $results = rows(
                "SELECT m.*, u.name AS user_name, c.type, c.name AS channel_name, c.is_private, p.name AS project_name, c.id AS cid
                 FROM chat_messages m
                 JOIN chat_channels c ON c.id = m.channel_id
                 JOIN chat_members cm ON cm.channel_id = c.id AND cm.user_id = ?
                 LEFT JOIN projects p ON p.id = c.project_id
                 LEFT JOIN users u ON u.id = m.user_id
                 WHERE m.deleted_at IS NULL AND m.body LIKE ? AND (c.type <> 'project' OR $scope)
                 ORDER BY m.id DESC LIMIT 50",
                array_merge([uid(), '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term) . '%'], $sp)
            );
            $dmIds = array_unique(array_map(fn($r) => (int)$r['cid'], array_filter($results, fn($r) => $r['type'] === 'dm')));
            $dmNames = [];
            foreach ($dmIds as $dmId) {
                $dmNames[$dmId] = chat_decorate(['id' => $dmId, 'type' => 'dm'])['label'];
            }
            foreach ($results as &$r) {
                $r['label'] = match ($r['type']) {
                    'dm' => $dmNames[(int)$r['cid']] ?? '',
                    'project' => $r['project_name'],
                    default => '#' . $r['channel_name'],
                };
            }
            unset($r);
        }
        render('chat/index', [
            'pageTitle' => t('Chat'), 'pane' => 'search', 'term' => $term, 'results' => $results,
            'ctx' => chat_render_context($results), 'sidebar' => chat_sidebar(),
        ]);
        break;

    default:
        chat_sync();
        $cid = (int)input('c');
        if (!$cid) {
            render('chat/index', ['pageTitle' => t('Chat'), 'pane' => 'welcome', 'sidebar' => chat_sidebar()]);
            break;
        }
        $c = chat_channel_or_404($cid);
        $member = chat_member($cid);
        if (!$member && $c['type'] === 'project' && !$c['archived_at']) {
            chat_add_member($cid, uid());
            $member = chat_member($cid);
        }
        $at = (int)input('at'); // a search result: open there instead of at the newest messages
        if ($at) {
            $messages = chat_messages($cid, 'm.id >= ?', [$at], 'm.id ASC', 200);
            $hasMore = $messages && (bool)val('SELECT COUNT(*) FROM chat_messages WHERE channel_id = ? AND id < ?', [$cid, $messages[0]['id']]);
        } else {
            $messages = chat_messages($cid, '1=1', [], 'm.id DESC', CHAT_PAGE_SIZE + 1);
            $hasMore = count($messages) > CHAT_PAGE_SIZE;
            if ($hasMore) {
                array_shift($messages);
            }
        }
        $firstUnread = null;
        if ($member) {
            foreach ($messages as $m) {
                if ((int)$m['id'] > (int)$member['last_read_id'] && (int)$m['user_id'] !== uid()) {
                    $firstUnread = (int)$m['id'];
                    break;
                }
            }
            chat_mark_read($cid);
        }
        render('chat/index', [
            'pageTitle' => t('Chat'), 'pane' => 'conversation', 'c' => $c, 'member' => $member,
            'messages' => $messages, 'ctx' => chat_render_context($messages), 'hasMore' => $hasMore, 'firstUnread' => $firstUnread,
            'canWrite' => $canWrite($c, $member), 'canLeave' => chat_can_leave($c, $member),
            'candidates' => $member ? chat_mention_candidates($c) : [],
            'sidebar' => chat_sidebar(), 'extraScripts' => ['js/chat.js'],
        ]);
}
