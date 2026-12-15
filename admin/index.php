<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$users = q('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$rows = '';
foreach ($users as $x) {
    $rows .= '<tr><td>' . h(clean_name((string)$x['name'])) . '</td><td>' . h($x['email']) . '</td>'
        . '<td>' . h(implode(' + ', array_filter([$x['password_hash'] ? t('email') : null, $x['google_id'] ? 'Google' : null]))) . '</td>'
        . '<td>' . h($x['email_verified_at'] ? t('yes') : t('no')) . '</td>'
        . '<td>' . h(t($x['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</td>'
        . '<td>' . h(substr($x['created_at'], 0, 10)) . '</td>'
        . '<td>' . h($x['last_login_at'] ? substr($x['last_login_at'], 0, 16) . ' UTC' : t('never')) . '</td></tr>';
}
page(t('admin'), '<h1>' . h(t('admin')) . '</h1><p>' . h(t('admin_intro')) . '</p>'
    . '<h2>' . h(t('users')) . ' <span class="count">' . h(t('users_count', ['n' => count($users)])) . '</span></h2>'
    . '<div class="scroll"><table ><thead><tr><th>' . h(t('name')) . '</th><th>' . h(t('email')) . '</th><th>' . h(t('signin_with')) . '</th><th>' . h(t('verified')) . '</th><th>' . h(t('role')) . '</th><th>' . h(t('member_since')) . '</th><th>' . h(t('last_login')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>', true);
