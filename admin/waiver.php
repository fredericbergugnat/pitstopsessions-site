<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$user = find_user('id', (int)($_GET['user'] ?? 0));
$w = $user ? latest_waiver((int)$user['id']) : null;
if (!$w) {
    http_response_code(404);
    page(t('waiver'), '<h1>' . h(t('waiver')) . '</h1><p>' . h(t('w_none_yet')) . '</p><p><a href="/admin/">' . h(t('admin')) . '</a></p>');
    exit;
}
$li = lang() === 'fr' ? 1 : 0;
$conds = waiver_conditions();
$c = array_map(fn($k) => $conds[$k][$li] ?? $k, array_filter(explode(',', $w['conditions'])));
$n = (int)q('SELECT COUNT(*) FROM waivers WHERE user_id = ?', [$user['id']])->fetchColumn();
$row = fn($k, $v) => '<dt>' . h($k) . '</dt><dd>' . nl2br(h((string)$v)) . '</dd>';
page(t('waiver'), '<h1>' . h($w['full_name']) . '</h1><p class="small">' . h($user['email']) . '</p>'
    . '<dl>'
    . $row(t('w_signed_at'), substr($w['signed_at'], 0, 16) . ' UTC' . ($n > 1 ? " ($n)" : ''))
    . $row(t('w_version'), $w['version'] . ($w['version'] !== WAIVER_VERSION ? ' (!)' : ''))
    . $row(t('w_dob'), $w['dob'] . ' (' . age_on($w['dob']) . ')')
    . $row(t('w_phone'), $w['phone'])
    . $row(t('w_emergency'), $w['emergency_name'] . ', ' . $w['emergency_phone'])
    . $row(t('w_conditions'), $c ? implode("\n", $c) : t('w_none'))
    . ($w['health_notes'] ? $row(t('w_health_notes'), $w['health_notes']) : '')
    . ($w['guardian_name'] ? $row(t('w_guardian'), $w['guardian_name']) : '')
    . $row(t('w_photo_short'), $w['photo_consent'] ? t('yes') : t('no'))
    . $row(t('w_signature'), $w['signature'] . ' (IP ' . $w['ip'] . ')')
    . '</dl><p class="small"><a href="/admin/">' . h(t('admin')) . '</a></p>');
