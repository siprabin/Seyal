<?php
/**
 * An offer letter as a printable page. Used by HR (no buttons), by the employee from My salary,
 * and by the joiner from the emailed link ($token set, $canReply when it can still be answered).
 * Needs $offer (offer_get / offer_by_token), $token, $canReply.
 */
$s = $offer['snap'];
$c = $s['calc'] ?? [];
$state = offer_state($offer);
$logo = offer_logo_data();
$m = fn(float $v) => e(fmt_money($v));
$row = fn(string $label, float $month, string $class = '') =>
    '<tr class="' . $class . '"><td>' . e($label) . '</td><td class="text-end">' . e(fmt_money($month)) . '</td><td class="text-end">' . e(fmt_money($month * 12)) . '</td></tr>';
$earnings = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'earning');
$benefits = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'benefit');
$deductions = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'deduction');
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?= e(t('Offer letter') . ' — ' . ($s['name'] ?? '')) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<style>
  body { background: #eef1f5; color: #1d2733; }
  .sheet { max-width: 820px; margin: 24px auto; background: #fff; padding: 48px 56px; box-shadow: 0 2px 16px rgba(0,0,0,.08); border-radius: 6px; }
  .letter-body p { margin-bottom: .9rem; line-height: 1.6; }
  .annexure td, .annexure th { padding: .3rem .5rem; }
  .logo { max-height: 56px; max-width: 220px; }
  .reply { max-width: 820px; margin: 0 auto 24px; }
  @media (max-width: 576px) { .sheet { padding: 24px 18px; margin: 0; border-radius: 0; } }
  @media print {
    body { background: #fff; }
    .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
    .no-print { display: none !important; }
    .annexure { page-break-inside: avoid; }
    @page { margin: 16mm; }
  }
</style>
</head>
<body>
<div class="reply no-print pt-3 px-2 d-flex flex-wrap gap-2 align-items-center">
  <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> <?= e(t('Print / Save as PDF')) ?></button>
  <span class="ms-auto"><?= offer_badge($offer) ?></span>
</div>

<?php foreach (flashes() as $f): ?>
  <div class="reply no-print px-2"><div class="alert alert-<?= e($f['type']) ?> py-2 mb-2"><?= e($f['msg']) ?></div></div>
<?php endforeach; ?>

<div class="sheet">
  <div class="d-flex align-items-start gap-3 border-bottom pb-3 mb-4">
    <div>
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" class="logo mb-2 d-block"><?php endif; ?>
      <div class="fw-bold fs-5"><?= e($s['company'] ?? '') ?></div>
      <?php if (($s['address'] ?? '') !== ''): ?><div class="small text-muted" style="white-space:pre-line"><?= e($s['address']) ?></div><?php endif; ?>
    </div>
    <div class="ms-auto text-end small text-muted text-nowrap"><?= e(fmt_date($s['date'] ?? $offer['created_at'])) ?></div>
  </div>

  <p class="mb-1"><strong><?= e($s['name'] ?? '') ?></strong></p>
  <?php if (($s['designation'] ?? '') !== ''): ?><p class="text-muted small mb-4"><?= e($s['designation']) ?></p><?php else: ?><div class="mb-4"></div><?php endif; ?>
  <h1 class="h5 mb-3"><?= e(t('Offer of employment')) ?></h1>

  <div class="letter-body">
    <?php foreach (preg_split('/\n\s*\n/', (string)($s['letter'] ?? '')) as $para): ?>
      <p><?= nl2br(e($para)) ?></p>
    <?php endforeach; ?>
  </div>

  <div class="mt-4 mb-5">
    <p class="mb-5"><?= e(t('Yours sincerely,')) ?></p>
    <div class="fw-semibold"><?= e(($s['signatory'] ?? '') !== '' ? $s['signatory'] : ($s['company'] ?? '')) ?></div>
    <?php if (($s['signatory_title'] ?? '') !== ''): ?><div class="small text-muted"><?= e($s['signatory_title']) ?></div><?php endif; ?>
    <?php if (($s['signatory'] ?? '') !== ''): ?><div class="small text-muted"><?= e($s['company'] ?? '') ?></div><?php endif; ?>
  </div>

  <div class="annexure">
    <h2 class="h6 text-uppercase text-muted border-top pt-4 mb-3"><?= e(t('Annexure: salary breakdown')) ?></h2>
    <table class="table table-sm align-middle">
      <thead class="table-light"><tr><th><?= e(t('Component')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Monthly')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Yearly')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($earnings as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <?= $row(t('Gross pay'), (float)($c['gross'] ?? 0), 'fw-semibold') ?>
        <?php if (!empty($c['pf_employer'])): ?><?= $row(t('Employer PF'), (float)$c['pf_employer']) ?><?php endif; ?>
        <?php if (!empty($c['pf_admin']) || !empty($c['edli'])): ?><?= $row(t('PF admin and EDLI'), (float)($c['pf_admin'] ?? 0) + (float)($c['edli'] ?? 0)) ?><?php endif; ?>
        <?php if (!empty($c['esi_employer'])): ?><?= $row(t('Employer ESI'), (float)$c['esi_employer']) ?><?php endif; ?>
        <?php if (!empty($c['gratuity'])): ?><?= $row(t('Gratuity provision'), (float)$c['gratuity']) ?><?php endif; ?>
        <?php foreach ($benefits as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <tr class="fw-bold table-light"><td><?= e(t('Cost to company (CTC)')) ?></td><td class="text-end"><?= $m((float)($c['employer_cost'] ?? 0)) ?></td><td class="text-end"><?= $m((float)($s['ctc_annual'] ?? 0)) ?></td></tr>
      </tbody>
    </table>
    <table class="table table-sm align-middle mb-2">
      <thead class="table-light"><tr><th><?= e(t('Deductions from gross pay (estimate)')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Monthly')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Yearly')) ?></th></tr></thead>
      <tbody>
        <?php if (!empty($c['pf_employee'])): ?><?= $row(t('Employee PF'), (float)$c['pf_employee']) ?><?php endif; ?>
        <?php if (!empty($c['esi_employee'])): ?><?= $row(t('Employee ESI'), (float)$c['esi_employee']) ?><?php endif; ?>
        <?php if (!empty($c['pt'])): ?><?= $row(t('Professional tax'), (float)$c['pt']) ?><?php endif; ?>
        <?php if (!empty($c['tds'])): ?><?= $row(t('Income tax (estimate)'), (float)$c['tds']) ?><?php endif; ?>
        <?php foreach ($deductions as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <tr class="fw-bold table-success"><td><?= e(t('Take-home (estimate)')) ?></td><td class="text-end"><?= $m((float)($c['net'] ?? 0)) ?></td><td class="text-end"><?= $m((float)($c['net'] ?? 0) * 12) ?></td></tr>
      </tbody>
    </table>
    <p class="small text-muted mb-0"><?= e(t('Take-home and income tax are estimates. Actual deductions depend on attendance, your tax declarations and the rules in force when salary is paid.')) ?></p>
  </div>

  <?php if ($state === 'accepted'): ?>
    <p class="mt-4 mb-0 small border-top pt-3"><i class="bi bi-check-circle-fill text-success"></i> <?= e(t('Accepted by :name on :date.', ['name' => $s['name'] ?? '', 'date' => fmt_datetime((string)$offer['responded_at'])])) ?></p>
  <?php endif; ?>
</div>

<div class="reply no-print px-2 pb-4">
  <?php if ($canReply && $state === 'sent'): ?>
    <div class="card">
      <div class="card-body">
        <h2 class="h6"><?= e(t('Your reply')) ?></h2>
        <p class="small text-muted"><?= e(t('Please reply by :date.', ['date' => fmt_date($offer['valid_until'])])) ?></p>
        <form method="post" action="<?= e(url('offer', ['t' => $token])) ?>" class="mb-3">
          <?= csrf_field() ?><input type="hidden" name="reply" value="accept">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="agree" name="agree" value="1" required>
            <label class="form-check-label" for="agree"><?= e(t('I, :name, accept this offer on the terms above.', ['name' => $s['name'] ?? ''])) ?></label>
          </div>
          <button class="btn btn-success"><i class="bi bi-check-lg"></i> <?= e(t('Accept offer')) ?></button>
        </form>
        <details>
          <summary class="small text-muted"><?= e(t('Decline the offer')) ?></summary>
          <form method="post" action="<?= e(url('offer', ['t' => $token])) ?>" class="mt-2">
            <?= csrf_field() ?><input type="hidden" name="reply" value="decline">
            <label class="form-label small" for="note"><?= e(t('Reason')) ?> <span class="text-muted">(<?= e(t('optional')) ?>)</span></label>
            <textarea class="form-control mb-2" id="note" name="note" rows="2" maxlength="1000"></textarea>
            <button class="btn btn-outline-danger btn-sm" data-confirm="<?= e(t('Decline this offer?')) ?>"><?= e(t('Decline offer')) ?></button>
          </form>
        </details>
      </div>
    </div>
  <?php elseif ($token !== null && $state === 'expired'): ?>
    <div class="alert alert-secondary"><?= e(t('This offer could be accepted until :date. Please contact us if you are still interested.', ['date' => fmt_date($offer['valid_until'])])) ?></div>
  <?php elseif ($token !== null && $state === 'declined'): ?>
    <div class="alert alert-secondary"><?= e(t('You declined this offer. Thank you for letting us know.')) ?></div>
  <?php elseif ($token !== null && $state === 'accepted'): ?>
    <div class="alert alert-success"><?= e(t('Thank you for accepting. We will be in touch about your first day.')) ?></div>
  <?php endif; ?>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
