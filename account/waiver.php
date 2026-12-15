<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_login();
$last = latest_waiver((int)$u['id']);
$conds = waiver_conditions();
$li = lang() === 'fr' ? 1 : 0;
$err = null;

// Form values: what was just posted, else the last signed waiver, else the account.
$v = [
    'full_name' => $last['full_name'] ?? $u['name'],
    'dob' => $last['dob'] ?? '',
    'phone' => $last['phone'] ?? '',
    'emergency_name' => $last['emergency_name'] ?? '',
    'emergency_phone' => $last['emergency_phone'] ?? '',
    'conditions' => $last ? array_filter(explode(',', $last['conditions'])) : [],
    'health_notes' => $last['health_notes'] ?? '',
    'guardian_name' => $last['guardian_name'] ?? '',
    'photo_consent' => (int)($last['photo_consent'] ?? 0),
];

if (is_post()) {
    csrf_check();
    $p = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST[$k] ?? ''))), 0, $max);
    $v = [
        'full_name' => $p('full_name', 120),
        'dob' => $p('dob', 10),
        'phone' => $p('phone', 40),
        'emergency_name' => $p('emergency_name', 120),
        'emergency_phone' => $p('emergency_phone', 40),
        'conditions' => array_values(array_intersect(array_keys($conds), (array)($_POST['conditions'] ?? []))),
        'health_notes' => mb_substr(trim((string)($_POST['health_notes'] ?? '')), 0, 2000),
        'guardian_name' => $p('guardian_name', 120),
        'photo_consent' => isset($_POST['photo_consent']) ? 1 : 0,
    ];
    $sig = $p('signature', 120);
    $age = age_on($v['dob']);
    $norm = fn(string $s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)));
    if (in_array('', [$v['full_name'], $v['dob'], $v['phone'], $v['emergency_name'], $v['emergency_phone'], $sig], true) || empty($_POST['agree'])) {
        $err = t('w_err_fields');
    } elseif ($age === null || $age > 110 || $age < 3) {
        $err = t('w_err_dob');
    } elseif ($age < 18 && $v['guardian_name'] === '') {
        $err = t('w_err_guardian');
    } elseif ($norm($sig) !== $norm($age < 18 ? $v['guardian_name'] : $v['full_name'])) {
        $err = t('w_err_sig');
    } else {
        q('INSERT INTO waivers (user_id, version, full_name, dob, phone, emergency_name, emergency_phone, conditions, health_notes, guardian_name, photo_consent, signature, lang, ip, user_agent, signed_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $u['id'], WAIVER_VERSION, $v['full_name'], $v['dob'], $v['phone'], $v['emergency_name'], $v['emergency_phone'],
            implode(',', $v['conditions']), $v['health_notes'] ?: null, $age < 18 ? $v['guardian_name'] : null, $v['photo_consent'],
            $sig, lang(), client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255), now(),
        ]);
        $_SESSION['flash'] = t('waiver_saved');
        redirect('/account/');
    }
}

$in = fn(string $k, string $label, string $type = 'text', string $extra = '') =>
    '<label for="' . $k . '">' . h($label) . '<input id="' . $k . '" name="' . $k . '" type="' . $type . '" value="' . h((string)$v[$k]) . '" ' . $extra . '></label>';

$checks = '';
foreach ($conds as $k => $lbl) {
    $checks .= '<label class="chk"><input type="checkbox" name="conditions[]" value="' . $k . '"' . (in_array($k, $v['conditions'], true) ? ' checked' : '') . '>' . h($lbl[$li]) . '</label>';
}

page(t('waiver'), '<h1>' . h(t('waiver')) . '</h1>' . alert($err)
    . '<div class="waiver">' . implode('', array_map(fn($x) => '<p>' . h($x) . '</p>', waiver_text())) . '<p class="small">' . h(t('w_version')) . ' ' . WAIVER_VERSION . '</p></div>'
    . '<form method="post" novalidate>' . csrf_field()
    . '<h2>' . h(t('w_you')) . '</h2>'
    . $in('full_name', t('w_full_name'), 'text', 'autocomplete="name" required')
    . $in('dob', t('w_dob'), 'date', 'required')
    . $in('phone', t('w_phone'), 'tel', 'autocomplete="tel" required')
    . '<h2>' . h(t('w_emergency')) . '</h2>'
    . $in('emergency_name', t('w_em_name'), 'text', 'required')
    . $in('emergency_phone', t('w_em_phone'), 'tel', 'required')
    . '<h2>' . h(t('w_health')) . '</h2><p class="small">' . h(t('w_health_intro')) . '</p>' . $checks
    . '<label for="health_notes">' . h(t('w_health_notes')) . '<textarea id="health_notes" name="health_notes" maxlength="2000">' . h($v['health_notes']) . '</textarea></label>'
    . $in('guardian_name', t('w_guardian'))
    . '<label class="chk"><input type="checkbox" name="photo_consent"' . ($v['photo_consent'] ? ' checked' : '') . '>' . h(t('w_photo')) . '</label>'
    . '<label class="chk strong"><input type="checkbox" name="agree" required>' . h(t('w_agree')) . '</label>'
    . '<label for="signature">' . h(t('w_signature')) . '<input id="signature" name="signature" required autocomplete="off"></label>'
    . '<button class="btn" type="submit">' . h(t('w_submit')) . '</button></form>'
    . '<p class="small"><a href="/account/">' . h(t('account')) . '</a></p>');
