<?php
require __DIR__ . '/app/bootstrap.php';
$u = use_token((string)($_GET['t'] ?? ''), 'verify');
if (!$u) {
    page(t('check_inbox_title'), '<h1>' . h(t('check_inbox_title')) . '</h1>' . alert(t('bad_link')) . '<p><a href="/login.php">' . h(t('login')) . '</a></p>');
    exit;
}
if (!$u['email_verified_at']) q('UPDATE users SET email_verified_at = ? WHERE id = ?', [now(), $u['id']]);
login_user($u);
redirect('/account/');
