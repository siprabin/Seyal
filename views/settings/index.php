<?php
$tabLabels = [
    'general' => [t('General'), 'bi-sliders'],
    'email'   => [t('Email'), 'bi-envelope'],
    'daily'   => [t('Daily work'), 'bi-calendar-check'],
    'teams'   => [t('Microsoft Teams'), 'bi-microsoft-teams'],
    'ai'      => [t('Ask Seyal'), 'bi-stars'],
    'performance' => [t('Performance'), 'bi-graph-up'],
    'payroll' => [t('HR & Payroll'), 'bi-cash-coin'],
    'files'   => [t('File uploads'), 'bi-paperclip'],
    'backup'  => [t('Backup'), 'bi-database-down'],
    'demo'    => [t('Demo data'), 'bi-magic'],
    'system'  => [t('System'), 'bi-hdd-stack'],
];
$tabLabels = array_intersect_key($tabLabels, array_flip($tabs));
?>
<div class="page-head"><h1><?= e(t('Settings')) ?></h1></div>
<ul class="nav nav-tabs mb-3">
  <?php foreach ($tabLabels as $k => [$label, $icon]): ?>
    <li class="nav-item"><a class="nav-link<?= $tab === $k ? ' active' : '' ?>" href="<?= e(url('settings', ['tab' => $k])) ?>"><i class="bi <?= $icon ?>"></i> <?= e($label) ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if ($tab === 'general'): ?>
<form method="post" action="<?= e(url('settings', ['a' => 'general'])) ?>" class="card" style="max-width:720px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="mb-3">
      <label class="form-label" for="company_name"><?= e(t('Company name')) ?></label>
      <input class="form-control" id="company_name" name="company_name" value="<?= e(setting('company_name')) ?>" maxlength="120">
    </div>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="timezone"><?= e(t('Time zone')) ?></label>
        <select class="form-select" id="timezone" name="timezone">
          <?php foreach (timezone_identifiers_list() as $tz): ?><option<?= selected(setting('timezone', 'Asia/Kolkata'), $tz) ?>><?= e($tz) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="date_format"><?= e(t('Date format')) ?></label>
        <select class="form-select" id="date_format" name="date_format">
          <?php foreach (['d-m-Y', 'd/m/Y', 'd M Y', 'Y-m-d', 'm/d/Y'] as $fmt): ?>
            <option value="<?= e($fmt) ?>"<?= selected(setting('date_format', 'd-m-Y'), $fmt) ?>><?= e(date($fmt)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="default_lang"><?= e(t('Default language for new users')) ?></label>
        <select class="form-select" id="default_lang" name="default_lang">
          <?php foreach (SUPPORTED_LANGS as $code => $label): ?><option value="<?= e($code) ?>"<?= selected(setting('default_lang', 'en'), $code) ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
</form>

<?php elseif ($tab === 'email'): ?>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('settings', ['a' => 'email'])) ?>" class="card" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('SMTP server')) ?>
        <?= mail_configured() ? '<span class="badge bg-success ms-2">' . e(t('Configured')) . '</span>' : '<span class="badge bg-warning text-dark ms-2">' . e(t('Not set up')) . '</span>' ?></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="smtp_host"><?= e(t('SMTP host')) ?></label>
            <input class="form-control" id="smtp_host" name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="smtp_port"><?= e(t('Port')) ?></label>
            <input type="number" class="form-control" id="smtp_port" name="smtp_port" value="<?= e(setting('smtp_port', '587')) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="smtp_encryption"><?= e(t('Encryption')) ?></label>
            <select class="form-select" id="smtp_encryption" name="smtp_encryption">
              <?php foreach (['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => t('None')] as $k => $l): ?><option value="<?= $k ?>"<?= selected(setting('smtp_encryption', 'tls'), $k) ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="smtp_user"><?= e(t('Username')) ?></label>
            <input class="form-control" id="smtp_user" name="smtp_user" value="<?= e(setting('smtp_user')) ?>" autocomplete="off">
          </div>
          <div class="col-12">
            <label class="form-label" for="smtp_pass"><?= e(t('Password / app password')) ?></label>
            <input type="password" class="form-control" id="smtp_pass" name="smtp_pass" autocomplete="new-password" placeholder="<?= setting('smtp_pass') ? e(t('Saved — leave blank to keep')) : '' ?>">
            <?php if (setting('smtp_pass')): ?>
              <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="clear_pass" name="clear_pass" value="1"><label class="form-check-label small" for="clear_pass"><?= e(t('Remove saved password')) ?></label></div>
            <?php endif; ?>
            <div class="form-text"><?= e(t('Stored encrypted.')) ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="mail_from"><?= e(t('"From" email address')) ?></label>
            <input type="email" class="form-control" id="mail_from" name="mail_from" value="<?= e(setting('mail_from')) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="mail_from_name"><?= e(t('"From" name')) ?></label>
            <input class="form-control" id="mail_from_name" name="mail_from_name" value="<?= e(setting('mail_from_name')) ?>" placeholder="<?= e(setting('company_name')) ?>">
          </div>
        </div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
    </form>
  </div>
  <div class="col-lg-5">
    <form method="post" action="<?= e(url('settings', ['a' => 'test_email'])) ?>" class="card mb-3">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Send a test email')) ?></div>
      <div class="card-body">
        <input type="email" class="form-control mb-2" name="to" value="<?= e(user()['email']) ?>" required>
        <button class="btn btn-outline-primary btn-sm"<?= mail_configured() ? '' : ' disabled' ?>><i class="bi bi-send"></i> <?= e(t('Send test')) ?></button>
      </div>
    </form>
    <div class="card"><div class="card-body small">
      <strong><?= e(t('Common settings')) ?></strong>
      <ul class="mb-0 mt-2 ps-3">
        <li><strong>Gmail / Google Workspace:</strong> smtp.gmail.com · 587 · TLS · <?= e(t('use an App Password (Google Account → Security → 2-Step Verification → App passwords)')) ?></li>
        <li><strong>Hostinger:</strong> smtp.hostinger.com · 465 · SSL · <?= e(t('your mailbox email and password')) ?></li>
        <li><strong>Office 365:</strong> smtp.office365.com · 587 · TLS</li>
      </ul>
    </div></div>
  </div>
</div>

<?php elseif ($tab === 'daily'):
  $roles = daylog_roles();
  $cronPath = str_replace('\\', '/', APP_ROOT) . '/cron.php';
  $cronUrl = base_url() . '/cron.php?key=' . setting('cron_key', '');
  $isWin = DIRECTORY_SEPARATOR === '\\';
?>
<form method="post" action="<?= e(url('settings', ['a' => 'daily'])) ?>" class="row g-3">
  <?= csrf_field() ?>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><?= e(t('Who logs their day')) ?></div>
      <div class="card-body">
        <p class="small text-muted"><?= e(t('People in these roles log their work on My Day and appear in the manager digest. Anyone can still use My Day.')) ?></p>
        <?php foreach ([ROLE_SENIOR, ROLE_DEPT_HEAD, ROLE_MANAGER, ROLE_MEMBER] as $r): ?>
          <div class="form-check"><input class="form-check-input" type="checkbox" name="daylog_roles[]" value="<?= e($r) ?>" id="dr_<?= e($r) ?>"<?= checked(in_array($r, $roles, true)) ?>>
            <label class="form-check-label" for="dr_<?= e($r) ?>"><?= e(role_label($r)) ?></label></div>
        <?php endforeach; ?>
        <hr>
        <p class="small mb-0"><i class="bi bi-calendar-check"></i> <?= e(t('Working days, holidays, late start and who is marked "Not started" are set under People → Attendance → Settings.')) ?>
          <a href="<?= e(url('attendance', ['a' => 'settings'])) ?>"><?= e(t('Attendance settings')) ?></a> · <a href="<?= e(url('attendance', ['a' => 'holidays'])) ?>"><?= e(t('Holidays')) ?></a></p>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header"><?= e(t('Times')) ?></div>
      <div class="card-body row g-3">
        <?php foreach ([
            'remind_start_time' => [t('"Start your day" reminder after'), '11:00', ''],
            'remind_close_time' => [t('"Close your day" reminder after'), '19:00', ''],
            'digest_time'       => [t('Manager digest sent at'), '19:30', ''],
            'auto_close_time'   => [t('Auto-close open days at'), '23:30', t('Open days are closed and flagged.')],
        ] as $k => [$label, $def, $hint]): ?>
          <div class="col-sm-6">
            <label class="form-label small" for="<?= $k ?>"><?= e($label) ?></label>
            <input type="time" class="form-control" id="<?= $k ?>" name="<?= $k ?>" value="<?= e(time_setting($k, $def)) ?>">
            <?php if ($hint): ?><div class="form-text"><?= e($hint) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><?= e(t('Emails')) ?></div>
      <div class="card-body">
        <?php foreach ([
            'email_close_summary' => t('Email the Close Day summary to the person\'s manager'),
            'email_close_copy'    => t('Send the person a copy of their own summary'),
            'reminders_enabled'   => t('Send start / close reminders'),
            'digest_enabled'      => t('Send each manager a daily team digest'),
        ] as $k => $label): ?>
          <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="<?= $k ?>" name="<?= $k ?>" value="1"<?= checked(setting($k, '1') === '1') ?>>
            <label class="form-check-label" for="<?= $k ?>"><?= e($label) ?></label></div>
        <?php endforeach; ?>
        <?php if (!mail_configured()): ?><div class="alert alert-warning small mt-2 mb-0"><?= e(t('Email is not set up yet, so no emails will be sent.')) ?> <a href="<?= e(url('settings', ['tab' => 'email'])) ?>"><?= e(t('Set up email')) ?></a></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-geo-alt"></i> <?= e(t('Location at Start Day and Close Day')) ?></div>
      <div class="card-body">
        <?php $locMode = location_mode(); foreach ([
            'off'      => t('Off — do not record location'),
            'ask'      => t('Ask — record it when the person allows'),
            'required' => t('Required — the day cannot be started or closed without it'),
        ] as $k => $label): ?>
          <div class="form-check"><input class="form-check-input" type="radio" name="location_mode" id="loc_<?= $k ?>" value="<?= $k ?>"<?= checked($locMode === $k) ?>>
            <label class="form-check-label" for="loc_<?= $k ?>"><?= e($label) ?></label></div>
        <?php endforeach; ?>
        <p class="small text-muted mt-2 mb-1"><?= e(t('Managers see a map pin next to the start and close times in Team Day. Each person is told that their location is recorded, and the browser asks for their permission.')) ?></p>
        <p class="small text-muted mb-0"><?= e(t('Browsers only share location on HTTPS sites (and on localhost). On an office network opened as http://192.168…, location is not available, so use "Ask" there, not "Required". Phones are accurate; laptops locate by Wi-Fi and can be off by several hundred metres.')) ?></p>
        <?php if ($locMode !== 'off' && !is_secure_origin()): ?><div class="alert alert-warning small mt-2 mb-0"><i class="bi bi-exclamation-triangle"></i> <?= e(t('This site is not using HTTPS, so browsers will not share location.')) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-alarm"></i> <?= e(t('Scheduler (reminders, digests, auto-close)')) ?></div>
      <div class="card-body">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="builtin_scheduler" name="builtin_scheduler" value="1"<?= checked(setting('builtin_scheduler', '1') === '1') ?>>
          <label class="form-check-label" for="builtin_scheduler"><?= e(t('Built-in scheduler: run the jobs while people use the app (no setup needed)')) ?></label></div>
        <p class="small text-muted"><?= e(t('The built-in scheduler only runs while someone has the app open. For reminders on time every day, also set up a cron job to run every 5 minutes:')) ?></p>
        <div class="row g-3 small">
          <div class="col-lg-6">
            <strong>Hostinger</strong> — hPanel → Advanced → Cron Jobs → <?= e(t('every 5 minutes')) ?>:
            <pre class="bg-light border rounded p-2 mt-1 mb-0 user-select-all">/usr/bin/php <?= e($isWin ? '/home/USER/domains/DOMAIN/public_html/cron.php' : $cronPath) ?></pre>
          </div>
          <div class="col-lg-6">
            <strong>XAMPP (Windows)</strong> — <?= e(t('Task Scheduler → Create Task → trigger every 5 minutes → action:')) ?>
            <pre class="bg-light border rounded p-2 mt-1 mb-0 user-select-all">C:\xampp\php\php.exe "<?= e($isWin ? str_replace('/', '\\', $cronPath) : 'C:\xampp\htdocs\seyal\cron.php') ?>"</pre>
          </div>
          <div class="col-12">
            <?= e(t('Or, if your host only allows a URL:')) ?>
            <pre class="bg-light border rounded p-2 mt-1 mb-1 user-select-all"><?= e($cronUrl) ?></pre>
            <span class="text-muted"><?= e(t('Last run:')) ?> <?= e(setting('scheduler_last_run') ? fmt_datetime(setting('scheduler_last_run')) : t('Never')) ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 d-flex gap-2">
    <button class="btn btn-primary"><?= e(t('Save')) ?></button>
  </div>
</form>
<form method="post" action="<?= e(url('settings', ['a' => 'cron_key'])) ?>" class="mt-2" data-confirm="<?= e(t('Create a new key? The old cron URL will stop working.')) ?>">
  <?= csrf_field() ?><button class="btn btn-sm btn-link px-0"><?= e(t('Create a new cron key')) ?></button>
</form>

<?php elseif ($tab === 'teams'): ?>
<div class="row g-3">
  <div class="col-lg-6">
    <form method="post" action="<?= e(url('settings', ['a' => 'teams'])) ?>" class="card mb-3" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Teams channel')) ?>
        <?= teams_configured() ? '<span class="badge bg-success ms-2">' . e(t('Configured')) . '</span>' : '<span class="badge bg-warning text-dark ms-2">' . e(t('Not set up')) . '</span>' ?></div>
      <div class="card-body">
        <label class="form-label" for="teams_webhook_url"><?= e(t('Workflow webhook URL')) ?></label>
        <input type="url" class="form-control" id="teams_webhook_url" name="teams_webhook_url" placeholder="<?= teams_configured() ? e(t('Saved — leave blank to keep')) : 'https://…' ?>">
        <?php if (teams_configured()): ?>
          <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="clear_hook" name="clear_hook" value="1"><label class="form-check-label small" for="clear_hook"><?= e(t('Remove saved URL')) ?></label></div>
        <?php endif; ?>
        <div class="form-text"><?= e(t('Stored encrypted. Anyone with this URL can post to the channel, so keep it private.')) ?></div>
        <hr>
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="teams_post_close" name="teams_post_close" value="1"<?= checked(setting('teams_post_close', '1') === '1') ?>>
          <label class="form-check-label" for="teams_post_close"><?= e(t('Post each person\'s Close Day summary')) ?></label></div>
        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="teams_post_digest" name="teams_post_digest" value="1"<?= checked(setting('teams_post_digest', '1') === '1') ?>>
          <label class="form-check-label" for="teams_post_digest"><?= e(t('Post a team summary at digest time')) ?></label></div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
    </form>
    <form method="post" action="<?= e(url('settings', ['a' => 'teams_test'])) ?>">
      <?= csrf_field() ?><button class="btn btn-outline-primary"<?= teams_configured() ? '' : ' disabled' ?>><i class="bi bi-send"></i> <?= e(t('Send a test message')) ?></button>
    </form>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><i class="bi bi-list-ol"></i> <?= e(t('How to get the webhook URL')) ?></div>
      <div class="card-body small">
        <ol class="ps-3 mb-2">
          <li><?= e(t('In Microsoft Teams, go to the channel where reports should appear.')) ?></li>
          <li><?= e(t('Click ••• (More options) next to the channel name → Workflows.')) ?></li>
          <li><?= e(t('Choose the template "Post to a channel when a webhook request is received".')) ?></li>
          <li><?= e(t('Give it a name (e.g. "Daily reports"), check the team and channel, then click Add workflow / Create.')) ?></li>
          <li><?= e(t('Copy the URL that Teams shows at the end.')) ?></li>
          <li><?= e(t('Paste it here, click Save, then Send a test message.')) ?></li>
        </ol>
        <p class="text-muted mb-0"><?= e(t('The workflow posts as the person who created it ("via Workflows"). If that person leaves the company, create the workflow again and paste the new URL.')) ?></p>
      </div>
    </div>
  </div>
</div>

<?php elseif ($tab === 'ai'):
    $aiCfg = ai_config();
    $aiProviders = ai_providers();
?>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('settings', ['a' => 'ai'])) ?>" class="card mb-3" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Ask Seyal')) ?>
        <?php if ($aiCfg['enabled'] && (ai_configured() || ai_personal_allowed())): ?><span class="badge bg-success ms-2"><?= e(t('On')) ?></span>
        <?php elseif (!ai_configured() && !ai_personal_allowed()): ?><span class="badge bg-warning text-dark ms-2"><?= e(t('Not set up')) ?></span>
        <?php else: ?><span class="badge bg-secondary ms-2"><?= e(t('Off')) ?></span><?php endif; ?></div>
      <div class="card-body">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="ai_enabled" name="ai_enabled" value="1"<?= checked($aiCfg['enabled']) ?>>
          <label class="form-check-label" for="ai_enabled"><?= e(t('Turn on Ask Seyal for people with the "Ask Seyal" permission')) ?></label></div>
        <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="ai_personal_keys" name="ai_personal_keys" value="1"<?= checked(ai_personal_allowed()) ?>>
          <label class="form-check-label" for="ai_personal_keys"><?= e(t('Let people add their own AI key in My Profile')) ?></label>
          <div class="form-text"><?= e(t('A person\'s own key is used only for their questions, instead of the company AI. It is stored encrypted and nobody else can see or use it.')) ?></div></div>

        <h3 class="h6 mt-3"><?= e(t('Company AI (optional)')) ?></h3>
        <p class="small text-muted"><?= e(t('Used by everyone who has not added their own key. Leave the key empty if only personal keys should be used.')) ?></p>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="ai_provider"><?= e(t('AI provider')) ?></label>
            <select class="form-select" id="ai_provider" name="ai_provider">
              <?php foreach ($aiProviders as $k => $pv): ?><option value="<?= e($k) ?>"<?= selected($aiCfg['provider'], $k) ?>><?= e(t($pv['label'])) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ai_model"><?= e(t('Model')) ?></label>
            <input class="form-control" id="ai_model" name="ai_model" value="<?= e($aiCfg['model']) ?>" list="ai_models" maxlength="80">
            <datalist id="ai_models"><?php foreach ($aiProviders as $pv): foreach ($pv['models'] as $m): ?><option value="<?= e($m) ?>"><?php endforeach; endforeach; ?></datalist>
            <div class="form-text"><?= e(t('The model name exactly as your provider lists it.')) ?></div>
          </div>
          <div class="col-12">
            <label class="form-label" for="ai_api_key"><?= e(t('API key')) ?></label>
            <input type="password" class="form-control" id="ai_api_key" name="ai_api_key" placeholder="<?= $aiCfg['key'] !== '' ? e(t('Saved (:hint). Leave blank to keep it.', ['hint' => ai_key_hint($aiCfg['key'])])) : '' ?>">
            <?php if ($aiCfg['key'] !== ''): ?>
              <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="clear_key" name="clear_key" value="1"><label class="form-check-label small" for="clear_key"><?= e(t('Remove saved key')) ?></label></div>
            <?php endif; ?>
            <div class="form-text"><?= e(t('Stored encrypted. Changing the provider removes the saved key.')) ?>
              <span data-ai-local<?= $aiCfg['provider'] === 'local' ? '' : ' hidden' ?>><?= e(t('A local model needs no key: leave it blank.')) ?></span></div>
          </div>
          <div class="col-md-8" data-ai-local<?= $aiCfg['provider'] === 'local' ? '' : ' hidden' ?>>
            <label class="form-label" for="ai_base_url"><?= e(t('Server address')) ?></label>
            <input type="url" class="form-control" id="ai_base_url" name="ai_base_url" value="<?= e($aiCfg['base_url'] !== '' ? $aiCfg['base_url'] : AI_LOCAL_URL) ?>" placeholder="<?= e(AI_LOCAL_URL) ?>">
            <div class="form-text"><?= e(t('For Ollama on the same computer as Seyal, keep :url', ['url' => AI_LOCAL_URL])) ?></div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="ai_daily_limit"><?= e(t('Questions per person per day')) ?></label>
            <input type="number" min="0" max="1000" class="form-control" id="ai_daily_limit" name="ai_daily_limit" value="<?= (int)$aiCfg['limit'] ?>">
            <div class="form-text"><?= e(t('On the company AI only. 0 = no limit.')) ?></div>
          </div>
        </div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
    </form>
    <form method="post" action="<?= e(url('settings', ['a' => 'ai_test'])) ?>">
      <?= csrf_field() ?><button class="btn btn-outline-primary"<?= ai_configured() ? '' : ' disabled' ?>><i class="bi bi-plug"></i> <?= e(t('Test connection')) ?></button>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-shield-check"></i> <?= e(t('What Ask Seyal can see')) ?></div>
      <div class="card-body small">
        <ul class="ps-3 mb-2">
          <li><?= e(t('Only what the person asking can already see in Seyal: their own work, and their team and projects if they manage people.')) ?></li>
          <li><?= e(t('Their own leave balance, payslip totals, expense claims and loans. Never anyone else\'s, even for HR.')) ?></li>
          <li><?= e(t('Never employee records (ID, bank, documents), other people\'s salaries or chat messages. It cannot change anything.')) ?></li>
          <li><?= e(t('Questions and answers are private to the person who asked. This page shows counts only.')) ?></li>
        </ul>
        <p class="text-muted mb-0"><?= e(t('The facts needed for each answer (names, titles, dates and numbers) are sent to the AI provider. Check that this is allowed by your company\'s data policy.')) ?></p>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><i class="bi bi-bar-chart"></i> <?= e(t('Last 30 days')) ?></div>
      <div class="card-body small">
        <p class="mb-2"><?= e(t(':n questions from :people people, :failed failed.', ['n' => (int)$aiUsage['n'], 'people' => (int)$aiUsage['people'], 'failed' => (int)$aiUsage['failed']])) ?>
          <?= e(t(':own on their own key.', ['own' => (int)$aiUsage['own']])) ?>
          <span class="text-muted"><?= e(t('Company AI tokens: :in in, :out out.', ['in' => number_format((int)$aiUsage['tin']), 'out' => number_format((int)$aiUsage['tout'])])) ?></span></p>
        <p class="text-muted mb-2"><?= e(t('People using their own key: :n', ['n' => $aiOwnKeys])) ?></p>
        <?php if ($aiPeople): ?>
          <table class="table table-sm mb-0">
            <tr><th><?= e(t('Name')) ?></th><th class="text-end"><?= e(t('Questions')) ?></th><th class="text-end"><?= e(t('Own key')) ?></th><th class="text-end"><?= e(t('Failed')) ?></th></tr>
            <?php foreach ($aiPeople as $q): ?>
              <tr><td><?= e($q['name']) ?></td><td class="text-end"><?= (int)$q['n'] ?></td><td class="text-end"><?= (int)$q['own'] ?></td><td class="text-end"><?= (int)$q['failed'] ?></td></tr>
            <?php endforeach; ?>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
document.getElementById('ai_provider').addEventListener('change', function () {
  var local = this.value === 'local';
  document.querySelectorAll('[data-ai-local]').forEach(function (el) { el.hidden = !local; });
});
</script>
<?php elseif ($tab === 'performance'): ?>
<form method="post" action="<?= e(url('settings', ['a' => 'performance'])) ?>" class="card" style="max-width:760px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="alert alert-light border small"><i class="bi bi-calculator"></i>
      <?= e(t('Performance score = Σ(weightage × quality × on-time) ÷ Σ(weightage × 5) × 100, over the tasks rated in the period.')) ?></div>
    <div class="mb-3">
      <label class="form-label" for="late_factor"><?= e(t('Value of a late task')) ?></label>
      <input type="number" step="0.05" min="0" max="1" class="form-control" id="late_factor" name="late_factor" value="<?= e((string)late_factor()) ?>" style="max-width:140px">
      <div class="form-text"><?= e(t('1 = lateness is ignored, 0.7 = a late task counts 70% (default), 0 = late tasks earn nothing.')) ?></div>
    </div>
    <div class="mb-1">
      <label class="form-label" for="rag_amber_days"><?= e(t('"At risk" margin (days)')) ?></label>
      <input type="number" min="0" max="90" class="form-control" id="rag_amber_days" name="rag_amber_days" value="<?= amber_days() ?>" style="max-width:140px">
      <div class="form-text"><?= e(t('A project whose forecast is up to this many days after its target date is 🟡 At risk; later than that is 🔴 Off track.')) ?></div>
    </div>
  </div>
  <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
</form>

<?php elseif ($tab === 'payroll'): $logoUrl = org_logo_url(); $india = company_country() === 'IN'; $locked = payroll_started(); ?>
<form method="post" action="<?= e(url('settings', ['a' => 'payroll'])) ?>" enctype="multipart/form-data" class="row g-3" style="max-width:960px">
  <?= csrf_field() ?>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-globe2"></i> <?= e(t('Country and currency')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-6">
          <label class="form-label" for="company_country"><?= e(t('Country')) ?></label>
          <select class="form-select" id="company_country" name="company_country"<?= $locked ? ' disabled' : '' ?>
                  data-country-currency="<?= e(json_encode(array_combine(array_keys(countries()), array_map('country_currency', array_keys(countries()))))) ?>">
            <?php foreach (countries() as $code => $name): ?><option value="<?= e($code) ?>"<?= selected(company_country(), $code) ?>><?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="currency"><?= e(t('Currency')) ?></label>
          <select class="form-select" id="currency" name="currency"<?= $locked ? ' disabled' : '' ?>>
            <?php foreach (currencies() as $code => $cur): ?><option value="<?= e($code) ?>"<?= selected(currency_code(), $code) ?>><?= e($code . ' · ' . $cur[0]) ?></option><?php endforeach; ?>
          </select>
        </div>
        <p class="small text-muted mb-0">
          <?= e(t('Payroll follows the country. India has PF, ESI, professional tax and income tax built in. For other countries, set up their contributions and income tax under Payroll → Statutory rules.')) ?>
          <?= e($locked ? t('These cannot be changed now that payroll has been run: amounts are never converted between currencies.')
              : t('Set these before adding salaries. Once a payroll has been run they cannot be changed, as amounts are never converted between currencies.')) ?>
        </p>
      </div>
    </div>
  </div>
<?php if (!$india): $byProvider = setting('payroll_provider', '0') === '1'; ?>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-calculator"></i> <?= e(t('Who works out pay')) ?></div>
      <div class="card-body">
        <div class="form-check">
          <input class="form-check-input" type="radio" name="payroll_provider" id="pp0" value="0"<?= checked(!$byProvider) ?>>
          <label class="form-check-label" for="pp0"><?= e(t('Seyal, with the statutory rules you set up')) ?></label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="payroll_provider" id="pp1" value="1"<?= checked($byProvider) ?>>
          <label class="form-check-label" for="pp1"><?= e(t('Our payroll provider or accountant')) ?></label>
        </div>
        <div class="form-text"><?= e(t('With a provider, each payroll run exports their inputs (days, salaries, adjustments) and imports their results (net pay, income tax, contributions). Payslips then show the provider\'s figures.')) ?></div>
      </div>
    </div>
  </div>
<?php endif; ?>
<?php if (!$locked): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var country = document.getElementById('company_country'), currency = document.getElementById('currency');
  var map = JSON.parse(country.getAttribute('data-country-currency'));
  country.addEventListener('change', function () { if (map[country.value]) currency.value = map[country.value]; });
});
</script>
<?php endif; ?>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-building"></i> <?= e(t('Company details on payslips')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-7">
          <label class="form-label" for="org_legal_name"><?= e(t('Registered company name')) ?></label>
          <input class="form-control" id="org_legal_name" name="org_legal_name" maxlength="150" value="<?= e(setting('org_legal_name', '')) ?>" placeholder="<?= e(setting('company_name', APP_NAME)) ?>">
          <div class="form-text"><?= e(t('Leave empty to use the company name from General settings.')) ?></div>
        </div>
        <div class="col-md-5">
          <label class="form-label" for="org_logo"><?= e(t('Logo')) ?></label>
          <?php if ($logoUrl): ?>
            <div class="d-flex align-items-center gap-2 mb-2">
              <img src="<?= e($logoUrl) ?>" alt="<?= e(t('Logo')) ?>" style="max-height:48px;max-width:180px" class="border rounded p-1 bg-white">
              <button class="btn btn-sm btn-outline-danger" formaction="<?= e(url('settings', ['a' => 'payroll_logo_delete'])) ?>" data-confirm="<?= e(t('Remove the logo?')) ?>"><i class="bi bi-trash"></i> <?= e(t('Remove')) ?></button>
            </div>
          <?php endif; ?>
          <input type="file" class="form-control" id="org_logo" name="org_logo" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
          <div class="form-text"><?= e(t('PNG, JPG or WEBP, up to 1 MB.')) ?></div>
        </div>
        <div class="col-12">
          <label class="form-label" for="org_address"><?= e(t('Registered address')) ?></label>
          <textarea class="form-control" id="org_address" name="org_address" rows="3" maxlength="500"><?= e(setting('org_address', '')) ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-card-heading"></i> <?= e(t('Statutory registration numbers')) ?></div>
      <div class="card-body row g-3">
        <?php if (!$india): ?>
          <div class="col-md-6">
            <label class="form-label" for="org_tax_id"><?= e(t('Company tax or registration number')) ?></label>
            <input class="form-control font-monospace text-uppercase" id="org_tax_id" name="org_tax_id" maxlength="40" value="<?= e(setting('org_tax_id', '')) ?>">
            <div class="form-text"><?= e(t('Shown on payslips.')) ?></div>
          </div>
          <?php if (company_country() === 'AE'): ?>
          <div class="col-md-6">
            <label class="form-label" for="wps_employer_id"><?= e(t('MOHRE employer ID (WPS)')) ?></label>
            <input class="form-control font-monospace" id="wps_employer_id" name="wps_employer_id" maxlength="13" inputmode="numeric" placeholder="1234567890123" value="<?= e(setting('wps_employer_id', '')) ?>">
            <div class="form-text"><?= e(t('13 digits, from the Ministry of Human Resources. Used in the WPS salary file.')) ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="wps_bank_routing"><?= e(t('Employer\'s bank routing code (WPS)')) ?></label>
            <input class="form-control font-monospace" id="wps_bank_routing" name="wps_bank_routing" maxlength="9" inputmode="numeric" placeholder="123456789" value="<?= e(setting('wps_bank_routing', '')) ?>">
            <div class="form-text"><?= e(t('9 digits: the bank or exchange house that sends the salaries.')) ?></div>
          </div>
          <?php endif; ?>
          <?php if (gratuity_on()): $gc = gratuity_components(); ?>
          <div class="col-12">
            <span class="form-label d-block"><?= e(t('End-of-service gratuity is worked out on')) ?></span>
            <?php foreach (array_filter(salary_components(), fn($x) => $x['kind'] === 'earning') as $comp): ?>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="gc_<?= e($comp['code']) ?>" name="gratuity_components[]" value="<?= e($comp['code']) ?>"<?= checked(in_array($comp['code'], $gc, true)) ?>>
                <label class="form-check-label" for="gc_<?= e($comp['code']) ?>"><?= e($comp['name']) ?></label>
              </div>
            <?php endforeach; ?>
            <div class="form-text"><?= e(company_country() === 'SA' ? t('Usually basic pay and housing allowance.') : t('Usually basic pay only.')) ?></div>
          </div>
          <?php endif; ?>
        <?php else: ?>
        <?php foreach ([
            'org_pan'      => [t('Company PAN'), 'ABCDE1234F', 10],
            'org_tan'      => [t('TAN (for TDS)'), 'ABCD12345E', 10],
            'org_pf_code'  => [t('PF establishment code'), 'TNMAS0012345000', 22],
            'org_esi_code' => [t('ESI employer code'), '12345678901234567', 17],
        ] as $k => [$label, $ph, $max]): ?>
          <div class="col-md-6">
            <label class="form-label" for="<?= $k ?>"><?= e($label) ?></label>
            <input class="form-control font-monospace text-uppercase" id="<?= $k ?>" name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= e(setting($k, '')) ?>" placeholder="<?= e($ph) ?>">
          </div>
        <?php endforeach; ?>
        <div class="col-md-6">
          <label class="form-label" for="default_pt_state"><?= e(t('Default professional tax state')) ?></label>
          <select class="form-select" id="default_pt_state" name="default_pt_state">
            <?php foreach (pt_states() as $code => $name): ?><option value="<?= e($code) ?>"<?= selected(setting('default_pt_state', 'NONE'), $code) ?>><?= e($name) ?></option><?php endforeach; ?>
          </select>
          <div class="form-text"><?= e(t('Used for anyone whose employee record does not name a state.')) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-calendar3"></i> <?= e(t('Pay cycle')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label" for="fy_start_month"><?= e(t('Financial year starts in')) ?></label>
          <select class="form-select" id="fy_start_month" name="fy_start_month">
            <?php foreach (month_names() as $m => $name): ?><option value="<?= $m ?>"<?= selected(payroll_fy_start_month(), $m) ?>><?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="pay_day"><?= e(t('Salary is paid on')) ?></label>
          <select class="form-select" id="pay_day" name="pay_day">
            <option value="0"<?= selected(setting('pay_day', '0'), '0') ?>><?= e(t('Last day of the month')) ?></option>
            <?php for ($d = 1; $d <= 28; $d++): ?><option value="<?= $d ?>"<?= selected(setting('pay_day', '0'), $d) ?>><?= e(t('Day :n of the next month', ['n' => $d])) ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="col-12">
          <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="payroll_two_person" name="payroll_two_person" value="1"<?= checked(setting('payroll_two_person', '0') === '1') ?>>
            <label class="form-check-label" for="payroll_two_person"><?= e(t('A second person must approve each payroll run before it is locked')) ?></label></div>
          <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="payslip_show_employer" name="payslip_show_employer" value="1"<?= checked(setting('payslip_show_employer', '0') === '1') ?>>
            <label class="form-check-label" for="payslip_show_employer"><?= e($india ? t('Show employer contributions (PF, ESI, gratuity) on payslips') : t('Show employer contributions on payslips')) ?></label></div>
        </div>
        <p class="small text-muted mb-0"><?= e(t('Salary is worked out for each calendar month. Employees see their payslips under My salary once a payroll is locked.')) ?></p>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card" id="offer-letter">
      <div class="card-header"><i class="bi bi-envelope-paper"></i> <?= e(t('Offer letter')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label" for="offer_signatory_name"><?= e(t('Signed by')) ?></label>
          <input class="form-control" id="offer_signatory_name" name="offer_signatory_name" value="<?= e(setting('offer_signatory_name', '')) ?>" maxlength="120" placeholder="<?= e(t('e.g. Priya Sharma')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="offer_signatory_title"><?= e(t('Their title')) ?></label>
          <input class="form-control" id="offer_signatory_title" name="offer_signatory_title" value="<?= e(setting('offer_signatory_title', '')) ?>" maxlength="120" placeholder="<?= e(t('e.g. HR Manager')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="offer_valid_days"><?= e(t('Days to accept')) ?></label>
          <input type="number" class="form-control" id="offer_valid_days" name="offer_valid_days" min="1" max="90" value="<?= offer_valid_days() ?>">
        </div>
        <div class="col-12">
          <label class="form-label" for="offer_letter_template"><?= e(t('Letter text')) ?></label>
          <textarea class="form-control font-monospace small" id="offer_letter_template" name="offer_letter_template" rows="14" maxlength="8000"><?= e(offer_template()) ?></textarea>
          <div class="form-text"><?= e(t('Leave a blank line between paragraphs. A paragraph that uses a detail the person does not have (for example no manager) is left out. Clear the box to go back to the standard text. The salary annexure is added below the letter.')) ?></div>
          <div class="small mt-2"><?php foreach (offer_placeholders() as $k => $label): ?><span class="badge bg-light text-dark border me-1 mb-1 fw-normal"><code>{<?= e($k) ?>}</code> <?= e($label) ?></span><?php endforeach; ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
</form>

<?php elseif ($tab === 'backup'): ?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header"><i class="bi bi-database-down"></i> <?= e(t('Database backups')) ?></div>
      <div class="card-body">
        <p class="small text-muted"><?= e(t('A backup is a complete copy of the database (all users, projects, tasks, logs and settings) as an SQL file. Download it and keep it somewhere safe.')) ?></p>
        <form method="post" action="<?= e(url('settings', ['a' => 'backup_now'])) ?>" class="mb-3"><?= csrf_field() ?>
          <button class="btn btn-primary"><i class="bi bi-database-check"></i> <?= e(t('Back up now')) ?></button></form>
        <table class="table table-sm small mb-0">
          <thead class="table-light"><tr><th><?= e(t('File')) ?></th><th><?= e(t('Created')) ?></th><th class="text-end"><?= e(t('Size')) ?></th><th></th></tr></thead>
          <tbody>
          <?php foreach ($backups as $b): ?>
            <tr>
              <td class="ltr text-break"><?= e($b['name']) ?></td>
              <td class="text-nowrap"><?= e(fmt_datetime($b['time'])) ?></td>
              <td class="text-end text-nowrap"><?= e(human_size((int)$b['size'])) ?></td>
              <td class="text-end text-nowrap">
                <form method="post" action="<?= e(url('settings', ['a' => 'backup_download'])) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="file" value="<?= e($b['name']) ?>"><button class="btn btn-sm btn-outline-primary py-0" title="<?= e(t('Download')) ?>"><i class="bi bi-download"></i></button></form>
                <form method="post" action="<?= e(url('settings', ['a' => 'backup_delete'])) ?>" class="d-inline" data-confirm="<?= e(t('Delete this backup file?')) ?>"><?= csrf_field() ?><input type="hidden" name="file" value="<?= e($b['name']) ?>"><button class="btn btn-sm btn-outline-danger py-0" title="<?= e(t('Delete')) ?>"><i class="bi bi-trash"></i></button></form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$backups): ?><tr><td colspan="4" class="text-muted text-center py-3"><?= e(t('No backups yet.')) ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><i class="bi bi-paperclip"></i> <?= e(t('File attachments')) ?></div>
      <div class="card-body small">
        <p class="text-muted"><?= e(t('Task attachments are stored as files, not in the database. Download them as a ZIP to keep with your database backup.')) ?></p>
        <form method="post" action="<?= e(url('settings', ['a' => 'uploads_zip'])) ?>"><?= csrf_field() ?><button class="btn btn-outline-primary btn-sm"><i class="bi bi-file-zip"></i> <?= e(t('Download attachments (ZIP)')) ?></button></form>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <form method="post" action="<?= e(url('settings', ['a' => 'backup_settings'])) ?>" class="card mb-3">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Automatic backup')) ?></div>
      <div class="card-body">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="auto_backup" name="auto_backup" value="1"<?= checked(setting('auto_backup', '1') === '1') ?>>
          <label class="form-check-label" for="auto_backup"><?= e(t('Make a backup automatically every night')) ?></label></div>
        <label class="form-label small" for="backup_keep"><?= e(t('Keep the last (automatic backups)')) ?></label>
        <input type="number" min="1" max="90" class="form-control form-control-sm" id="backup_keep" name="backup_keep" value="<?= e(setting('backup_keep', '14')) ?>" style="max-width:120px">
        <div class="form-text"><?= e(t('Runs with the scheduler (see Settings → Daily work). Manual backups are never deleted automatically.')) ?></div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary btn-sm"><?= e(t('Save')) ?></button></div>
    </form>
    <div class="card"><div class="card-body small">
      <strong><?= e(t('How to restore')) ?></strong>
      <ol class="ps-3 mb-0 mt-2">
        <li><?= e(t('Open phpMyAdmin (XAMPP: http://localhost/phpmyadmin, Hostinger: hPanel → Databases → phpMyAdmin).')) ?></li>
        <li><?= e(t('Select the app\'s database, choose Import, and pick the backup file (.sql.gz works directly).')) ?></li>
        <li><?= e(t('For attachments, unzip them back into the app\'s uploads folder.')) ?></li>
      </ol>
    </div></div>
  </div>
</div>

<?php elseif ($tab === 'files'): ?>
<form method="post" action="<?= e(url('settings', ['a' => 'files'])) ?>" class="card" style="max-width:720px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="mb-3">
      <label class="form-label" for="upload_max_mb"><?= e(t('Maximum file size (MB)')) ?></label>
      <input type="number" min="1" max="200" class="form-control" id="upload_max_mb" name="upload_max_mb" value="<?= e(setting('upload_max_mb', '10')) ?>" style="max-width:160px">
      <div class="form-text"><?= e(t('Your server allows up to :n per upload (upload_max_filesize in php.ini).', ['n' => ini_get('upload_max_filesize')])) ?></div>
    </div>
    <div class="mb-1">
      <label class="form-label" for="upload_extensions"><?= e(t('Allowed file types')) ?></label>
      <input class="form-control" id="upload_extensions" name="upload_extensions" value="<?= e(setting('upload_extensions', 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg,gif,webp,zip,rar,7z,mp4,mp3')) ?>">
      <div class="form-text"><?= e(t('Comma separated. Script and web-page types are always blocked for safety.')) ?></div>
    </div>
  </div>
  <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
</form>

<?php elseif ($tab === 'demo'): ?>
<div class="card" style="max-width:820px">
  <div class="card-body">
    <p><?= e(t('Demo data adds a sample company (3 departments, 9 people, 3 clients, 4 projects with tasks and subtasks, plus a week of daily work logs) so you can try every screen. Wiping removes only the demo records; anything you created yourself stays.')) ?></p>
    <?php if (!$demoLoaded): ?>
      <form method="post" action="<?= e(url('settings', ['a' => 'demo_load'])) ?>">
        <?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-magic"></i> <?= e(t('Load demo data')) ?></button>
      </form>
    <?php else: ?>
      <div class="alert alert-info small"><?= e(t('Demo data is loaded. All demo users have the password:')) ?> <code><?= e(DEMO_PASSWORD) ?></code></div>
      <div class="table-card mb-3">
        <table class="table table-sm small">
          <thead class="table-light"><tr><th><?= e(t('Name')) ?></th><th><?= e(t('Email')) ?></th><th><?= e(t('Role')) ?></th></tr></thead>
          <tbody><?php foreach ($demoUsers as $du): ?><tr><td><?= e($du['name']) ?></td><td><code><?= e($du['email']) ?></code></td><td><?= e(role_label($du['role'])) ?></td></tr><?php endforeach; ?></tbody>
        </table>
      </div>
      <form method="post" action="<?= e(url('settings', ['a' => 'demo_wipe'])) ?>" data-confirm="<?= e(t('Remove all demo data?')) ?>">
        <?= csrf_field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i> <?= e(t('Wipe demo data')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php elseif ($tab === 'system'): ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><?= e(t('System information')) ?></div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item d-flex"><span class="text-muted"><?= e(t('App version')) ?></span><span class="ms-auto"><?= e(APP_NAME) ?> <?= e(APP_VERSION) ?></span></li>
        <li class="list-group-item d-flex"><span class="text-muted">PHP</span><span class="ms-auto"><?= e(PHP_VERSION) ?></span></li>
        <li class="list-group-item d-flex"><span class="text-muted"><?= e(t('Database')) ?></span><span class="ms-auto"><?= e($dbVersion) ?></span></li>
        <li class="list-group-item d-flex"><span class="text-muted"><?= e(t('Uploads folder writable')) ?></span><span class="ms-auto"><?= $uploadsWritable ? '<span class="text-success">' . e(t('Yes')) . '</span>' : '<span class="text-danger">' . e(t('No')) . '</span>' ?></span></li>
        <li class="list-group-item d-flex"><span class="text-muted"><?= e(t('Server time')) ?></span><span class="ms-auto"><?= e(fmt_datetime(now())) ?></span></li>
      </ul>
      <?php if ($installDirExists): ?>
        <div class="card-body"><div class="alert alert-warning small mb-0"><i class="bi bi-shield-exclamation"></i> <?= e(t('For extra safety you can delete the install/index.php file now. The installer is locked anyway, but removing it is good practice. Keep the install/migrations folder — updates need it.')) ?></div></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><?= e(t('Database updates')) ?></div>
      <div class="card-body">
        <?php if ($pending): ?>
          <div class="alert alert-warning small"><?= e(t('New updates are ready to install:')) ?> <code><?= e(implode(', ', $pending)) ?></code></div>
          <form method="post" action="<?= e(url('settings', ['a' => 'migrate'])) ?>" data-confirm="<?= e(t('Take a database backup first. Run the updates now?')) ?>">
            <?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-arrow-up-circle"></i> <?= e(t('Run database updates')) ?></button>
          </form>
        <?php else: ?>
          <p class="text-success small"><i class="bi bi-check-circle"></i> <?= e(t('Database is up to date.')) ?></p>
        <?php endif; ?>
        <ul class="small text-muted mt-3 mb-0 ps-3">
          <?php foreach ($applied as $m): ?><li><?= e($m['id']) ?> — <?= e(fmt_datetime($m['applied_at'])) ?></li><?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>
  <?php if (!$pending): ?>
  <div class="col-12">
    <div class="card table-card">
      <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span><i class="bi bi-send"></i> <?= e(t('Recent emails and Teams posts')) ?></span>
        <span class="small text-muted"><?= e(t('Scheduler last run:')) ?> <?= e(setting('scheduler_last_run') ? fmt_datetime(setting('scheduler_last_run')) : t('Never')) ?></span>
        <form method="post" action="<?= e(url('settings', ['a' => 'run_scheduler'])) ?>" class="ms-auto"><?= csrf_field() ?>
          <button class="btn btn-sm btn-outline-primary"><i class="bi bi-play"></i> <?= e(t('Run scheduler now')) ?></button></form>
      </div>
      <table class="table table-sm small mb-0">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Time')) ?></th><th><?= e(t('Type')) ?></th><th><?= e(t('To')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($notifications as $n): ?>
          <tr>
            <td class="ps-3 text-nowrap"><?= e(fmt_datetime($n['created_at'])) ?></td>
            <td><i class="bi <?= $n['channel'] === 'teams' ? 'bi-microsoft-teams' : 'bi-envelope' ?>"></i> <?= e($n['kind']) ?><?= $n['user_name'] ? ' · ' . e($n['user_name']) : '' ?></td>
            <td class="text-break"><?= e($n['recipient']) ?></td>
            <td><?= $n['status'] === 'ok' ? '<span class="text-success">' . e(t('Sent')) . '</span>' : '<span class="text-danger">' . e($n['status'] === 'skipped' ? t('Skipped') : t('Failed')) . '</span>' ?>
              <?php if ($n['error']): ?><div class="text-danger"><?= e(mb_strimwidth($n['error'], 0, 160, '…')) ?></div><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$notifications): ?><tr><td colspan="4" class="text-center text-muted py-3"><?= e(t('Nothing sent yet.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
