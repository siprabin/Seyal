<?php
/** Offer letters on someone's salary page: the latest one, its reply, and sending a new one. Needs $offers, $person, $revs, $manage. */
$latest = $offers[0] ?? null;
$links = $_SESSION['offer_link'] ?? [];
?>
<div class="card mb-3">
  <div class="card-header fw-semibold d-flex align-items-center"><i class="bi bi-envelope-paper me-1"></i> <?= e(t('Offer letter')) ?><?= $latest ? '<span class="ms-auto">' . offer_badge($latest) . '</span>' : '' ?></div>
  <div class="card-body small">
    <?php if ($latest): ?>
      <p class="mb-2"><?= e(t('Sent to :email on :date by :name.', ['email' => $latest['sent_to'], 'date' => fmt_date(substr($latest['created_at'], 0, 10)), 'name' => $latest['sent_by'] ?? '—'])) ?>
        <?php if (offer_state($latest) === 'sent'): ?><?= e(t('Reply by :date.', ['date' => fmt_date($latest['valid_until'])])) ?><?php endif; ?>
        <?php if ($latest['responded_at']): ?><?= e(offer_states()[$latest['status']] . ': ' . fmt_datetime($latest['responded_at'])) ?><?php endif; ?></p>
      <?php if ($latest['status'] === 'declined' && ($note = offer_get((int)$latest['id'])['response_note'] ?? '') !== ''): ?>
        <p class="mb-2 fst-italic">“<?= e($note) ?>”</p>
      <?php endif; ?>
      <?php if (isset($links[$latest['id']]) && $manage): ?>
        <div class="input-group input-group-sm mb-2">
          <input class="form-control" id="offerLink" value="<?= e($links[$latest['id']]) ?>" readonly>
          <button type="button" class="btn btn-outline-secondary" data-copy="#offerLink" data-copied="<?= e(t('Copied')) ?>"><?= e(t('Copy')) ?></button>
        </div>
      <?php endif; ?>
      <div class="d-flex flex-wrap gap-2 mb-2">
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('salary', ['a' => 'offer', 'id' => $latest['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-eye"></i> <?= e(t('View letter')) ?></a>
        <?php if ($manage && $latest['status'] === 'sent'): ?>
          <form method="post" action="<?= e(url('salary', ['a' => 'offer_withdraw'])) ?>" data-confirm="<?= e(t('Withdraw this offer letter? The link in the email will stop working.')) ?>">
            <?= csrf_field() ?><input type="hidden" name="offer" value="<?= (int)$latest['id'] ?>">
            <button class="btn btn-sm btn-outline-danger"><?= e(t('Withdraw')) ?></button></form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <p class="text-muted"><?= e(t('No offer letter has been sent.')) ?></p>
    <?php endif; ?>
    <?php if ($manage): ?>
      <?php if ($revs): ?>
        <form method="post" action="<?= e(url('salary', ['a' => 'offer_send', 'id' => $person['id']])) ?>" class="border-top pt-2"
              data-confirm="<?= e($latest && $latest['status'] === 'sent' ? t('Send a new letter? The one sent earlier will stop working.') : t('Send the offer letter now?')) ?>">
          <?= csrf_field() ?>
          <label class="form-label small mb-1" for="send_to"><?= e(t('Send to')) ?></label>
          <div class="input-group input-group-sm">
            <input type="email" class="form-control" id="send_to" name="send_to" value="<?= e($latest['sent_to'] ?? $person['email']) ?>" required maxlength="190">
            <button class="btn btn-primary"><i class="bi bi-send"></i> <?= e($latest ? t('Send again') : t('Send offer letter')) ?></button>
          </div>
          <div class="form-text"><?= e(t('Uses the salary from their joining date and the letter template in Settings → HR & Payroll.')) ?></div>
        </form>
      <?php else: ?>
        <p class="text-muted mb-0"><?= e(t('Add their salary first: the offer letter shows it.')) ?></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
