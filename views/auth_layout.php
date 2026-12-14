<?php $company = setting('company_name', APP_NAME); ?><!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>" <?= theme_attrs() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ? $pageTitle . ' · ' : '') . $company) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/themes.css') ?>">
<?= head_icons() ?>
</head>
<body class="auth-body">
<div class="auth-split">
  <aside class="auth-hero" aria-hidden="true">
    <div class="auth-hero-brand"><img src="<?= asset('img/logo-mark.svg') ?>" alt="" width="36" height="36"><span><?= e($company) ?></span></div>
    <div class="auth-hero-copy">
      <h2><?= e(t('Every project, task and workday in one place.')) ?></h2>
      <p><?= e(t('Plan the work, log the day and see how every project is really doing.')) ?></p>
      <ul class="auth-points">
        <li><i class="bi bi-kanban"></i><?= e(t('Projects, tasks and boards')) ?></li>
        <li><i class="bi bi-sunrise"></i><?= e(t('Daily work log and attendance')) ?></li>
        <li><i class="bi bi-graph-up-arrow"></i><?= e(t('Project health, performance and reports')) ?></li>
      </ul>
    </div>
    <div class="auth-powered"><?= powered_by_html() ?></div>
  </aside>
  <main class="auth-panel">
    <div class="auth-panel-top"><?= lang_menu('btn-outline-secondary') ?></div>
    <div class="auth-wrap">
      <img src="<?= asset('img/logo-mark.svg') ?>" alt="" class="auth-logo" width="44" height="44">
      <h1 class="mb-1"><?= e($pageTitle ?: $company) ?></h1>
      <p class="text-muted mb-4"><?= e($company) ?></p>
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
      <div class="auth-powered auth-mobile-brand"><?= powered_by_html() ?></div>
    </div>
  </main>
</div>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
