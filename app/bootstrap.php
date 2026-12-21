<?php
// Loaded by every PHP page. Config lives OUTSIDE the repository and outside public_html.
declare(strict_types=1);

$cfgPath = getenv('PS_CONFIG') ?: dirname(__DIR__, 2) . '/pitstop-config.php';
if (!is_file($cfgPath)) {
    http_response_code(500);
    exit('Configuration missing. Create pitstop-config.php next to public_html (see app/config.sample.php).');
}
$CFG = require $cfgPath;

function cfg_dir(): string
{
    global $cfgPath;
    return dirname($cfgPath);
}

date_default_timezone_set('UTC');
ini_set('display_errors', !empty($CFG['debug']) ? '1' : '0');

// Errors go to pitstop-errors.log next to the config file (outside public_html), never to the visitor.
ini_set('log_errors', '1');
ini_set('error_log', cfg_dir() . '/pitstop-errors.log');
set_exception_handler(function (Throwable $e) {
    error_log('[pitstop] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pit Stop Sessions</title>'
        . '<div style="font:17px/1.5 system-ui,sans-serif;max-width:460px;margin:60px auto;padding:0 16px">'
        . '<h1 style="font-size:26px">Something went wrong / Un souci technique</h1>'
        . '<p>The error has been logged. Try again in a minute, or go back to <a href="/">the home page</a>.</p>'
        . '<p>L\'erreur est enregistrée. Réessaie dans une minute, ou retourne à <a href="/">l\'accueil</a>.</p>'
        . '<p style="color:#667">' . gmdate('Y-m-d H:i:s') . ' UTC</p></div>';
});

header('X-Frame-Options: DENY');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; form-action 'self' https://accounts.google.com; object-src 'none'");
if (is_https()) header('Strict-Transport-Security: max-age=15552000');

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
require __DIR__ . '/waiver.php';
require __DIR__ . '/blog.php';
