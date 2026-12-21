<?php
/**
 * An HR letter as a printable page: for HR and for the person it was issued to. Needs $l (letter()).
 */
$s = $l['snap'];
$logo = offer_logo_data();
$isHr = (int)$l['user_id'] !== uid();
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?= e(($s['title'] ?? $l['title']) . ' — ' . ($s['name'] ?? '')) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<style>
  body { background: #eef1f5; color: #1d2733; }
  .sheet { max-width: 820px; margin: 24px auto; background: #fff; padding: 48px 56px; box-shadow: 0 2px 16px rgba(0,0,0,.08); border-radius: 6px; position: relative; }
  .letter-body p { margin-bottom: .9rem; line-height: 1.6; }
  .annexure td, .annexure th { padding: .3rem .5rem; }
  .logo { max-height: 56px; max-width: 220px; }
  .bar { max-width: 820px; margin: 0 auto; }
  .stamp { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-20deg); font-size: 4rem; font-weight: 700;
           color: rgba(180, 30, 30, .18); border: 6px solid rgba(180, 30, 30, .18); padding: 0 1.5rem; pointer-events: none; text-transform: uppercase; }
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
<div class="bar no-print pt-3 px-2 d-flex flex-wrap gap-2 align-items-center">
  <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> <?= e(t('Print / Save as PDF')) ?></button>
  <?php if ($isHr): ?>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('hr', ['a' => 'view', 'id' => $l['user_id']])) ?>#letters"><i class="bi bi-person"></i> <?= e($l['name']) ?></a>
    <span class="ms-auto small text-muted"><?= e(t('Issued by :name on :date', ['name' => $l['issued_by_name'] ?: '—', 'date' => fmt_datetime($l['created_at'])])) ?>
      · <?= $l['shared'] ? e(t('Shared with the employee')) : '<i class="bi bi-eye-slash"></i> ' . e(t('Kept internal')) ?></span>
    <?= badge(letter_statuses(), $l['status']) ?>
  <?php else: ?>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('letters', ['a' => 'mine'])) ?>"><i class="bi bi-arrow-left"></i> <?= e(t('My letters')) ?></a>
  <?php endif; ?>
</div>
<?php if ($l['status'] === 'withdrawn'): ?>
  <div class="bar no-print px-2 pt-2"><div class="alert alert-secondary py-2 mb-0"><?= e(t('Withdrawn by :name on :date: :reason', ['name' => $l['withdrawn_by_name'] ?: '—', 'date' => fmt_datetime((string)$l['withdrawn_at']), 'reason' => (string)$l['withdraw_reason']])) ?></div></div>
<?php endif; ?>

<div class="sheet">
  <?php if ($l['status'] === 'withdrawn'): ?><div class="stamp"><?= e(t('Withdrawn')) ?></div><?php endif; ?>
  <div class="d-flex align-items-start gap-3 border-bottom pb-3 mb-4">
    <div>
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" class="logo mb-2 d-block"><?php endif; ?>
      <div class="fw-bold fs-5"><?= e($s['company'] ?? '') ?></div>
      <?php if (($s['address'] ?? '') !== ''): ?><div class="small text-muted" style="white-space:pre-line"><?= e($s['address']) ?></div><?php endif; ?>
    </div>
    <div class="ms-auto text-end small text-muted text-nowrap">
      <div><?= e(t('Ref.')) ?> <?= e($l['ref_no']) ?></div>
      <div><?= e(fmt_date($s['date'] ?? $l['issued_on'])) ?></div>
    </div>
  </div>

  <?php if (empty($s['certificate'])): ?>
    <p class="mb-1"><strong><?= e($s['name'] ?? '') ?></strong></p>
    <p class="text-muted small mb-4"><?= e(implode(' · ', array_filter([$s['designation'] ?? '', ($s['employee_code'] ?? '') !== '' ? t('Employee ID') . ' ' . $s['employee_code'] : '']))) ?></p>
  <?php endif; ?>
  <h1 class="h5 mb-3<?= empty($s['certificate']) ? '' : ' text-center text-uppercase' ?>"><?= e($s['title'] ?? $l['title']) ?></h1>

  <div class="letter-body">
    <?php foreach (preg_split('/\n\s*\n/', (string)($s['letter'] ?? '')) as $para): ?>
      <p><?= nl2br(e($para)) ?></p>
    <?php endforeach; ?>
  </div>

  <div class="mt-4 mb-5">
    <p class="mb-5"><?= e(empty($s['certificate']) ? t('Yours sincerely,') : t('For :company', ['company' => $s['company'] ?? ''])) ?></p>
    <div class="fw-semibold"><?= e(($s['signatory'] ?? '') !== '' ? $s['signatory'] : ($s['company'] ?? '')) ?></div>
    <?php if (($s['signatory_title'] ?? '') !== ''): ?><div class="small text-muted"><?= e($s['signatory_title']) ?></div><?php endif; ?>
    <?php if (($s['signatory'] ?? '') !== '' && empty($s['certificate'])): ?><div class="small text-muted"><?= e($s['company'] ?? '') ?></div><?php endif; ?>
  </div>

  <?php if (!empty($s['annexure']) && isset($s['calc'])): ?>
    <?php include APP_ROOT . '/views/letters/_annexure.php'; ?>
  <?php endif; ?>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
