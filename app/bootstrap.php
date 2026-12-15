<?php
// Loaded by every PHP page. Config lives OUTSIDE the repository and outside public_html.
declare(strict_types=1);

$cfgPath = getenv('PS_CONFIG') ?: dirname(__DIR__, 2) . '/pitstop-config.php';
if (!is_file($cfgPath)) {
    http_response_code(500);
    exit('Configuration missing. Create pitstop-config.php next to public_html (see app/config.sample.php).');
}
$CFG = require $cfgPath;

date_default_timezone_set('UTC');
ini_set('display_errors', !empty($CFG['debug']) ? '1' : '0');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

function cfg(string $key, $default = null)
{
    global $CFG;
    $v = $CFG;
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

session_name('ps_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/view.php';
