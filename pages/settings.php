<?php
/** System settings: general, email, files, demo data, system/updates. */
declare(strict_types=1);

// HR with payroll access (no settings.manage) may open the HR & Payroll tab only.
$payrollOnly = !can('settings.manage');
if ($payrollOnly && !payroll_can_manage()) {
    require_perm('settings.manage');
}
require_once APP_ROOT . '/app/demo.php';

$tab = (string)input('tab', $payrollOnly ? 'payroll' : 'general');
$tabs = $payrollOnly ? ['payroll'] : ['general', 'email', 'daily', 'teams', 'ai', 'performance', 'payroll', 'files', 'backup', 'demo', 'system'];
if ($payrollOnly && is_post() && !in_array($action, ['payroll', 'payroll_logo_delete'], true)) {
    abort(403);
}
if (setting('cron_key', '') === '' && empty($GLOBALS['APP_UPDATE_PENDING'])) {
    set_setting('cron_key', bin2hex(random_bytes(16)));
}
if (!in_array($tab, $tabs, true)) {
    $tab = $tabs[0];
}


if (is_post()) {
    switch ($action) {
        case 'general':
            $tz = (string)input('timezone', 'Asia/Kolkata');
            if (!in_array($tz, timezone_identifiers_list(), true)) {
                $tz = 'Asia/Kolkata';
            }
            $fmt = in_array(input('date_format'), ['d-m-Y', 'd/m/Y', 'Y-m-d', 'm/d/Y', 'd M Y'], true) ? input('date_format') : 'd-m-Y';
            $name = mb_substr((string)input('company_name', ''), 0, 120);
            save_settings([
                'company_name' => $name !== '' ? $name : APP_NAME,
                'timezone'     => $tz,
                'date_format'  => $fmt,
                'default_lang' => isset(SUPPORTED_LANGS[input('default_lang')]) ? input('default_lang') : 'en',
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('settings', ['tab' => 'general']));

        case 'email':
            $vals = [
                'smtp_host'       => mb_substr((string)input('smtp_host', ''), 0, 190),
                'smtp_port'       => (string)max(1, min(65535, (int)input('smtp_port', 587))),
                'smtp_encryption' => in_array(input('smtp_encryption'), ['tls', 'ssl', 'none'], true) ? input('smtp_encryption') : 'tls',
                'smtp_user'       => mb_substr((string)input('smtp_user', ''), 0, 190),
                'mail_from'       => mb_substr((string)input('mail_from', ''), 0, 190),
                'mail_from_name'  => mb_substr((string)input('mail_from_name', ''), 0, 120),
            ];
            if ($vals['mail_from'] !== '' && !filter_var($vals['mail_from'], FILTER_VALIDATE_EMAIL)) {
                flash('danger', t('"From" email address is not valid.'));
                redirect(url('settings', ['tab' => 'email']));
            }
            $pass = (string)($_POST['smtp_pass'] ?? '');
            if ($pass !== '') {
                $vals['smtp_pass'] = encrypt_secret($pass);
            } elseif (input('clear_pass')) {
                $vals['smtp_pass'] = '';
            }
            save_settings($vals, ['smtp_pass']);
            flash('success', t('Email settings saved. Send a test email to check them.'));
            redirect(url('settings', ['tab' => 'email']));

        case 'test_email':
            $to = (string)input('to', user()['email']);
            $err = filter_var($to, FILTER_VALIDATE_EMAIL)
                ? send_mail($to, t('Test email'), '<p>' . e(t('Your email settings work. You can now receive notifications from the app.')) . '</p>')
                : t('Please enter a valid email address.');
            $err ? flash('danger', $err) : flash('success', t('Test email sent to :to.', ['to' => $to]));
            redirect(url('settings', ['tab' => 'email']));

        case 'daily':
            $roles = array_values(array_intersect((array)($_POST['daylog_roles'] ?? []), [ROLE_SENIOR, ROLE_DEPT_HEAD, ROLE_MANAGER, ROLE_MEMBER]));
            $time = fn($k, $d) => preg_match('/^\d{2}:\d{2}$/', (string)input($k)) ? (string)input($k) : $d;
            // Working days and holidays are saved on the Attendance settings and holidays pages.
            save_settings([
                'daylog_roles'        => implode(',', $roles),
                'remind_start_time'   => $time('remind_start_time', '11:00'),
                'remind_close_time'   => $time('remind_close_time', '19:00'),
                'digest_time'         => $time('digest_time', '19:30'),
                'auto_close_time'     => $time('auto_close_time', '23:30'),
                'reminders_enabled'   => input('reminders_enabled') ? '1' : '0',
                'digest_enabled'      => input('digest_enabled') ? '1' : '0',
                'email_close_summary' => input('email_close_summary') ? '1' : '0',
                'email_close_copy'    => input('email_close_copy') ? '1' : '0',
                'builtin_scheduler'   => input('builtin_scheduler') ? '1' : '0',
                'location_mode'       => in_array(input('location_mode'), ['off', 'ask', 'required'], true) ? (string)input('location_mode') : 'off',
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('settings', ['tab' => 'daily']));

        case 'cron_key':
            save_settings(['cron_key' => bin2hex(random_bytes(16))], ['cron_key']);
            flash('success', t('A new key was created. Update your cron job URL if you use one.'));
            redirect(url('settings', ['tab' => 'daily']));

        case 'teams':
            $hook = trim((string)($_POST['teams_webhook_url'] ?? ''));
            $vals = [
                'teams_post_close'  => input('teams_post_close') ? '1' : '0',
                'teams_post_digest' => input('teams_post_digest') ? '1' : '0',
            ];
            if ($hook !== '') {
                if (!preg_match('#^https://\S+$#', $hook)) {
                    flash('danger', t('The webhook URL must start with https://'));
                    redirect(url('settings', ['tab' => 'teams']));
                }
                $vals['teams_webhook_url'] = encrypt_secret($hook);
            } elseif (input('clear_hook')) {
                $vals['teams_webhook_url'] = '';
            }
            save_settings($vals, ['teams_webhook_url']);
            flash('success', t('Teams settings saved. Send a test message to check them.'));
            redirect(url('settings', ['tab' => 'teams']));

        case 'teams_test':
            $err = teams_post([
                card_text('✅ ' . t('Test message from :app', ['app' => setting('company_name', APP_NAME)]), ['weight' => 'Bolder', 'size' => 'Medium']),
                card_text(t('Daily reports will appear in this channel.')),
                card_facts([t('Sent by') => user()['name'], t('Time') => fmt_datetime(now())]),
            ]);
            log_notification('teams_test', 'teams', uid(), today(), null, 'Teams', $err);
            $err ? flash('danger', $err) : flash('success', t('Test message posted. Check your Teams channel.'));
            redirect(url('settings', ['tab' => 'teams']));

        case 'ai':
            $provider = isset(ai_providers()[input('ai_provider')]) ? (string)input('ai_provider') : 'claude';
            $vals = [
                'ai_enabled'        => input('ai_enabled') ? '1' : '0',
                'ai_personal_keys'  => input('ai_personal_keys') ? '1' : '0',
                'ai_provider'       => $provider,
                'ai_model'          => mb_substr(preg_replace('/[^A-Za-z0-9._:\/-]/', '', (string)input('ai_model', '')), 0, 80),
                'ai_daily_limit'    => (string)max(0, min(1000, (int)input('ai_daily_limit', 50))),
                'ai_base_url'       => '',
            ];
            $baseUrl = trim((string)input('ai_base_url', ''));
            if ($provider === 'local') {
                if ($baseUrl !== '' && !preg_match('#^https?://\S+$#', $baseUrl)) {
                    flash('danger', t('The server address must start with https:// or http://'));
                    redirect(url('settings', ['tab' => 'ai']));
                }
                $vals['ai_base_url'] = $baseUrl !== '' ? rtrim($baseUrl, '/') : AI_LOCAL_URL;
            }
            if ($vals['ai_model'] === '') {
                $vals['ai_model'] = ai_providers()[$provider]['model'];
            }
            $key = trim((string)($_POST['ai_api_key'] ?? ''));
            if ($key !== '') {
                $vals['ai_api_key'] = encrypt_secret($key);
            } elseif (input('clear_key') || $provider !== ai_config()['provider']) {
                $vals['ai_api_key'] = ''; // a key belongs to one provider
            }
            save_settings($vals, ['ai_api_key']);
            if ($vals['ai_enabled'] === '1' && !ai_configured() && $vals['ai_personal_keys'] !== '1') {
                flash('warning', t('Saved, but Ask Seyal stays off until a company AI key and model are set, or people may use their own key.'));
            } else {
                flash('success', t('Ask Seyal settings saved.') . (ai_configured() ? ' ' . t('Use Test connection to check the company AI.') : ''));
            }
            redirect(url('settings', ['tab' => 'ai']));

        case 'ai_test':
            if (!ai_configured()) {
                flash('danger', t('Enter an API key and a model first.'));
                redirect(url('settings', ['tab' => 'ai']));
            }
            session_write_close();
            @set_time_limit(AI_TIMEOUT * AI_MAX_ROUNDS + 30);
            $res = ai_answer('Connection test: reply with the single word OK.', [], ai_config(), 'text');
            session_start();
            $res['ok'] ? flash('success', t('Connection works. The AI replied: :reply', ['reply' => mb_strimwidth($res['answer'], 0, 80, '…')]))
                       : flash('danger', t('Connection failed: :error', ['error' => (string)$res['error']]));
            redirect(url('settings', ['tab' => 'ai']));

        case 'performance':
            save_settings([
                'late_factor'    => (string)max(0, min(1, round((float)input('late_factor', 0.7), 2))),
                'rag_amber_days' => (string)max(0, min(90, (int)input('rag_amber_days', 7))),
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('settings', ['tab' => 'performance']));

        case 'payroll':
            $back = url('settings', ['tab' => 'payroll']);
            $up = fn(string $k, int $max) => mb_substr(strtoupper(preg_replace('/\s+/', '', (string)input($k, ''))), 0, $max);
            // Country and currency are fixed once a payroll exists: amounts are never converted.
            $oldCountry = company_country();
            $country = strtoupper((string)input('company_country', $oldCountry));
            $country = !payroll_started() && isset(countries()[$country]) ? $country : $oldCountry;
            $currency = strtoupper((string)input('currency', ''));
            $currency = !payroll_started() && isset(currencies()[$currency]) ? $currency : currency_code();
            $fy = (string)max(1, min(12, (int)input('fy_start_month', 4)));
            $india = $country === 'IN';
            if ($country !== $oldCountry && (int)$fy === (int)pack_call('fy_start')) {
                $fy = $india ? '4' : '1';   // still the old country's usual start: move to the new one's
            }
            $vals = [
                'company_country'   => $country,
                'currency'          => $currency,
                'org_legal_name'    => mb_substr(trim((string)input('org_legal_name', '')), 0, 150),
                'org_address'       => mb_substr(trim(str_replace("\r\n", "\n", (string)input('org_address', ''))), 0, 500),
                'fy_start_month'    => $fy,
                'pay_day'           => (string)max(0, min(28, (int)input('pay_day', 0))),
                'payroll_two_person' => input('payroll_two_person') ? '1' : '0',
                'payslip_show_employer' => input('payslip_show_employer') ? '1' : '0',
                'offer_signatory_name'  => mb_substr(trim((string)input('offer_signatory_name', '')), 0, 120),
                'offer_signatory_title' => mb_substr(trim((string)input('offer_signatory_title', '')), 0, 120),
                'offer_valid_days'      => (string)max(1, min(90, (int)input('offer_valid_days', 7))),
            ];
            $tpl = trim(str_replace("\r\n", "\n", mb_substr((string)input('offer_letter_template', ''), 0, 8000)));
            // The standard text is kept as "not set", so later improvements to it reach everyone who did not change it.
            $vals['offer_letter_template'] = $tpl === trim(offer_template_default()) ? '' : $tpl;
            // Each country's registration fields are saved only while they are shown, so a switch does not wipe the others.
            if ($india && $oldCountry === 'IN') {
                $vals += [
                    'org_pan'          => $up('org_pan', 10),
                    'org_tan'          => $up('org_tan', 10),
                    'org_pf_code'      => $up('org_pf_code', 22),
                    'org_esi_code'     => $up('org_esi_code', 17),
                    'default_pt_state' => isset(pt_states()[input('default_pt_state')]) ? (string)input('default_pt_state') : 'NONE',
                ];
            } elseif (!$india && $oldCountry !== 'IN') {
                $vals['org_tax_id'] = $up('org_tax_id', 40);
                $vals['payroll_provider'] = input('payroll_provider') === '1' ? '1' : '0';
                if ($oldCountry === 'AE' && $country === 'AE') {
                    $vals['wps_employer_id'] = $up('wps_employer_id', 13);
                    $vals['wps_bank_routing'] = $up('wps_bank_routing', 9);
                }
                if (gratuity_on() && $country === $oldCountry) {
                    $earn = array_column(array_filter(salary_components(), fn($x) => $x['kind'] === 'earning'), 'code');
                    $vals['gratuity_components'] = implode(',', array_values(array_intersect(array_map('strval', (array)($_POST['gratuity_components'] ?? [])), $earn)));
                }
            }
            $errors = [];
            if (($vals['org_pan'] ?? '') !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $vals['org_pan'])) {
                $errors[] = t('PAN must look like ABCDE1234F.');
            }
            if (($vals['org_tan'] ?? '') !== '' && !preg_match('/^[A-Z]{4}[0-9]{5}[A-Z]$/', $vals['org_tan'])) {
                $errors[] = t('TAN must look like ABCD12345E.');
            }
            if (($vals['org_pf_code'] ?? '') !== '' && !preg_match('/^[A-Z0-9\/]{5,22}$/', $vals['org_pf_code'])) {
                $errors[] = t('PF establishment code: please enter a valid value.');
            }
            if (($vals['org_esi_code'] ?? '') !== '' && !preg_match('/^[0-9]{17}$/', $vals['org_esi_code'])) {
                $errors[] = t('ESI employer code must be 17 digits.');
            }
            if (($vals['wps_employer_id'] ?? '') !== '' && !preg_match('/^[0-9]{13}$/', $vals['wps_employer_id'])) {
                $errors[] = t('MOHRE employer ID must be 13 digits.');
            }
            if (($vals['wps_bank_routing'] ?? '') !== '' && !preg_match('/^[0-9]{9}$/', $vals['wps_bank_routing'])) {
                $errors[] = t('Bank routing code must be 9 digits.');
            }
            if (!$errors && !empty($_FILES['org_logo']['name'])) {
                [$logo, $err] = save_org_logo($_FILES['org_logo']);
                if ($err) {
                    $errors[] = $err;
                } else {
                    $vals['org_logo'] = $logo;
                }
            }
            if ($errors) {
                foreach ($errors as $err) {
                    flash('danger', $err);
                }
                redirect($back);
            }
            save_settings($vals);
            flash('success', t('Settings saved.'));
            redirect($back);

        case 'payroll_logo_delete':
            delete_org_logo();
            save_settings(['org_logo' => '']);
            flash('success', t('Logo removed.'));
            redirect(url('settings', ['tab' => 'payroll']));

        case 'backup_settings':
            save_settings([
                'auto_backup' => input('auto_backup') ? '1' : '0',
                'backup_keep' => (string)max(1, min(90, (int)input('backup_keep', 14))),
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('settings', ['tab' => 'backup']));

        case 'backup_now':
            try {
                $name = create_backup('manual');
                audit('system', null, $name, 'backup');
                flash('success', t('Backup created: :name', ['name' => $name]));
            } catch (Throwable $e) {
                flash('danger', $e->getMessage());
            }
            redirect(url('settings', ['tab' => 'backup']));

        case 'backup_download':
            $path = backup_path((string)input('file')) ?? abort(404);
            audit('system', null, basename($path), 'backup', 'Downloaded');
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;

        case 'backup_delete':
            $path = backup_path((string)input('file')) ?? abort(404);
            @unlink($path);
            audit('system', null, basename($path), 'delete', 'Backup file deleted');
            flash('success', t('Backup deleted.'));
            redirect(url('settings', ['tab' => 'backup']));

        case 'uploads_zip':
            $tmp = zip_uploads();
            if (!$tmp) {
                flash('danger', t('The ZIP extension is not available on this server.'));
                redirect(url('settings', ['tab' => 'backup']));
            }
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="uploads-' . date('Y-m-d') . '.zip"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
            @unlink($tmp);
            exit;

        case 'run_scheduler':
            $lines = run_scheduled_tasks();
            flash('info', implode(' | ', $lines));
            redirect(url('settings', ['tab' => 'system']));

        case 'files':
            $exts = preg_replace('/[^a-z0-9,]/', '', strtolower(str_replace([' ', '.'], '', (string)input('upload_extensions', ''))));
            $exts = implode(',', array_diff(array_filter(explode(',', $exts)), ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'pht', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg', 'htaccess']));
            save_settings([
                'upload_max_mb'     => (string)max(1, min(200, (int)input('upload_max_mb', 10))),
                'upload_extensions' => $exts,
            ]);
            flash('success', t('Settings saved.'));
            redirect(url('settings', ['tab' => 'files']));

        case 'demo_load':
            try {
                demo_load();
                audit('system', null, 'Demo data', 'demo_load');
                flash('success', t('Demo data loaded. Demo users can log in with password :pw', ['pw' => DEMO_PASSWORD]));
            } catch (Throwable $e) {
                flash('danger', $e->getMessage());
            }
            redirect(url('settings', ['tab' => 'demo']));

        case 'demo_wipe':
            demo_wipe();
            audit('system', null, 'Demo data', 'demo_wipe');
            flash('success', t('Demo data removed. Your own data was not touched.'));
            redirect(url('settings', ['tab' => 'demo']));

        case 'migrate':
            $applied = run_migrations(db());
            hr_employment_backfill();
            flash('success', $applied ? t('Database updated: :list', ['list' => implode(', ', $applied)]) : t('Database is already up to date.'));
            redirect(url('settings', ['tab' => 'system']));
    }
    abort(404);
}

$data = ['pageTitle' => t('Settings'), 'tab' => $tab, 'tabs' => $tabs];
if ($tab === 'ai') {
    // Counts only: what people asked stays private to them.
    $since = date('Y-m-d', strtotime('-30 days'));
    $data['aiUsage'] = row("SELECT COUNT(*) AS n, COUNT(DISTINCT user_id) AS people, SUM(error IS NOT NULL) AS failed,
                                   COALESCE(SUM(CASE WHEN key_source = 'company' THEN input_tokens END), 0) AS tin,
                                   COALESCE(SUM(CASE WHEN key_source = 'company' THEN output_tokens END), 0) AS tout,
                                   SUM(key_source = 'personal') AS own
                            FROM ask_queries WHERE created_at >= ?", [$since]);
    $data['aiPeople'] = rows("SELECT u.name, COUNT(*) AS n, SUM(q.key_source = 'personal') AS own, SUM(q.error IS NOT NULL) AS failed
                              FROM ask_queries q JOIN users u ON u.id = q.user_id WHERE q.created_at >= ?
                              GROUP BY q.user_id, u.name ORDER BY n DESC LIMIT 15", [$since]);
    $data['aiOwnKeys'] = (int)val('SELECT COUNT(*) FROM ask_user_keys WHERE is_active = 1');
}
if ($tab === 'backup') {
    $data['backups'] = list_backups();
}
if ($tab === 'demo') {
    $data['demoLoaded'] = demo_loaded();
    $data['demoUsers'] = rows('SELECT u.name, u.email, r.slug AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.is_demo = 1 ORDER BY r.level, u.name');
}
if ($tab === 'system') {
    $data['pending'] = array_map('basename', pending_migrations(db()));
    $data['applied'] = rows('SELECT * FROM migrations ORDER BY id');
    $data['dbVersion'] = (string)val('SELECT VERSION()');
    $data['uploadsWritable'] = is_writable(APP_ROOT . '/uploads');
    $data['installDirExists'] = is_dir(APP_ROOT . '/install') && is_file(APP_ROOT . '/install/index.php');
    $data['notifications'] = $data['pending'] ? [] : rows(
        'SELECT n.*, u.name AS user_name FROM notification_log n LEFT JOIN users u ON u.id = n.user_id ORDER BY n.id DESC LIMIT 40'
    );
}
render('settings/index', $data);
