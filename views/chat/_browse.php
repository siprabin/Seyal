<?php /** All public channels, plus private ones the person is in. Expects $channels. */ ?>
<div class="chat-pane-head">
  <?php require __DIR__ . '/_back.php'; ?>
  <h2 class="h6 m-0"><?= e(t('Browse channels')) ?></h2>
  <?php if (can('chat.create_channel')): ?><a class="btn btn-primary btn-sm ms-auto" href="<?= e(url('chat', ['a' => 'create'])) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('New channel')) ?></a><?php endif; ?>
</div>
<div class="chat-pane-scroll">
  <div class="list-group list-group-flush">
    <?php foreach ($channels as $ch): ?>
      <div class="list-group-item d-flex align-items-center gap-3">
        <i class="bi <?= $ch['is_private'] ? 'bi-lock' : 'bi-hash' ?> fs-5 text-muted"></i>
        <div class="flex-grow-1 min-w-0">
          <a class="fw-semibold text-decoration-none" href="<?= e(url('chat', ['c' => $ch['id']])) ?>"><?= e($ch['name']) ?></a>
          <?php if ($ch['archived_at']): ?><span class="badge bg-secondary-subtle text-secondary-emphasis ms-1"><?= e(t('Archived')) ?></span><?php endif; ?>
          <div class="small text-muted text-truncate"><?= e($ch['topic'] ?: ($ch['is_default'] ? t('Everyone is in this channel.') : '')) ?></div>
        </div>
        <span class="small text-muted text-nowrap"><i class="bi bi-people"></i> <?= (int)$ch['member_count'] ?></span>
        <?php if (!$ch['joined'] && !$ch['archived_at']): ?>
          <form method="post" action="<?= e(url('chat', ['a' => 'join', 'c' => $ch['id']])) ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-outline-primary btn-sm"><?= e(t('Join')) ?></button></form>
        <?php elseif ($ch['joined']): ?>
          <span class="small text-success text-nowrap"><i class="bi bi-check-lg"></i> <?= e(t('Joined')) ?></span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
