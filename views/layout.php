<?php
/** Main signed-in layout: sidebar + top bar + content. */
$u = user();
$company = setting('company_name', APP_NAME);
$current = $_GET['p'] ?? 'dashboard';
$updatePending = !empty($GLOBALS['APP_UPDATE_PENDING']);
$myDay = (!$updatePending && daylog_enabled_for($u)) ? get_work_day((int)$u['id'], today()) : null;
$hasTeam = !$updatePending && team_member_ids();
$whatsNew = !$updatePending && whats_new_available();
$askSeyal = !$updatePending && ai_can_open();
$nav = [
    ['dashboard', 'bi-speedometer2', t('Dashboard'), true],
    ['overview', 'bi-activity', t('Project Pulse'), !$updatePending && ($hasTeam || can('projects.view_all') || can('reports.view'))],
    ['myday', 'bi-sunrise', t('My Day'), !$updatePending],
    ['leave', 'bi-airplane', t('Leave'), $leaveOn = !$updatePending && daylog_enabled_for($u), $leaveOn ? leave_waiting_count() : 0],
    ['expenses', 'bi-receipt-cutoff', t('Expenses'), $exOn = !$updatePending && hr_ready(), $exOn ? expense_waiting_count() : 0],
    ['loans', 'bi-bank', t('Loans'), $lnOn = !$updatePending && hr_ready() && (loan_requests_on() || loan_can_manage() || payroll_can_view()
        || val("SELECT 1 FROM loans WHERE user_id = ? LIMIT 1", [$u['id']])), $lnOn ? loan_waiting_count() : 0],
    ['letters', 'bi-envelope-paper', t('Letters'), !$updatePending && hr_ready() && (hr_can_view() || letter_has_own((int)$u['id'])), 0],
    ['team', 'bi-people-fill', t('Team Day'), $hasTeam],
    ['mytasks', 'bi-check2-square', t('My Tasks'), true],
    ['chat', 'bi-chat-dots', t('Chat'), $chatOn = !$updatePending && chat_can_use(), $chatOn ? chat_menu_badge() : 0, 'chat'],
    ['projects', 'bi-kanban', t('Projects'), true],
    ['clients', 'bi-building', t('Clients'), can('clients.view')],
];
$hasReports = !$updatePending && (bool)val('SELECT COUNT(*) FROM users WHERE reports_to = ? AND is_active = 1', [$u['id']]);
$toRate = ($hasReports || is_super_admin()) && !$updatePending ? count(tasks_to_rate((int)$u['id'])) : 0;
$perfNav = [
    ['ratings', 'bi-star', t('Task ratings'), $hasReports || is_super_admin(), $toRate],
    ['reviews', 'bi-chat-square-text', t('Weekly reviews'), $hasReports || is_super_admin()],
    ['performance', 'bi-graph-up', t('Performance'), !$updatePending],
    ['appraisals', 'bi-award', t('Appraisals'), !$updatePending],
    ['reports', 'bi-file-earmark-bar-graph', t('Reports'), can('reports.view') && !$updatePending],
];
$obMenu = !$updatePending && hr_ready() && onboarding_menu_visible();
$obMine = !$updatePending && hr_ready() && val("SELECT 1 FROM onboarding_cases WHERE user_id = ? AND status = 'open' LIMIT 1", [$u['id']]);
$peopleNav = [
    ['users', 'bi-people', t('Users'), can('users.view')],
    ['orgchart', 'bi-diagram-3', t('Org Chart'), can('users.view')],
    ['hr', 'bi-person-vcard', t('Employee records'), hr_can_view() && !$updatePending, hr_can_manage() && !$updatePending ? hr_pending_count() : 0],
    ['onboarding', 'bi-person-plus', t('Onboarding'), $obMenu, $obMenu ? onboarding_due_count() : 0],
    ['attendance', 'bi-calendar-check', t('Attendance'), !$updatePending && attendance_can_view()],
    ['salary', 'bi-cash-stack', t('Salaries'), !$updatePending && hr_ready() && salary_can_view()],
    ['payroll', 'bi-receipt', t('Payroll'), !$updatePending && hr_ready() && payroll_can_view()],
    ['departments', 'bi-collection', t('Departments'), can('departments.manage')],
];
$adminNav = [
    ['aitools', 'bi-robot', t('AI Tools'), can('settings.manage') && !$updatePending],
    ['roles', 'bi-shield-lock', t('Roles & Permissions'), is_super_admin()],
    ['audit', 'bi-clock-history', t('Audit Log'), can('audit.view')],
    ['settings', 'bi-gear', t('Settings'), can('settings.manage')],
];
$navBlock = function (array $items, ?string $heading = null) use ($current) {
    $visible = array_filter($items, fn($i) => $i[3]);
    if (!$visible) {
        return;
    }
    if ($heading) {
        echo '<div class="nav-heading">' . e($heading) . '</div>';
    }
    foreach ($visible as $item) {
        [$p, $icon, $label] = $item;
        $active = $current === $p ? ' active' : '';
        $badgeHtml = !empty($item[4]) ? '<span class="badge rounded-pill bg-danger nav-count ms-auto">' . (int)$item[4] . '</span>' : '';
        if (!empty($item[5])) { // live badge, kept up to date by app.js
            $badgeHtml = '<span class="badge rounded-pill bg-danger nav-count ms-auto' . (empty($item[4]) ? ' d-none' : '') . '" data-badge="' . e($item[5]) . '">' . (int)($item[4] ?? 0) . '</span>';
        }
        echo '<a class="nav-link' . $active . '" href="' . e(url($p)) . '" data-tour="nav-' . e($p) . '"><i class="bi ' . $icon . '"></i><span>' . e($label) . '</span>' . $badgeHtml . '</a>';
    }
};
?><!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>" <?= theme_attrs() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e(($pageTitle ? $pageTitle . ' · ' : '') . $company) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= asset('css/themes.css') ?>">
<?= head_icons() ?>
<script>try { if (localStorage.getItem('seyal.sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}</script>
</head>
<body>
<div class="app">
  <aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1">
    <div class="sidebar-brand">
      <img src="<?= asset('img/logo-mark.svg') ?>" alt="" class="brand-mark" width="30" height="30">
      <span class="brand-name text-truncate"><?= e($company) ?></span>
      <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="<?= e(t('Close')) ?>"></button>
    </div>
    <button type="button" class="sidebar-search" data-cmdk-open title="<?= e(t('Search or jump to…')) ?>"><i class="bi bi-search"></i><span><?= e(t('Search')) ?></span><kbd class="ltr">Ctrl K</kbd></button>
    <nav class="sidebar-nav">
      <?php $navBlock($nav); ?>
      <?php $navBlock($perfNav, t('Performance')); ?>
      <?php $navBlock($peopleNav, t('People')); ?>
      <?php $navBlock($adminNav, t('Administration')); ?>
    </nav>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="<?= e(t('Menu')) ?>"><i class="bi bi-list"></i></button>
      <button class="icon-btn d-none d-lg-inline-flex sidebar-toggle" type="button" data-sidebar-toggle data-tour="menu-toggle" aria-controls="sidebar" aria-expanded="true" aria-label="<?= e(t('Menu')) ?>" title="<?= e(t('Menu')) ?>"><i class="bi bi-layout-sidebar"></i></button>
      <div class="topbar-title text-truncate"><?= e($pageTitle) ?></div>
      <div class="ms-auto d-flex align-items-center gap-1 gap-sm-2">
        <?php if (!$updatePending && daylog_enabled_for($u)): ?>
          <?php if (!$myDay || $myDay['status'] === 'missed' || ($myDay['status'] === 'leave' && $myDay['leave_half'])): ?>
            <form method="post" action="<?= e(url('myday', ['a' => 'start'])) ?>" class="m-0" data-tour="day"<?= location_form_attr() ?>>
              <?= csrf_field() ?><button class="btn btn-success btn-sm text-nowrap day-pill"><i class="bi bi-play-fill"></i><span class="d-none d-sm-inline"><?= e(t('Start Day')) ?></span></button>
            </form>
          <?php elseif ($myDay['status'] === 'open'): ?>
            <a href="<?= e(url('myday')) ?>" class="btn btn-outline-success btn-sm text-nowrap day-pill" data-tour="day"><span class="pulse-dot"></span><span class="d-none d-sm-inline"><?= e(t('Working since :time', ['time' => fmt_time($myDay['started_at'])])) ?></span></a>
          <?php elseif ($myDay['status'] === 'leave'): ?>
            <a href="<?= e(url('leave')) ?>" class="btn btn-outline-secondary btn-sm text-nowrap day-pill" data-tour="day"><i class="bi bi-airplane"></i><span class="d-none d-sm-inline"><?= e(t('On leave today')) ?></span></a>
          <?php else: ?>
            <a href="<?= e(url('myday')) ?>" class="btn btn-outline-secondary btn-sm text-nowrap day-pill" data-tour="day"><i class="bi bi-check-circle-fill text-success"></i><span class="d-none d-sm-inline"><?= e(t('Day closed')) ?></span></a>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($askSeyal): ?>
          <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="offcanvas" data-bs-target="#askPanel" aria-controls="askPanel" data-tour="ask" title="<?= e(t('Ask Seyal')) ?>"><i class="bi bi-stars"></i><span class="d-none d-md-inline ms-1"><?= e(t('Ask Seyal')) ?></span></button>
        <?php endif; ?>
        <span class="topbar-sep d-none d-sm-block"></span>
        <div class="dropdown d-none d-sm-block">
          <button type="button" class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="<?= e(t('Theme')) ?>" aria-label="<?= e(t('Theme')) ?>"><i class="bi bi-palette2"></i></button>
          <div class="dropdown-menu dropdown-menu-end theme-menu">
            <h6 class="dropdown-header"><?= e(t('Theme')) ?></h6>
            <?php foreach (ui_theme_list() as $key => [$tName, $tDesc]): ?>
              <button type="button" class="dropdown-item theme-option<?= ui_theme() === $key ? ' active' : '' ?>" data-set-theme="<?= $key ?>" aria-pressed="<?= ui_theme() === $key ? 'true' : 'false' ?>">
                <span class="theme-swatch swatch-<?= $key ?>" aria-hidden="true"><i></i><i></i><i></i></span>
                <span class="min-w-0"><b><?= e($tName) ?></b><small><?= e($tDesc) ?></small></span>
                <i class="bi bi-check2 theme-check"></i>
              </button>
            <?php endforeach; ?>
            <?= mode_switch() ?>
          </div>
        </div>
        <div class="dropdown" data-tour="help">
          <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(t('Help')) ?>" title="<?= e(t('Help')) ?>"><i class="bi bi-question-circle"></i></button>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php if (!$updatePending): ?><li><button type="button" class="dropdown-item" data-tour-start><i class="bi bi-signpost-split me-2"></i><?= e(t('Take the tour')) ?></button></li><?php endif; ?>
            <?php if ($whatsNew): ?><li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#whatsNew"><i class="bi bi-stars me-2"></i><?= e(t('What\'s new')) ?></button></li><?php endif; ?>
            <li><a class="dropdown-item" href="<?= e(url('help')) ?>"><i class="bi bi-book me-2"></i><?= e(t('Help guide')) ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item small" href="<?= e(APP_SUPPORT_URL) ?>" target="_blank" rel="noopener"><i class="bi bi-life-preserver me-2"></i><?= e(t('Contact support')) ?></a></li>
          </ul>
        </div>
        <div data-tour="lang"><?= lang_menu() ?></div>
        <div class="dropdown">
          <button class="avatar-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e($u['name']) ?>" title="<?= e($u['name']) ?>">
            <?= avatar($u['name']) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li class="px-2 pt-1 pb-2 d-flex align-items-center gap-2"><?= avatar($u['name']) ?><div class="min-w-0 lh-sm"><div class="fw-semibold text-truncate" style="color:var(--sy-text)"><?= e($u['name']) ?></div><div class="small text-muted text-truncate"><?= e(role_label($u['role'])) ?></div></div></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('profile')) ?>"><i class="bi bi-person me-2"></i><?= e(t('My Profile')) ?></a></li>
            <li class="d-sm-none"><h6 class="dropdown-header"><?= e(t('Theme')) ?></h6></li>
            <?php foreach (ui_theme_list() as $key => [$tName]): ?>
              <li class="d-sm-none"><button type="button" class="dropdown-item<?= ui_theme() === $key ? ' active' : '' ?>" data-set-theme="<?= $key ?>"><span class="theme-swatch swatch-<?= $key ?> me-2" aria-hidden="true"><i></i><i></i><i></i></span><?= e($tName) ?></button></li>
            <?php endforeach; ?>
            <li class="d-sm-none"><?= mode_switch() ?></li>
            <?php if (!$updatePending && hr_ready()): ?><li><a class="dropdown-item" href="<?= e(url('hr', ['a' => 'me'])) ?>"><i class="bi bi-person-vcard me-2"></i><?= e(t('My employee details')) ?></a></li><?php endif; ?>
            <?php if (!$updatePending && hr_ready() && val('SELECT 1 FROM salary_structures WHERE user_id = ? LIMIT 1', [$u['id']])): ?><li><a class="dropdown-item" href="<?= e(url('salary', ['a' => 'mine'])) ?>"><i class="bi bi-wallet2 me-2"></i><?= e(t('My salary')) ?></a></li><?php endif; ?>
            <?php if ($obMine): ?><li><a class="dropdown-item" href="<?= e(url('onboarding', ['a' => 'me'])) ?>"><i class="bi bi-list-check me-2"></i><?= e(t('My onboarding')) ?></a></li><?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li>
              <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?>
                <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i><?= e(t('Log out')) ?></button>
              </form>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item small text-muted" href="<?= e(url('about')) ?>"><i class="bi bi-info-circle me-2"></i><?= e(t('About :app', ['app' => APP_NAME])) ?> <span class="ltr">v<?= e(APP_VERSION) ?></span></a></li>
          </ul>
        </div>
      </div>
    </header>

    <main class="content">
      <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
          <?= e($f['msg']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(t('Close')) ?>"></button>
        </div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
    <footer class="app-footer">
      <span>&copy; <?= date('Y') ?> <?= e($company) ?></span>
      <?= powered_by_html() ?>
    </footer>
  </div>
</div>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script>window.APP = {csrf: <?= json_encode(csrf_token()) ?>, t: <?= json_encode([
    'confirm' => t('Are you sure?'),
    'saveFailed' => t('Could not save. The page will reload.'),
    'locating' => t('Getting your location…'),
    'locationRequired' => t('Your location is needed to start or close your day. Allow location access in your browser and try again.'),
], JSON_UNESCAPED_UNICODE) ?><?= $chatOn ? ', chatBadgeUrl: ' . json_encode(url('chat', ['a' => 'badge'])) . ', chatBadgeMs: ' . CHAT_BADGE_MS : '' ?>};</script>
<script src="<?= asset('js/app.js') ?>"></script>
<div class="modal cmdk" id="cmdk" tabindex="-1" aria-label="<?= e(t('Search or jump to…')) ?>" aria-hidden="true"
     data-q-projects="<?= e(url('projects', ['q' => '__Q__'])) ?>" data-q-tasks="<?= e(url('mytasks', ['q' => '__Q__'])) ?>"<?= can('users.view') ? ' data-q-people="' . e(url('users', ['q' => '__Q__'])) . '"' : '' ?>
     data-t-projects="<?= e(t('Search projects for “:q”')) ?>" data-t-tasks="<?= e(t('Search my tasks for “:q”')) ?>" data-t-people="<?= e(t('Search people for “:q”')) ?>"
     data-t-goto="<?= e(t('Go to')) ?>" data-t-search="<?= e(t('Search')) ?>">
  <div class="modal-dialog"><div class="modal-content">
    <div class="cmdk-input"><i class="bi bi-search"></i><input type="text" autocomplete="off" spellcheck="false" placeholder="<?= e(t('Search or jump to…')) ?>" aria-label="<?= e(t('Search or jump to…')) ?>" role="combobox" aria-expanded="true" aria-controls="cmdkList"><kbd>Esc</kbd></div>
    <div class="cmdk-list" id="cmdkList" role="listbox"></div>
    <div class="cmdk-empty d-none"><?= e(t('No matches')) ?></div>
    <div class="cmdk-foot d-none d-sm-flex"><span><kbd>↑</kbd> <kbd>↓</kbd> <?= e(t('to navigate')) ?></span><span><kbd>↵</kbd> <?= e(t('to open')) ?></span><span><kbd>Esc</kbd> <?= e(t('to close')) ?></span></div>
  </div></div>
</div>
<script src="<?= asset('js/shell.js') ?>"></script>
<?php if ($whatsNew) require APP_ROOT . '/views/partials/whats_new.php'; ?>
<?php if ($askSeyal): require APP_ROOT . '/views/partials/ask_panel.php'; ?><script src="<?= asset('js/ask.js') ?>"></script><?php endif; ?>
<?php if (!$updatePending): ?>
<script>window.SEYAL_TOUR = <?= json_encode(tour_config(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= asset('js/tour.js') ?>"></script>
<?php endif; ?>
<?php if (!empty($extraScripts)) foreach ($extraScripts as $s): ?>
<script src="<?= asset($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
