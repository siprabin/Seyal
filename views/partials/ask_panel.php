<?php
/**
 * Ask AI slide-out panel, on every page for people who may use it (ai_can_use()).
 * Opened by the header button; assets/js/ask.js sends questions to ask&a=ask.
 */
$askSuggestions = [
    t('Which projects are off track or at risk?'),
    t('What tasks are overdue, and who has them?'),
    t('Who has not started their day today?'),
    t('Who was on leave last week?'),
    t('How many hours did the team log this week, by project?'),
    t('How much time did AI save us this month?'),
];
?>
<div class="offcanvas offcanvas-end ask-panel" tabindex="-1" id="askPanel" aria-labelledby="askPanelTitle"
     data-ask-url="<?= e(url('ask', ['a' => 'ask'])) ?>" data-history-url="<?= e(url('ask', ['a' => 'history'])) ?>"
     data-thinking="<?= e(t('Looking it up…')) ?>" data-error="<?= e(t('Something went wrong. Please try again.')) ?>">
  <div class="offcanvas-header border-bottom">
    <h2 class="offcanvas-title fs-5" id="askPanelTitle"><i class="bi bi-stars text-primary"></i> <?= e(t('Ask AI')) ?></h2>
    <div class="ms-auto d-flex align-items-center gap-1">
      <button type="button" class="btn btn-sm btn-link text-body" data-ask-history title="<?= e(t('Recent questions')) ?>" aria-label="<?= e(t('Recent questions')) ?>"><i class="bi bi-clock-history"></i></button>
      <button type="button" class="btn btn-sm btn-link text-body" data-ask-new title="<?= e(t('New conversation')) ?>" aria-label="<?= e(t('New conversation')) ?>"><i class="bi bi-plus-square"></i></button>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= e(t('Close')) ?>"></button>
    </div>
  </div>
  <div class="offcanvas-body d-flex flex-column p-0">
    <div class="ask-thread flex-grow-1 overflow-auto p-3" data-ask-thread aria-live="polite">
      <div class="ask-intro" data-ask-intro>
        <p class="text-muted small"><?= e(t('Ask about projects, tasks, daily work, attendance, performance or AI use. Answers only use what you can already see in Seyal.')) ?></p>
        <div class="d-flex flex-column gap-2">
          <?php foreach ($askSuggestions as $s): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary text-start" data-ask-suggest><?= e($s) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <form class="border-top p-2" data-ask-form>
      <div class="input-group">
        <textarea class="form-control" name="question" rows="2" maxlength="<?= AI_MAX_QUESTION ?>" required
                  placeholder="<?= e(t('Type your question…')) ?>" aria-label="<?= e(t('Your question')) ?>"></textarea>
        <button class="btn btn-primary" type="submit" aria-label="<?= e(t('Ask')) ?>" title="<?= e(t('Ask')) ?>"><i class="bi bi-send"></i></button>
      </div>
      <div class="form-text small mt-1"><?= e(t('AI can make mistakes. Check important numbers on the matching page.')) ?></div>
    </form>
  </div>
</div>
