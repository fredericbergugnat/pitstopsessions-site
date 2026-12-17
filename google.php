<?php
// Sign in with Google (OAuth 2.0 / OpenID Connect), without any extra library.
require __DIR__ . '/app/bootstrap.php';

$clientId = cfg('google.client_id');
if (!$clientId) {
    page(t('login'), alert(t('err_google_off')) . '<p><a href="/login.php">' . h(t('login')) . '</a></p>');
    exit;
}
$redirectUri = rtrim(cfg('base_url'), '/') . '/google.php';

function google_post(string $url, array $data): ?array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($data), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $r = curl_exec($ch);
    curl_close($ch);
    return $r ? json_decode($r, true) : null;
}

function google_get(string $url, string $token): ?array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $r = curl_exec($ch);
    curl_close($ch);
    return $r ? json_decode($r, true) : null;
}

// Step 1: send the visitor to Google.
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    $_SESSION['g_state'] = bin2hex(random_bytes(16));
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $_SESSION['g_state'],
        'prompt' => 'select_account',
    ]));
}

// Step 2: Google sends the visitor back here.
$state = $_SESSION['g_state'] ?? '';
unset($_SESSION['g_state']);
if (isset($_GET['error']) || !$state || !hash_equals($state, (string)($_GET['state'] ?? ''))) redirect('/login.php?google_error=1');

$tok = google_post('https://oauth2.googleapis.com/token', [
    'code' => (string)$_GET['code'],
    'client_id' => $clientId,
    'client_secret' => cfg('google.client_secret'),
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code',
]);
$info = !empty($tok['access_token']) ? google_get('https://openidconnect.googleapis.com/v1/userinfo', $tok['access_token']) : null;
if (empty($info['sub']) || empty($info['email']) || empty($info['email_verified'])) redirect('/login.php?google_error=1');

$gid = (string)$info['sub'];
$email = norm_email((string)$info['email']);
$name = mb_substr(trim((string)($info['name'] ?? '')), 0, 120);
$avatar = isset($info['picture']) ? mb_substr((string)$info['picture'], 0, 500) : null;

$u = find_user('google_id', $gid);
if (!$u && ($u = find_user('email', $email))) {
    // Same email as an existing account: Google has verified it, so link the two.
    // If that account was never verified, someone else may have created it with this email and their
    // own password: drop that password, so only the real owner (who just proved it with Google) gets in.
    q('UPDATE users SET google_id = ?, password_hash = CASE WHEN email_verified_at IS NULL THEN NULL ELSE password_hash END, email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?', [$gid, now(), $u['id']]);
}
if ($u) {
    // The name is the one Google sends, as it is.
    // Google's name, unless the member changed it by hand in My account.
    $keep = $u['name_locked'] || $name === '';
    q('UPDATE users SET avatar_url = ?, name = ? WHERE id = ?', [$avatar, $keep ? $u['name'] : $name, $u['id']]);
    $u = find_user('id', $u['id']);
} else {
    $u = create_user($email, $name, null, $gid, $avatar, true);
}

login_user($u);
$next = safe_next($_SESSION['next'] ?? null);
unset($_SESSION['next']);
redirect($next);
