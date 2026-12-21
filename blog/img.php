<?php
// Serves blog images, stored next to the config file (outside public_html) so a redeploy never deletes them.
declare(strict_types=1);
$f = (string)($_GET['f'] ?? '');
if (!preg_match('~^([0-9]{4}/[0-9]{2}/[a-f0-9]{24})\.(jpg|png|webp|gif)$~', $f, $m)) {
    http_response_code(404);
    exit;
}
$cfgPath = getenv('PS_CONFIG') ?: dirname(__DIR__, 2) . '/pitstop-config.php';
$path = dirname($cfgPath) . '/uploads/blog/' . $f;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
$etag = '"' . md5($f . filemtime($path)) . '"';
header('Content-Type: ' . $types[$m[2]]);
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
header('ETag: ' . $etag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Length: ' . filesize($path));
readfile($path);
