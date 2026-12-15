<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_login();
$msg = null;
$err = null;
if (is_post()) {
    csrf_check();
    $name = trim(preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? '')));
    if ($name === '' || mb_strlen($name) > 120) {
        $err = t('err_fields');
    } else {
        q('UPDATE users SET name = ?, name_locked = 1 WHERE id = ?', [$name, $u['id']]);
        $u = find_user('id', $u['id']);
        $msg = t('name_saved');
    }
}
page(t('account'), '<div class="who">' . avatar($u) . '<div><h1>' . h(t('welcome', ['name' => $u['name'] ?: $u['email']])) . '</h1><p class="small">' . h($u['email']) . '</p></div></div>'
    . alert($err) . alert($msg, 'ok')
    . '<p>' . h(t('account_intro')) . '</p>'
    . '<dl><dt>' . h(t('role')) . '</dt><dd>' . h(t($u['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</dd>'
    . '<dt>' . h(t('signin_with')) . '</dt><dd>' . h(implode(' + ', array_filter([$u['password_hash'] ? t('email') : null, $u['google_id'] ? 'Google' : null]))) . '</dd>'
    . '<dt>' . h(t('member_since')) . '</dt><dd>' . h(substr($u['created_at'], 0, 10)) . '</dd></dl>'
    . '<h2>' . h(t('edit_name')) . '</h2><form method="post" novalidate>' . csrf_field()
    . '<label for="name">' . h(t('name')) . '<input id="name" name="name" autocomplete="name" maxlength="120" required value="' . h($u['name']) . '"></label>'
    . '<button class="btn" type="submit">' . h(t('save')) . '</button></form>'
    . '<p class="small"><a href="/">' . h(t('back_site')) . '</a></p>');
