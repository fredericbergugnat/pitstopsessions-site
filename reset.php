<?php
require __DIR__ . '/app/bootstrap.php';
$raw = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$err = null;
if (!use_token($raw, 'reset', false)) {
    page(t('reset_title'), '<h1>' . h(t('reset_title')) . '</h1>' . alert(t('bad_link')) . '<p><a href="/forgot.php">' . h(t('forgot')) . '</a></p>');
    exit;
}
if (is_post()) {
    csrf_check();
    $pass = (string)($_POST['password'] ?? '');
    if (!password_ok($pass)) $err = t('err_password');
    elseif ($u = use_token($raw, 'reset')) {
        q('UPDATE users SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), now(), $u['id']]);
        login_user($u);
        redirect('/account/');
    }
}
page(t('reset_title'), '<h1>' . h(t('reset_title')) . '</h1>' . alert($err)
    . '<form method="post" novalidate>' . csrf_field() . '<input type="hidden" name="t" value="' . h($raw) . '">'
    . '<label for="password">' . h(t('password_new')) . '<input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required><small>' . h(t('password_hint')) . '</small></label>'
    . '<button class="btn" type="submit">' . h(t('save_password')) . '</button></form>');
