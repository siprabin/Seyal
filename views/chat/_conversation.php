<?php
/**
 * One open conversation. Expects $c (decorated), $member, $messages, $ctx, $hasMore, $firstUnread,
 * $canWrite, $canLeave, $candidates. assets/js/chat.js adds live updates, sending without reload,
 * editing, day separators and @mention suggestions.
 */
$lastId = $messages ? (int)end($messages)['id'] : 0;
$firstId = $messages ? (int)$messages[0]['id'] : 0;
$sub = match ($c['type']) {
    'dm' => $c['dm_user']['designation'] ?? '',
    'project' => t('Project chat: everyone who can see this project can read it.'),
    default => $c['topic'] ?: ($c['is_default'] ? t('Everyone is in this channel.') : ''),
};
$jsText = [
    'deleteConfirm' => t('Delete this message?'),
    'save' => t('Save'), 'cancel' => t('Cancel'),
    'sendFailed' => t('The message could not be sent. Please try again.'),
    'newMessages' => t('New messages'),
    'offline' => t('Connection lost. Retrying…'),
];
?>
<div class="chat-pane-head">
  <?php require __DIR__ . '/_back.php'; ?>
  <span class="chat-head-icon"><?= $c['type'] === 'dm' ? avatar($c['dm_user']['name']) : '<i class="bi ' . $c['icon'] . '"></i>' ?></span>
  <div class="min-w-0 flex-grow-1">
    <h2 class="h6 m-0 text-truncate"><?= e($c['label']) ?>
      <?php if ($c['archived_at']): ?><span class="badge bg-secondary-subtle text-secondary-emphasis ms-1"><?= e(t('Archived')) ?></span><?php endif; ?>
      <?php if ($c['type'] === 'dm' && empty($c['dm_user']['is_active'])): ?><span class="badge bg-secondary-subtle text-secondary-emphasis ms-1"><?= e(t('Deactivated')) ?></span><?php endif; ?>
    </h2>
    <?php if ($sub !== ''): ?><div class="small text-muted text-truncate"><?= e($sub) ?></div><?php endif; ?>
  </div>
  <div class="d-flex gap-1 flex-shrink-0">
    <?php if ($c['type'] === 'project'): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('projects', ['a' => 'view', 'id' => $c['project_id']])) ?>" title="<?= e(t('Open project')) ?>" aria-label="<?= e(t('Open project')) ?>"><i class="bi bi-box-arrow-up-right"></i></a>
    <?php endif; ?>
    <?php if ($member): ?>
      <form method="post" action="<?= e(url('chat', ['a' => 'mute', 'c' => $c['id']])) ?>" class="m-0"><?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-secondary" title="<?= e($member['muted'] ? t('Unmute') : t('Mute')) ?>" aria-label="<?= e($member['muted'] ? t('Unmute') : t('Mute')) ?>"><i class="bi <?= $member['muted'] ? 'bi-bell-slash' : 'bi-bell' ?>"></i></button>
      </form>
    <?php endif; ?>
    <?php if ($c['type'] === 'channel'): ?>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('chat', ['a' => 'settings', 'c' => $c['id']])) ?>" title="<?= e(t('Channel details')) ?>" aria-label="<?= e(t('Channel details')) ?>"><i class="bi bi-info-circle"></i></a>
    <?php endif; ?>
    <?php if ($canLeave): ?>
      <form method="post" action="<?= e(url('chat', ['a' => 'leave', 'c' => $c['id']])) ?>" class="m-0" data-confirm="<?= e(t('Leave this conversation?')) ?>"><?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-secondary" title="<?= e(t('Leave this chat')) ?>" aria-label="<?= e(t('Leave this chat')) ?>"><i class="bi bi-box-arrow-right"></i></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="chat-log" id="chat-log" role="log" aria-live="polite" aria-label="<?= e(t('Messages')) ?>"
     data-chat
     data-c="<?= (int)$c['id'] ?>" data-last="<?= $lastId ?>" data-first="<?= $firstId ?>" data-ts="<?= e(now()) ?>"
     data-member="<?= $member ? 1 : 0 ?>" data-me="<?= uid() ?>"
     data-poll-url="<?= e(url('chat', ['a' => 'poll'])) ?>" data-history-url="<?= e(url('chat', ['a' => 'history'])) ?>"
     data-post-url="<?= e(url('chat', ['a' => 'post', 'c' => $c['id']])) ?>" data-edit-url="<?= e(url('chat', ['a' => 'edit'])) ?>" data-delete-url="<?= e(url('chat', ['a' => 'delete'])) ?>"
     data-interval="<?= CHAT_POLL_MS ?>" data-text="<?= e(json_encode($jsText, JSON_UNESCAPED_UNICODE)) ?>">
  <?php if ($hasMore): ?>
    <div class="text-center py-2" data-chat-older-wrap><button type="button" class="btn btn-sm btn-light" data-chat-older><?= e(t('Show older messages')) ?></button></div>
  <?php endif; ?>
  <?php if (!$messages): ?>
    <div class="chat-empty py-5" data-chat-none>
      <i class="bi bi-chat-text fs-1 text-muted opacity-50"></i>
      <p class="text-muted mt-2 mb-0"><?= e($c['type'] === 'dm' ? t('This is the start of your conversation with :name.', ['name' => $c['label']]) : t('No messages yet. Say hello!')) ?></p>
    </div>
  <?php endif; ?>
  <?php foreach ($messages as $m): ?>
    <?php if ($firstUnread === (int)$m['id']): ?><div class="chat-divider chat-divider-new" data-chat-new-divider><span><?= e(t('New messages')) ?></span></div><?php endif; ?>
    <?= chat_message_html($m, $c, $ctx) ?>
  <?php endforeach; ?>
</div>

<div class="chat-composer">
  <?php if ($canWrite): ?>
    <form method="post" action="<?= e(url('chat', ['a' => 'post', 'c' => $c['id']])) ?>" data-chat-form class="position-relative">
      <?= csrf_field() ?>
      <div class="chat-suggest list-group shadow-sm d-none" data-chat-suggest role="listbox"></div>
      <div class="d-flex gap-2 align-items-end">
        <textarea name="body" class="form-control" rows="1" dir="auto" maxlength="<?= CHAT_MAX_LENGTH ?>" required data-chat-input
          placeholder="<?= e($c['type'] === 'dm' ? t('Message :name', ['name' => $c['label']]) : t('Message :name', ['name' => ($c['type'] === 'channel' ? '#' : '') . $c['label']])) ?>"
          aria-label="<?= e(t('Message')) ?>"></textarea>
        <button class="btn btn-primary" title="<?= e(t('Send')) ?>" aria-label="<?= e(t('Send')) ?>"><i class="bi bi-send"></i></button>
      </div>
      <div class="small text-muted mt-1 d-none d-md-block"><?= e(t('Enter to send, Shift+Enter for a new line. @ to mention, #123 for a task.')) ?></div>
      <div class="small text-danger mt-1 d-none" data-chat-error></div>
    </form>
    <script type="application/json" id="chat-mentions"><?= json_encode(array_map(fn($id, $name) => ['id' => (int)$id, 'name' => $name], array_keys($candidates), $candidates), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php elseif ($c['archived_at']): ?>
    <div class="d-flex align-items-center gap-2 text-muted small">
      <i class="bi bi-archive"></i> <?= e(t('This channel is archived. You can read it but not post.')) ?>
      <?php if (chat_can_admin($c)): ?>
        <form method="post" action="<?= e(url('chat', ['a' => 'unarchive', 'c' => $c['id']])) ?>" class="ms-auto m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= e(t('Restore channel')) ?></button></form>
      <?php endif; ?>
    </div>
  <?php elseif ($c['type'] === 'dm'): ?>
    <div class="text-muted small"><i class="bi bi-person-x"></i> <?= e(t('This person\'s account is deactivated, so you cannot send new messages.')) ?></div>
  <?php else: ?>
    <form method="post" action="<?= e(url('chat', ['a' => 'join', 'c' => $c['id']])) ?>" class="d-flex align-items-center gap-2 m-0"><?= csrf_field() ?>
      <span class="text-muted small"><?= e(t('You are reading this channel. Join it to post and get unread counts.')) ?></span>
      <button class="btn btn-primary btn-sm ms-auto"><?= e(t('Join channel')) ?></button>
    </form>
  <?php endif; ?>
</div>
