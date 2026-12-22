<?php
/** The signed-in user's own profile: phone, language, password. */
declare(strict_types=1);

$me = user();

if (is_post()) {
    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $pw = (string)($_POST['password'] ?? '');
        $hash = (string)val('SELECT password_hash FROM users WHERE id = ?', [uid()]);
        if (!password_verify($current, $hash)) {
            flash('danger', t('Your current password is not correct.'));
        } elseif ($err = validate_password($pw, (string)($_POST['password_confirm'] ?? ''))) {
            flash('danger', $err);
        } else {
            update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'updated_at' => now()], ['id' => uid()]);
            audit('user', uid(), $me['name'], 'password_reset', 'Changed by the user');
            session_regenerate_id(true);
            flash('success', t('Your password has been changed.'));
        }
        redirect(url('profile'));
    }
    if (in_array($action, ['ask_key', 'ask_key_remove', 'ask_key_test'], true)) {
        // The person's own AI key for Ask Seyal: only they can save, test or remove it, and it is never shown back.
        if (!ai_enabled() || !ai_personal_allowed() || !can('ask.use') || $me['role'] === ROLE_CLIENT) {
            abort(403);
        }
        $back = url('profile') . '#ask-key';
        $saved = ai_user_key(uid());
        if ($action === 'ask_key_remove') {
            q('DELETE FROM ask_user_keys WHERE user_id = ?', [uid()]);
            audit('ask', uid(), $me['name'], 'remove_key');
            flash('success', t('Your AI key has been removed.'));
            redirect($back);
        }
        if ($action === 'ask_key_test') {
            if (!$saved) {
                flash('danger', t('Save your AI key first.'));
                redirect($back);
            }
            session_write_close();
            @set_time_limit(AI_TIMEOUT + 30);
            $res = ai_answer('Connection test: reply with the single word OK.', [],
                ['source' => 'personal', 'provider' => $saved['provider'], 'model' => $saved['model'], 'key' => $saved['key'], 'base_url' => '', 'limit' => 0], 'text');
            session_start();
            $res['ok'] ? flash('success', t('Connection works. The AI replied: :reply', ['reply' => mb_strimwidth($res['answer'], 0, 80, '…')]))
                       : flash('danger', t('Connection failed: :error', ['error' => (string)$res['error']]));
            redirect($back);
        }
        $provider = (string)input('ask_provider');
        if (!isset(ai_personal_providers()[$provider])) {
            flash('danger', t('Choose an AI provider.'));
            redirect($back);
        }
        $model = mb_substr(preg_replace('/[^A-Za-z0-9._:\/-]/', '', (string)input('ask_model', '')), 0, 80) ?: ai_providers()[$provider]['model'];
        $key = trim((string)($_POST['ask_api_key'] ?? ''));
        // A saved key is kept when the field is left blank, but only for the same provider.
        if ($key === '' && $saved && $saved['provider'] === $provider) {
            $key = $saved['key'];
        }
        if ($model === '' || $key === '' || mb_strlen($key) > 500) {
            flash('danger', t('Enter the API key and the model name.'));
            redirect($back);
        }
        q('INSERT INTO ask_user_keys (user_id, provider, model, api_key, is_active, updated_at) VALUES (?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE provider = VALUES(provider), model = VALUES(model), api_key = VALUES(api_key), is_active = VALUES(is_active), updated_at = VALUES(updated_at)',
          [uid(), $provider, $model, encrypt_secret($key), input('ask_active') ? 1 : 0, now()]);
        audit('ask', uid(), $me['name'], 'save_key', ai_providers()[$provider]['label']);
        flash('success', t('Your AI key has been saved. Use Test to check it.'));
        redirect($back);
    }
    $lang = isset(SUPPORTED_LANGS[input('lang')]) ? input('lang') : 'en';
    $phone = mb_substr((string)input('phone', ''), 0, 40) ?: null;
    audit_diff('user', uid(), $me['name'], ['phone' => $me['phone'], 'lang' => $me['lang']], ['phone' => $phone, 'lang' => $lang]);
    update('users', ['phone' => $phone, 'lang' => $lang, 'updated_at' => now()], ['id' => uid()]);
    set_lang($lang);
    flash('success', t('Profile saved.'));
    redirect(url('profile'));
}

$manager = $me['reports_to'] ? row('SELECT id, name, designation FROM users WHERE id = ?', [$me['reports_to']]) : null;
$askKey = ai_enabled() && ai_personal_allowed() && can('ask.use') && $me['role'] !== ROLE_CLIENT;
render('profile/index', ['pageTitle' => t('My Profile'), 'me' => $me, 'manager' => $manager,
    'askKey' => $askKey, 'mySavedKey' => $askKey ? ai_user_key((int)uid()) : null]);
