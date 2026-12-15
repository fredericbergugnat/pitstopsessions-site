<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_login();
$avatar = $u['avatar_url'] ? '<img class="avatar" src="' . h($u['avatar_url']) . '" alt="" referrerpolicy="no-referrer">' : '<span class="avatar">' . h(mb_strtoupper(mb_substr($u['name'] ?: $u['email'], 0, 1))) . '</span>';
page(t('account'), '<div class="who">' . $avatar . '<div><h1>' . h(t('welcome', ['name' => $u['name'] ?: $u['email']])) . '</h1><p class="small">' . h($u['email']) . '</p></div></div>'
    . '<p>' . h(t('account_intro')) . '</p>'
    . '<dl><dt>' . h(t('role')) . '</dt><dd>' . h(t($u['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</dd>'
    . '<dt>' . h(t('signin_with')) . '</dt><dd>' . h(implode(' + ', array_filter([$u['password_hash'] ? t('email') : null, $u['google_id'] ? 'Google' : null]))) . '</dd>'
    . '<dt>' . h(t('member_since')) . '</dt><dd>' . h(substr($u['created_at'], 0, 10)) . '</dd></dl>'
    . '<p class="small"><a href="/">' . h(t('back_site')) . '</a></p>');
