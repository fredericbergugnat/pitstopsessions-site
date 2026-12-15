<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$users = q('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$wv = [];
foreach (q('SELECT user_id, MAX(signed_at) AS at FROM waivers GROUP BY user_id')->fetchAll() as $x) $wv[$x['user_id']] = $x['at'];
$STATUSES = ['new', 'contacted', 'done', 'spam'];

// One click: change a request's status.
if (is_post()) {
    csrf_check();
    $st = (string)($_POST['status'] ?? '');
    if (in_array($st, $STATUSES, true)) q('UPDATE requests SET status = ? WHERE id = ?', [$st, (int)($_POST['id'] ?? 0)]);
    redirect('/admin/?f=' . rawurlencode((string)($_POST['f'] ?? 'new')) . '#requests');
}

$f = in_array($_GET['f'] ?? '', array_merge($STATUSES, ['all']), true) ? $_GET['f'] : 'new';
$counts = array_fill_keys($STATUSES, 0);
foreach (q('SELECT status, COUNT(*) AS n FROM requests GROUP BY status')->fetchAll() as $c) $counts[$c['status']] = (int)$c['n'];
$reqs = $f === 'all'
    ? q('SELECT * FROM requests ORDER BY created_at DESC LIMIT 300')->fetchAll()
    : q('SELECT * FROM requests WHERE status = ? ORDER BY created_at DESC LIMIT 300', [$f])->fetchAll();

$tabs = '';
foreach (array_merge($STATUSES, ['all']) as $k) {
    $n = $k === 'all' ? array_sum($counts) : $counts[$k];
    $tabs .= '<a href="/admin/?f=' . $k . '#requests"' . ($f === $k ? ' aria-current="true"' : '') . '>' . h(t('st_' . $k)) . ' <b>' . $n . '</b></a>';
}

$rr = '';
foreach ($reqs as $r) {
    $btns = '';
    foreach (['new', 'contacted', 'done'] as $k) {
        $btns .= '<button name="status" value="' . $k . '" class="st st-' . $k . '"' . ($r['status'] === $k ? ' aria-pressed="true" disabled' : '') . '>' . h(t('st_' . $k)) . '</button>';
    }
    $rr .= '<tr class="r-' . h($r['status']) . '"><td><form method="post" class="sts">' . csrf_field()
        . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="f" value="' . h($f) . '">' . $btns . '</form></td>'
        . '<td>' . h(substr($r['created_at'], 0, 16)) . '</td><td>' . h(t('req_' . $r['type'])) . '</td>'
        . '<td>' . h($r['name']) . '</td><td>' . h($r['contact']) . '</td><td>' . h($r['details']) . ($r['status'] === 'spam' ? ' (spam?)' : '') . '</td>'
        . '<td class="msg">' . nl2br(h($r['message'])) . '</td></tr>';
}
$rows = '';
foreach ($users as $x) {
    $rows .= '<tr><td>' . h($x['name']) . '</td><td>' . h($x['email']) . '</td>'
        . '<td>' . h(implode(' + ', array_filter([$x['password_hash'] ? t('email') : null, $x['google_id'] ? 'Google' : null]))) . '</td>'
        . '<td>' . h($x['email_verified_at'] ? t('yes') : t('no')) . '</td>'
        . '<td>' . (isset($wv[$x['id']]) ? '<a href="/admin/waiver.php?user=' . (int)$x['id'] . '">' . h(substr($wv[$x['id']], 0, 10)) . '</a>' : h(t('w_none_yet'))) . '</td>'
        . '<td>' . h(t($x['role'] === 'admin' ? 'role_admin' : 'role_member')) . '</td>'
        . '<td>' . h(substr($x['created_at'], 0, 10)) . '</td>'
        . '<td>' . h($x['last_login_at'] ? substr($x['last_login_at'], 0, 16) . ' UTC' : t('never')) . '</td></tr>';
}
page(t('admin'), '<h1>' . h(t('admin')) . '</h1><p>' . h(t('admin_intro')) . '</p>'
    . '<h2 id="requests">' . h(t('requests')) . '</h2><div class="tabs">' . $tabs . '</div>'
    . ($reqs ? '<div class="scroll"><table><thead><tr><th>' . h(t('status')) . '</th><th>' . h(t('date')) . ' (UTC)</th><th>' . h(t('type')) . '</th><th>' . h(t('name')) . '</th><th>' . h(t('contact')) . '</th><th>' . h(t('details')) . '</th><th>' . h(t('message')) . '</th></tr></thead><tbody>' . $rr . '</tbody></table></div>' : '<p class="small">' . h(t('no_requests')) . '</p>')
    . '<h2>' . h(t('users')) . ' <span class="count">' . h(t('users_count', ['n' => count($users)])) . '</span></h2>'
    . '<div class="scroll"><table ><thead><tr><th>' . h(t('name')) . '</th><th>' . h(t('email')) . '</th><th>' . h(t('signin_with')) . '</th><th>' . h(t('verified')) . '</th><th>' . h(t('waiver')) . '</th><th>' . h(t('role')) . '</th><th>' . h(t('member_since')) . '</th><th>' . h(t('last_login')) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>', true);
