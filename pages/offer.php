<?php
/**
 * The offer letter a new joiner opens from their email (no login: the link carries a random token).
 * They can print it and accept or decline it until the reply-by date.
 */
declare(strict_types=1);

$token = (string)input('t', '');
$offer = hr_ready() ? offer_by_token($token) : null;
if (!$offer || $offer['status'] === 'withdrawn') {
    http_response_code(404);
    render('auth/message', [
        'pageTitle' => t('Offer letter'),
        'message' => t('This link does not work any more. The offer may have been replaced by a newer one: please use the link in the latest email, or contact us.'),
    ], 'auth_layout');
    return;
}
$person = row('SELECT lang FROM users WHERE id = ?', [$offer['user_id']]);
if (!isset($_SESSION['lang']) && !empty($person['lang'])) {
    set_lang($person['lang']);
}
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

if (is_post()) {
    $reply = (string)input('reply', '');
    if (offer_state($offer) !== 'sent') {
        flash('warning', t('This offer can no longer be answered.'));
    } elseif ($reply === 'accept' && input('agree')) {
        offer_respond($offer, true, '');
        flash('success', t('Thank you. Your acceptance has been recorded.'));
    } elseif ($reply === 'decline') {
        offer_respond($offer, false, mb_substr(trim((string)input('note', '')), 0, 1000));
        flash('info', t('Your reply has been recorded.'));
    }
    redirect(url('offer', ['t' => $token]));
}

render('offer/letter', ['offer' => $offer, 'token' => $token, 'canReply' => true], false);
