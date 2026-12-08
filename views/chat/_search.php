<?php /** Search results. Expects $term, $results, $ctx. */ ?>
<div class="chat-pane-head">
  <?php require __DIR__ . '/_back.php'; ?>
  <h2 class="h6 m-0 text-truncate"><?= e(t('Search messages')) ?><?= $term !== '' ? ': ' . e($term) : '' ?></h2>
</div>
<div class="chat-pane-scroll">
  <?php if (mb_strlen($term) < 2): ?>
    <p class="text-muted p-3 mb-0"><?= e(t('Type at least 2 letters in the search box.')) ?></p>
  <?php elseif (!$results): ?>
    <p class="text-muted p-3 mb-0"><?= e(t('No messages found.')) ?></p>
  <?php else: ?>
    <p class="small text-muted px-3 pt-3 mb-1"><?= e(t('Showing the newest :n matches in your conversations.', ['n' => count($results)])) ?></p>
    <div class="list-group list-group-flush">
      <?php foreach ($results as $r): ?>
        <a class="list-group-item list-group-item-action" href="<?= e(url('chat', ['c' => $r['cid'], 'at' => $r['id']]) . '#m' . (int)$r['id']) ?>">
          <div class="d-flex gap-2 small text-muted mb-1">
            <strong class="text-body"><?= e($r['user_name'] ?? t('Former user')) ?></strong>
            <span><?= e($r['label']) ?></span>
            <span class="ms-auto text-nowrap"><?= e(fmt_datetime($r['created_at'])) ?></span>
          </div>
          <div class="chat-text"><?= preg_replace('/' . preg_quote(e($term), '/') . '/iu', '<mark>$0</mark>', e(mb_strimwidth(chat_plain_text($r['body'], $ctx['names']), 0, 300, '…'))) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
