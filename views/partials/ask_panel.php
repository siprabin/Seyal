<?php
/**
 * Ask Seyal slide-out panel, on every page for people who may use it (ai_can_open()).
 * Opened by the header button; assets/js/ask.js sends questions to ask&a=ask.
 */
$askCfg = ai_active_config();
$askSuggestions = [
    t('How many leave days do I have left?'),
    t('What tasks are overdue, and who has them?'),
    t('Which projects are off track or at risk?'),
    t('Who is on leave next week?'),
    t('Hours logged this month by project, as a chart'),
    t('My net pay for the last 6 months, as a table'),
];
$askFormats = [
    'auto'  => ['bi-magic', t('Auto')],
    'text'  => ['bi-text-paragraph', t('Text')],
    'table' => ['bi-table', t('Table')],
    'chart' => ['bi-bar-chart', t('Chart')],
];
?>
<div class="offcanvas offcanvas-end ask-panel" tabindex="-1" id="askPanel" aria-labelledby="askPanelTitle"
     data-ask-url="<?= e(url('ask', ['a' => 'ask'])) ?>" data-history-url="<?= e(url('ask', ['a' => 'history'])) ?>" data-clear-url="<?= e(url('ask', ['a' => 'clear'])) ?>"
     data-chart-lib="<?= e(asset('vendor/chartjs/chart.umd.min.js')) ?>" data-chart-js="<?= e(asset('js/charts.js')) ?>"
     data-thinking="<?= e(t('Looking it up…')) ?>" data-error="<?= e(t('Something went wrong. Please try again.')) ?>"
     data-clear-confirm="<?= e(t('Delete all your questions and answers? This cannot be undone.')) ?>">
  <div class="offcanvas-header border-bottom">
    <h2 class="offcanvas-title fs-5" id="askPanelTitle"><i class="bi bi-stars text-primary"></i> <?= e(t('Ask Seyal')) ?></h2>
    <div class="ms-auto d-flex align-items-center gap-1">
      <button type="button" class="btn btn-sm btn-link text-body" data-ask-history title="<?= e(t('Recent questions')) ?>" aria-label="<?= e(t('Recent questions')) ?>"><i class="bi bi-clock-history"></i></button>
      <button type="button" class="btn btn-sm btn-link text-body" data-ask-new title="<?= e(t('New conversation')) ?>" aria-label="<?= e(t('New conversation')) ?>"><i class="bi bi-plus-square"></i></button>
      <button type="button" class="btn btn-sm btn-link text-body" data-ask-clear title="<?= e(t('Delete my history')) ?>" aria-label="<?= e(t('Delete my history')) ?>"><i class="bi bi-trash3"></i></button>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= e(t('Close')) ?>"></button>
    </div>
  </div>
  <div class="offcanvas-body d-flex flex-column p-0">
    <div class="ask-thread flex-grow-1 overflow-auto p-3" data-ask-thread aria-live="polite">
      <div class="ask-intro" data-ask-intro>
        <?php if ($askCfg === null): ?>
          <div class="alert alert-info small">
            <p class="mb-2"><?= e(t('To use Ask Seyal, add your own AI key (Claude, ChatGPT or Gemini). It is stored encrypted and used only for your questions.')) ?></p>
            <a class="btn btn-sm btn-primary" href="<?= e(url('profile') . '#ask-key') ?>"><i class="bi bi-key"></i> <?= e(t('Add my AI key')) ?></a>
          </div>
        <?php else: ?>
          <p class="text-muted small"><?= e(t('Ask about your work, projects, tasks, attendance, leave and performance, or your own payslips, claims and loans. Answers only use what you can already see in Seyal.')) ?></p>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($askSuggestions as $s): ?>
              <button type="button" class="btn btn-sm btn-outline-secondary text-start" data-ask-suggest><?= e($s) ?></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <form class="border-top p-2" data-ask-form>
      <div class="d-flex align-items-center gap-2 mb-2 small">
        <span class="text-muted"><?= e(t('Answer as')) ?></span>
        <div class="btn-group btn-group-sm" role="group" aria-label="<?= e(t('Answer as')) ?>">
          <?php foreach ($askFormats as $k => [$icon, $label]): ?>
            <input type="radio" class="btn-check" name="format" id="askFormat-<?= $k ?>" value="<?= $k ?>" autocomplete="off"<?= $k === 'auto' ? ' checked' : '' ?>>
            <label class="btn btn-outline-secondary" for="askFormat-<?= $k ?>" title="<?= e($label) ?>"><i class="bi <?= $icon ?>"></i><span class="d-none d-sm-inline ms-1"><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="input-group">
        <textarea class="form-control" name="question" rows="2" maxlength="<?= AI_MAX_QUESTION ?>" required<?= $askCfg === null ? ' disabled' : '' ?>
                  placeholder="<?= e(t('Type your question…')) ?>" aria-label="<?= e(t('Your question')) ?>"></textarea>
        <button class="btn btn-primary" type="submit" aria-label="<?= e(t('Ask')) ?>" title="<?= e(t('Ask')) ?>"<?= $askCfg === null ? ' disabled' : '' ?>><i class="bi bi-send"></i></button>
      </div>
      <div class="form-text small mt-1">
        <?php if ($askCfg !== null): ?><span class="me-1"><i class="bi <?= $askCfg['source'] === 'personal' ? 'bi-person-lock' : 'bi-building' ?>"></i> <?= e($askCfg['source'] === 'personal' ? t('Using your own AI key.') : t('Using the company AI.')) ?></span><?php endif; ?>
        <?= e(t('AI can make mistakes. Check important numbers on the matching page.')) ?>
      </div>
    </form>
  </div>
</div>
