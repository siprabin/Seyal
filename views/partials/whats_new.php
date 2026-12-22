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
        <h2 class="modal-title fs-5" id="whatsNewTitle"><span class="badge bg-success me-2"><?= e(t('New')) ?></span><?= e($newsKey === 'ask_seyal' ? t('Meet Ask Seyal') : t('Leave and attendance')) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('Close')) ?>"></button>
      </div>
      <div class="modal-body">
        <?php if ($newsKey === 'ask_seyal'): ?>
        <p><?= e(t('Ask a question in your own words and get the answer from Seyal, without opening several pages. Click Ask Seyal at the top of any page.')) ?></p>
        <ul class="list-unstyled mb-0 whats-new-list">
          <li><i class="bi bi-chat-square-text text-primary"></i><div><strong><?= e(t('Ask in your own words')) ?></strong>: <?= e(t('for example "How many leave days do I have left?", "What is overdue this week?" or "Which projects are at risk?". Then ask a follow-up.')) ?></div></li>
          <li><i class="bi bi-bar-chart text-primary"></i><div><strong><?= e(t('Text, table or chart')) ?></strong>: <?= e(t('choose how you want the answer, or leave it on Auto.')) ?></div></li>
          <li><i class="bi bi-shield-lock text-primary"></i><div><strong><?= e(t('Only your data')) ?></strong>: <?= e(t('answers use only what you can already see. Your payslips, leave, claims and loans are yours alone, and your questions are private.')) ?></div></li>
          <li><i class="bi bi-link-45deg text-primary"></i><div><strong><?= e(t('Check the details')) ?></strong>: <?= e(t('answers link to the pages they use. AI can make mistakes, so open the page before acting on an important number.')) ?></div></li>
        </ul>
        <p class="small text-muted mt-3 mb-0"><a href="<?= e(url('help') . '#ask-seyal') ?>"><?= e(t('Read more in the Help guide')) ?></a></p>
        <?php else: ?>
        <p><?= e(t('You can now ask for leave and see your balance in Seyal. Click Leave in the menu.')) ?></p>
        <ul class="list-unstyled mb-0 whats-new-list">
          <li><i class="bi bi-airplane text-primary"></i><div><strong><?= e(t('Apply for leave')) ?></strong>: <?= e(t('choose the type and dates (or half a day). It goes to your manager, and you get an email when it is decided.')) ?></div></li>
          <li><i class="bi bi-pie-chart text-primary"></i><div><strong><?= e(t('Your balance')) ?></strong>: <?= e(t('see what is left of each leave type this year, what you have taken and what is waiting.')) ?></div></li>
          <li><i class="bi bi-wrench-adjustable text-primary"></i><div><strong><?= e(t('Forgot to start or close your day?')) ?></strong>: <?= e(t('open the day in My past days and click Ask to correct this day.')) ?></div></li>
          <li><i class="bi bi-inbox text-primary"></i><div><strong><?= e(t('Managers')) ?></strong>: <?= e(t('the red number next to Leave counts requests waiting for you. Approve or reject them in one click.')) ?></div></li>
          <li><i class="bi bi-calendar-check text-primary"></i><div><strong><?= e(t('Attendance')) ?></strong>: <?= e(t('Start Day and Close Day now count for everyone. HR sees the monthly sheet under People → Attendance.')) ?></div></li>
        </ul>
        <p class="small text-muted mt-3 mb-0"><a href="<?= e(url('help') . '#leave') ?>"><?= e(t('Read more in the Help guide')) ?></a></p>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('Got it')) ?></button>
        <?php if ($newsKey === 'ask_seyal'): ?>
          <button type="button" class="btn btn-primary" data-ask-open><i class="bi bi-stars"></i> <?= e(t('Try Ask Seyal')) ?></button>
        <?php else: ?>
        <form method="post" action="<?= e(url('help', ['a' => 'news_done'])) ?>" class="m-0"><?= csrf_field() ?>
          <input type="hidden" name="go" value="leave">
          <button class="btn btn-primary"><i class="bi bi-airplane"></i> <?= e(t('Open Leave')) ?></button>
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
  el.addEventListener('click', function (e) {
    if (!e.target.closest('[data-ask-open]')) return;
    openAsk = true;
    bootstrap.Modal.getOrCreateInstance(el).hide();
  });
  el.addEventListener('hidden.bs.modal', function () {
    var panel = document.getElementById('askPanel');
    if (openAsk && panel) { openAsk = false; bootstrap.Offcanvas.getOrCreateInstance(panel).show(); }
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
