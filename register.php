<?php
require __DIR__ . '/app/bootstrap.php';
if (current_user()) redirect('/account/');

$err = null;
$name = trim((string)($_POST['name'] ?? ''));
$email = norm_email((string)($_POST['email'] ?? ''));

if (is_post()) {
    csrf_check();
    $pass = (string)($_POST['password'] ?? '');
    if ($name === '' || $email === '' || $pass === '') $err = t('err_fields');
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $err = t('err_email');
    elseif (!password_ok($pass)) $err = t('err_password');
    else {
        $u = find_user('email', $email);
        if ($u && $u['email_verified_at']) {
            // Same answer as a new account, so nobody can test which emails are registered.
            if (!too_many_mails($email)) send_mail($email, $u['name'], t('mail_exists_subject'), t('mail_exists_body'), rtrim(cfg('base_url'), '/') . '/login.php', t('login'));
        } else {
            if ($u) {
                q('UPDATE users SET name = ?, password_hash = ? WHERE id = ?', [mb_substr($name, 0, 120), password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                $u = find_user('id', $u['id']);
            } else {
                $u = create_user($email, mb_substr($name, 0, 120), password_hash($pass, PASSWORD_DEFAULT));
            }
            send_verify_email($u);
        }
        page(t('check_inbox_title'), '<h1>' . h(t('check_inbox_title')) . '</h1><p>' . h(t('check_inbox', ['email' => $email])) . '</p>');
        exit;
    }
}

page(t('register'), '<h1>' . h(t('register')) . '</h1>' . alert($err) . google_button()
    . '<form method="post" novalidate>' . csrf_field()
    . '<label for="name">' . h(t('name')) . '<input id="name" name="name" autocomplete="name" required value="' . h($name) . '"></label>'
    . '<label for="email">' . h(t('email')) . '<input id="email" name="email" type="email" autocomplete="email" required value="' . h($email) . '"></label>'
    . '<label for="password">' . h(t('password')) . '<input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required><small>' . h(t('password_hint')) . '</small></label>'
    . '<button class="btn" type="submit">' . h(t('register')) . '</button></form>'
    . '<p class="small">' . h(t('have_account')) . ' <a href="/login.php">' . h(t('login')) . '</a></p>');
