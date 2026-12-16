<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_login();
$msg = null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$w = latest_waiver((int)$u['id']);
$wOk = $w && $w['version'] === WAIVER_VERSION;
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
$pen = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg>';
page(t('account'), '<div class="who">' . avatar($u) . '<div><h1>' . h(t('welcome', ['name' => $u['name'] ?: $u['email']]))
    . ' <button type="button" class="pen" id="name-edit" aria-label="' . h(t('edit_name')) . '" title="' . h(t('edit_name')) . '">' . $pen . '<span>' . h(t('edit')) . '</span></button></h1><p class="small">' . h($u['email']) . '</p></div></div>'
    . alert($err) . alert($msg, 'ok') . alert($flash, 'ok')
    . '<div class="wbox ' . ($wOk ? 'ok' : 'todo') . '"><h2>' . h(t('waiver')) . '</h2><p>'
    . h($w ? ($wOk ? t('waiver_ok', ['date' => substr($w['signed_at'], 0, 10)]) : t('waiver_old')) : t('waiver_todo'))
    . '</p><a class="btn" href="/account/waiver.php">' . h($wOk ? t('waiver_update') : t('waiver_sign')) . '</a></div>'
    . '<div class="wbox app" id="app-box" hidden><button type="button" class="x" id="app-later" aria-label="' . h(t('app_later')) . '">&times;</button><h2>' . h(t('app_title')) . '</h2><p>' . h(t('app_text')) . '</p>'
    . '<p class="ios" id="app-ios" hidden>' . h(t('app_ios')) . '</p><button type="button" class="btn" id="app-go" hidden>' . h(t('app_install')) . '</button></div>'
    . "<script>(function(){var K='ps-app-hide',b=document.getElementById('app-box');"
    . "var inst=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;"
    . "try{if(inst||localStorage.getItem(K))return}catch(e){}"
    . "var ios=/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);"
    . "if(ios){document.getElementById('app-ios').hidden=false;b.hidden=false}"
    . "var ev;addEventListener('beforeinstallprompt',function(e){e.preventDefault();ev=e;document.getElementById('app-go').hidden=false;b.hidden=false});"
    . "document.getElementById('app-go').onclick=function(){if(!ev)return;ev.prompt();ev.userChoice.then(function(c){if(c.outcome==='accepted')b.hidden=true;ev=null})};"
    . "addEventListener('appinstalled',function(){b.hidden=true;try{localStorage.setItem(K,'1')}catch(e){}});"
    . "document.getElementById('app-later').onclick=function(){b.hidden=true;try{localStorage.setItem(K,'1')}catch(e){}}})();</script>"
    . '<p>' . h(t('account_intro')) . '</p>'
    . '<dl><dt>' . h(t('role')) . '</dt><dd>' . h(t($u['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</dd>'
    . '<dt>' . h(t('signin_with')) . '</dt><dd>' . h(implode(' + ', array_filter([$u['password_hash'] ? t('email') : null, $u['google_id'] ? 'Google' : null]))) . '</dd>'
    . '<dt>' . h(t('member_since')) . '</dt><dd>' . h(substr($u['created_at'], 0, 10)) . '</dd></dl>'
    . '<dialog id="name-dlg" class="dlg"><form method="post" novalidate>' . csrf_field() . '<h2>' . h(t('edit_name')) . '</h2>'
    . '<label for="name">' . h(t('name')) . '<input id="name" name="name" autocomplete="name" maxlength="120" required value="' . h($u['name']) . '"></label>'
    . '<div class="row"><button class="btn" type="submit">' . h(t('save')) . '</button><button class="btn ghost" type="button" id="name-cancel">' . h(t('cancel')) . '</button></div></form></dialog>'
    . "<script>(function(){var d=document.getElementById('name-dlg'),i=document.getElementById('name');"
    . "document.getElementById('name-edit').onclick=function(){d.showModal();i.focus();i.select()};"
    . "document.getElementById('name-cancel').onclick=function(){d.close()};"
    . "d.addEventListener('click',function(e){if(e.target===d)d.close()});" . ($err ? "d.showModal();" : '') . "})();</script>"
    . '<p class="small"><a href="/">' . h(t('back_site')) . '</a></p>');
