<?php
// Sessions, CSRF, users, one-time tokens, login rate limit.

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid form. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function norm_email(string $e): string
{
    return strtolower(trim($e));
}

function is_admin_email(string $email): bool
{
    return in_array(norm_email($email), array_map('norm_email', (array)cfg('admin_emails', [])), true);
}

function find_user(string $field, $value): ?array
{
    if (!in_array($field, ['id', 'email', 'google_id'], true)) return null;
    $u = q("SELECT * FROM users WHERE $field = ?", [$value])->fetch();
    return $u ?: null;
}

function create_user(string $email, string $name, ?string $hash, ?string $googleId = null, ?string $avatar = null, bool $verified = false): array
{
    $email = norm_email($email);
    q('INSERT INTO users (email, name, password_hash, google_id, avatar_url, role, email_verified_at, created_at) VALUES (?,?,?,?,?,?,?,?)', [
        $email, $name, $hash, $googleId, $avatar,
        is_admin_email($email) ? 'admin' : 'member',
        $verified ? now() : null, now(),
    ]);
    return find_user('email', $email);
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    // The admin list in the config decides who is admin.
    $role = is_admin_email($u['email']) ? 'admin' : ($u['role'] === 'admin' ? 'member' : $u['role']);
    $name = clean_name((string)$u['name']);
    q('UPDATE users SET last_login_at = ?, role = ?, name = ? WHERE id = ?', [now(), $role, $name, $u['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
}

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? find_user('id', $_SESSION['uid']) : null;
        if ($u && ($clean = clean_name((string)$u['name'])) !== $u['name']) {
            // Older accounts may still hold a Google nickname in quotes: fix them on sight.
            q('UPDATE users SET name = ? WHERE id = ?', [$clean, $u['id']]);
            $u['name'] = $clean;
        }
    }
    return $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('/login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/account/'));
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        page(t('forbidden_title'), '<p>' . h(t('forbidden')) . '</p>');
        exit;
    }
    return $u;
}

function safe_next(?string $next): string
{
    // Only local paths, never another site.
    return ($next && preg_match('#^/(?!/)[^\s\\\\]*$#', $next)) ? $next : '/account/';
}

// One-time tokens for email verification and password reset. Only the hash is stored.
function make_token(int $userId, string $type, int $ttl): string
{
    $raw = bin2hex(random_bytes(32));
    q('UPDATE user_tokens SET used_at = ? WHERE user_id = ? AND type = ? AND used_at IS NULL', [now(), $userId, $type]);
    q('INSERT INTO user_tokens (user_id, type, token_hash, expires_at) VALUES (?,?,?,?)', [$userId, $type, hash('sha256', $raw), now($ttl)]);
    return $raw;
}

function use_token(string $raw, string $type, bool $consume = true): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $raw)) return null;
    $row = q('SELECT * FROM user_tokens WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $raw), $type, now()])->fetch();
    if (!$row) return null;
    if ($consume) q('UPDATE user_tokens SET used_at = ? WHERE id = ?', [now(), $row['id']]);
    return find_user('id', $row['user_id']);
}

// Rate limit: 5 failed logins per email or 20 per IP in 15 minutes.
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function too_many_attempts(string $email): bool
{
    $since = now(-900);
    $byEmail = (int)q('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > ?', [$email, $since])->fetchColumn();
    $byIp = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [client_ip(), $since])->fetchColumn();
    return $byEmail >= 5 || $byIp >= 20;
}

function record_failure(string $email): void
{
    q('INSERT INTO login_attempts (ip, email, created_at) VALUES (?,?,?)', [client_ip(), $email, now()]);
    if (random_int(1, 50) === 1) q('DELETE FROM login_attempts WHERE created_at < ?', [now(-86400)]);
}

function password_ok(string $p): bool
{
    return mb_strlen($p) >= 10 && mb_strlen($p) <= 200;
}

function send_verify_email(array $u): void
{
    $link = rtrim(cfg('base_url'), '/') . '/verify.php?t=' . make_token((int)$u['id'], 'verify', 86400);
    send_mail($u['email'], $u['name'], t('mail_verify_subject'), t('mail_verify_body'), $link, t('mail_verify_button'));
}
