<?php /** Nothing open yet. */ ?>
<div class="chat-empty">
  <i class="bi bi-chat-dots display-5 text-primary opacity-50"></i>
  <h2 class="h5 mt-3"><?= e(t('Team chat')) ?></h2>
  <p class="text-muted mb-3"><?= e(t('Pick a channel, a project or a person on the left. Everyone is in #general.')) ?></p>
  <div class="d-flex flex-wrap gap-2 justify-content-center">
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#chatPeople"><i class="bi bi-person-plus"></i> <?= e(t('New message')) ?></button>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('chat', ['a' => 'browse'])) ?>"><i class="bi bi-hash"></i> <?= e(t('Browse channels')) ?></a>
  </div>
  <p class="small text-muted mt-4 mb-0"><?= e(t('Tip: type @ to mention someone, #123 to link task 123, *bold*, _italic_ and `code`.')) ?></p>
</div>
