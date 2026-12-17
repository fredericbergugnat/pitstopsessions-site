<?php
require __DIR__ . '/app/bootstrap.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (current_user()) redirect($next);

$err = isset($_GET['google_error']) ? t('err_google') : null;
$email = norm_email((string)($_POST['email'] ?? ''));

if (is_post()) {
    csrf_check();
    $pass = (string)($_POST['password'] ?? '');
    if ($email === '' || $pass === '') $err = t('err_fields');
    elseif (too_many_attempts($email)) $err = t('err_limit');
    else {
        $u = find_user('email', $email);
        if (!$u || !$u['password_hash'] || !password_verify($pass, $u['password_hash'])) {
            if (!$u || !$u['password_hash']) dummy_verify($pass);
            record_failure($email);
            $err = t('err_login');
        } elseif (!$u['email_verified_at']) {
            send_verify_email($u);
            $err = t('err_unverified');
        } else {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            login_user($u);
            redirect($next);
        }
    }
}

$_SESSION['next'] = $next;
page(t('login'), '<h1>' . h(t('login')) . '</h1>' . alert($err) . google_button()
    . '<form method="post" novalidate>' . csrf_field() . '<input type="hidden" name="next" value="' . h($next) . '">'
    . '<label for="email">' . h(t('email')) . '<input id="email" name="email" type="email" autocomplete="email" required value="' . h($email) . '"></label>'
    . '<label for="password">' . h(t('password')) . '<input id="password" name="password" type="password" autocomplete="current-password" required></label>'
    . '<button class="btn" type="submit">' . h(t('login')) . '</button></form>'
    . '<p class="small"><a href="/forgot.php">' . h(t('forgot')) . '</a></p>'
    . '<p class="small">' . h(t('no_account')) . ' <a href="/register.php">' . h(t('register')) . '</a></p>');
