<?php
/**
 * "What's new" window: opens by itself once per person after an update (whats_new_autoshow()),
 * and any time from the ? menu. Closing it in any way marks it as seen.
 */
$autoshow = whats_new_autoshow();
$newsKey = whats_new_key();
?>
<div class="modal fade" id="whatsNew" tabindex="-1" aria-labelledby="whatsNewTitle" aria-hidden="true"
     data-done-url="<?= e(url('help', ['a' => 'news_done'])) ?>"<?= $autoshow ? ' data-autoshow="1"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <?php if ($newsKey === 'ask_ai'): ?>
        <h2 class="modal-title fs-5" id="whatsNewTitle"><span class="badge bg-success me-2"><?= e(t('New')) ?></span><?= e(t('Ask AI is here')) ?></h2>
        <?php else: ?>
        <h2 class="modal-title fs-5" id="whatsNewTitle"><span class="badge bg-success me-2"><?= e(t('New')) ?></span><?= e(t('Team chat is here')) ?></h2>
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('Close')) ?>"></button>
      </div>
      <div class="modal-body">
        <?php if ($newsKey === 'ask_ai'): ?>
        <p><?= e(t('Type a question and get an answer from Seyal\'s data, without opening several pages. Click Ask AI at the top of any page.')) ?></p>
        <ul class="list-unstyled mb-0 whats-new-list">
          <li><i class="bi bi-chat-square-text text-primary"></i><div><strong><?= e(t('Ask in your own words')) ?></strong>: <?= e(t('for example "Which projects are at risk?" or "What is overdue for Priya?". Then ask a follow-up, such as "only the urgent ones".')) ?></div></li>
          <li><i class="bi bi-shield-check text-primary"></i><div><strong><?= e(t('Only what you can see')) ?></strong>: <?= e(t('answers use the same projects, tasks and team you can already see. HR records and chat messages are never used.')) ?></div></li>
          <li><i class="bi bi-link-45deg text-primary"></i><div><strong><?= e(t('Check the details')) ?></strong>: <?= e(t('answers link to the projects, tasks and people they mention. AI can make mistakes, so open the page before acting on an important number.')) ?></div></li>
        </ul>
        <?php else: ?>
        <p><?= e(t('You can now talk to your team inside Seyal. Click Chat in the menu to start.')) ?></p>
        <ul class="list-unstyled mb-0 whats-new-list">
          <li><i class="bi bi-hash text-primary"></i><div><strong>#general</strong>: <?= e(t('everyone is in it. Use it for messages to the whole company.')) ?></div></li>
          <li><i class="bi bi-kanban text-primary"></i><div><strong><?= e(t('Project chats')) ?></strong>: <?= e(t('every project you are on has its own chat. Open it from the chat list or the Chat tab on the project.')) ?></div></li>
          <li><i class="bi bi-person text-primary"></i><div><strong><?= e(t('Direct messages')) ?></strong>: <?= e(t('click + next to Direct messages, or Send a message on someone\'s page. Only the two of you can read them.')) ?></div></li>
          <li><i class="bi bi-at text-primary"></i><div><strong><?= e(t('Mentions and task links')) ?></strong>: <?= e(t('type @ and a name to get someone\'s attention, and #123 to link task 123. Enter sends; Shift+Enter starts a new line.')) ?></div></li>
          <li><i class="bi bi-bell text-primary"></i><div><strong><?= e(t('New messages')) ?></strong>: <?= e(t('the red number next to Chat counts them. Mute a busy chat with the bell; mentions still count.')) ?></div></li>
        </ul>
        <?php endif; ?>
        <p class="small text-muted mt-3 mb-0"><a href="<?= e(url('help') . ($newsKey === 'ask_ai' ? '#ask-ai' : '#chat')) ?>"><?= e(t('Read more in the Help guide')) ?></a></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('Got it')) ?></button>
        <?php if ($newsKey === 'ask_ai'): ?>
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal" data-open-ask><i class="bi bi-stars"></i> <?= e(t('Try Ask AI')) ?></button>
        <?php else: ?>
        <form method="post" action="<?= e(url('help', ['a' => 'news_done'])) ?>" class="m-0"><?= csrf_field() ?>
          <input type="hidden" name="go" value="chat">
          <button class="btn btn-primary"><i class="bi bi-chat-dots"></i> <?= e(t('Open Chat')) ?></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var el = document.getElementById('whatsNew');
  if (!el || !window.bootstrap) return;
  var openAsk = false;
  el.addEventListener('click', function (e) { if (e.target.closest('[data-open-ask]')) openAsk = true; });
  el.addEventListener('hidden.bs.modal', function () {
    var ask = document.getElementById('askPanel');
    if (openAsk && ask) bootstrap.Offcanvas.getOrCreateInstance(ask).show();
    openAsk = false;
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
