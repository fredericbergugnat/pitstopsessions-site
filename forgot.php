<?php
require __DIR__ . '/app/bootstrap.php';
$done = false;
if (is_post()) {
    csrf_check();
    $email = norm_email((string)($_POST['email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && !too_many_attempts($email)) {
        record_failure($email); // also limits how many reset emails one address can trigger
        if ($u = find_user('email', $email)) {
            $link = rtrim(cfg('base_url'), '/') . '/reset.php?t=' . make_token((int)$u['id'], 'reset', 3600);
            send_mail($u['email'], $u['name'], t('mail_reset_subject'), t('mail_reset_body'), $link, t('mail_reset_button'));
        }
    }
    $done = true;
}
page(t('forgot_title'), '<h1>' . h(t('forgot_title')) . '</h1>'
    . ($done ? alert(t('forgot_sent'), 'ok')
        : '<p>' . h(t('forgot_intro')) . '</p><form method="post" novalidate>' . csrf_field()
        . '<label for="email">' . h(t('email')) . '<input id="email" name="email" type="email" autocomplete="email" required></label>'
        . '<button class="btn" type="submit">' . h(t('send_link')) . '</button></form>')
    . '<p class="small"><a href="/login.php">' . h(t('login')) . '</a></p>');
