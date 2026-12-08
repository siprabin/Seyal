<?php
/**
 * "What's new" window: opens by itself once per person after an update (whats_new_autoshow()),
 * and any time from the ? menu. Closing it in any way marks it as seen.
 */
$autoshow = whats_new_autoshow();
?>
<div class="modal fade" id="whatsNew" tabindex="-1" aria-labelledby="whatsNewTitle" aria-hidden="true"
     data-done-url="<?= e(url('help', ['a' => 'news_done'])) ?>"<?= $autoshow ? ' data-autoshow="1"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="whatsNewTitle"><span class="badge bg-success me-2"><?= e(t('New')) ?></span><?= e(t('Team chat is here')) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('Close')) ?>"></button>
      </div>
      <div class="modal-body">
        <p><?= e(t('You can now talk to your team inside Seyal. Click Chat in the menu to start.')) ?></p>
        <ul class="list-unstyled mb-0 whats-new-list">
          <li><i class="bi bi-hash text-primary"></i><div><strong>#general</strong>: <?= e(t('everyone is in it. Use it for messages to the whole company.')) ?></div></li>
          <li><i class="bi bi-kanban text-primary"></i><div><strong><?= e(t('Project chats')) ?></strong>: <?= e(t('every project you are on has its own chat. Open it from the chat list or the Chat tab on the project.')) ?></div></li>
          <li><i class="bi bi-person text-primary"></i><div><strong><?= e(t('Direct messages')) ?></strong>: <?= e(t('click + next to Direct messages, or Send a message on someone\'s page. Only the two of you can read them.')) ?></div></li>
          <li><i class="bi bi-at text-primary"></i><div><strong><?= e(t('Mentions and task links')) ?></strong>: <?= e(t('type @ and a name to get someone\'s attention, and #123 to link task 123. Enter sends; Shift+Enter starts a new line.')) ?></div></li>
          <li><i class="bi bi-bell text-primary"></i><div><strong><?= e(t('New messages')) ?></strong>: <?= e(t('the red number next to Chat counts them. Mute a busy chat with the bell; mentions still count.')) ?></div></li>
        </ul>
        <p class="small text-muted mt-3 mb-0"><a href="<?= e(url('help') . '#chat') ?>"><?= e(t('Read more in the Help guide')) ?></a></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('Got it')) ?></button>
        <form method="post" action="<?= e(url('help', ['a' => 'news_done'])) ?>" class="m-0"><?= csrf_field() ?>
          <input type="hidden" name="go" value="chat">
          <button class="btn btn-primary"><i class="bi bi-chat-dots"></i> <?= e(t('Open Chat')) ?></button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var el = document.getElementById('whatsNew');
  if (!el || !window.bootstrap) return;
  el.addEventListener('hidden.bs.modal', function () {
    if (el.getAttribute('data-autoshow')) {
      el.removeAttribute('data-autoshow');
      window.appPost(el.getAttribute('data-done-url'), {}).catch(function () {});
    }
  });
  if (el.getAttribute('data-autoshow')) {
    window.addEventListener('load', function () { bootstrap.Modal.getOrCreateInstance(el).show(); });
  }
})();
</script>
