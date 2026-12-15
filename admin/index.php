<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$users = q('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$reqs = q('SELECT * FROM requests ORDER BY created_at DESC LIMIT 200')->fetchAll();
$rr = '';
foreach ($reqs as $r) {
    $rr .= '<tr><td>' . h(substr($r['created_at'], 0, 16)) . '</td><td>' . h(t('req_' . $r['type'])) . '</td>'
        . '<td>' . h($r['name']) . '</td><td>' . h($r['contact']) . '</td><td>' . h($r['details']) . '</td>'
        . '<td class="msg">' . nl2br(h($r['message'])) . '</td></tr>';
}
$rows = '';
foreach ($users as $x) {
    $rows .= '<tr><td>' . h($x['name']) . '</td><td>' . h($x['email']) . '</td>'
        . '<td>' . h(implode(' + ', array_filter([$x['password_hash'] ? t('email') : null, $x['google_id'] ? 'Google' : null]))) . '</td>'
        . '<td>' . h($x['email_verified_at'] ? t('yes') : t('no')) . '</td>'
        . '<td>' . h(t($x['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</td>'
        . '<td>' . h(substr($x['created_at'], 0, 10)) . '</td>'
        . '<td>' . h($x['last_login_at'] ? substr($x['last_login_at'], 0, 16) . ' UTC' : t('never')) . '</td></tr>';
}
page(t('admin'), '<h1>' . h(t('admin')) . '</h1><p>' . h(t('admin_intro')) . '</p>'
    . '<h2>' . h(t('requests')) . ' <span class="count">' . h((string)count($reqs)) . '</span></h2>'
    . ($reqs ? '<div class="scroll"><table><thead><tr><th>' . h(t('date')) . ' (UTC)</th><th>' . h(t('type')) . '</th><th>' . h(t('name')) . '</th><th>' . h(t('contact')) . '</th><th>' . h(t('details')) . '</th><th>' . h(t('message')) . '</th></tr></thead><tbody>' . $rr . '</tbody></table></div>' : '<p class="small">' . h(t('no_requests')) . '</p>')
    . '<h2>' . h(t('users')) . ' <span class="count">' . h(t('users_count', ['n' => count($users)])) . '</span></h2>'
    . '<div class="scroll"><table ><thead><tr><th>' . h(t('name')) . '</th><th>' . h(t('email')) . '</th><th>' . h(t('signin_with')) . '</th><th>' . h(t('verified')) . '</th><th>' . h(t('role')) . '</th><th>' . h(t('member_since')) . '</th><th>' . h(t('last_login')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>', true);
