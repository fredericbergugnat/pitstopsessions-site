<?php
// Receives the homepage forms: custom session, coach proposal, "notify me".
require __DIR__ . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function reply(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (!is_post()) reply(405, ['ok' => false]);

// Only accept posts coming from this site.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url(cfg('base_url'), PHP_URL_HOST) && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
    reply(403, ['ok' => false]);
}

// Bots tend to fill the hidden field. Keep the message anyway, marked as spam, so a real person
// whose browser autofilled it is never lost; only skip the email.
$spam = trim((string)($_POST['ps_hpx'] ?? $_POST['website'] ?? '')) !== '';

$type = (string)($_POST['type'] ?? '');
$field = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
$name = $field('name', 120);
$contact = $field('contact', 190);
$message = $field('message', 2000);
$lang = ($_POST['lang'] ?? '') === 'fr' ? 'fr' : 'en';
$sessions = ['any', 'breathe', 'posture', 'kick', 'writing', 'cold', 'reset'];

$details = null;
if ($type === 'custom') {
    $details = ($_POST['who'] ?? '') === 'group' ? 'group' : 'solo';
    if ($message === '' || $contact === '') reply(422, ['ok' => false, 'error' => 'fields']);
} elseif ($type === 'coach') {
    if ($name === '' || $message === '' || $contact === '') reply(422, ['ok' => false, 'error' => 'fields']);
} elseif ($type === 'notify') {
    $details = in_array($_POST['session'] ?? '', $sessions, true) ? $_POST['session'] : 'any';
    if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) reply(422, ['ok' => false, 'error' => 'fields']);
} else {
    reply(400, ['ok' => false]);
}

$recent = (int)q('SELECT COUNT(*) FROM requests WHERE ip = ? AND created_at > ?', [client_ip(), now(-3600)])->fetchColumn();
$isAdmin = ($me = current_user()) && $me['role'] === 'admin'; // admins can test as much as they like
if ($recent >= 8 && !$isAdmin) reply(429, ['ok' => false]);

q('INSERT INTO requests (type, name, contact, message, details, lang, ip, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
    [$type, $name, $contact, $message ?: null, $details, $lang, client_ip(), $spam ? 'spam' : 'new', now()]);
if ($spam) reply(200, ['ok' => true]);

$labels = ['custom' => 'Custom session request', 'coach' => 'Coach proposal', 'notify' => 'Notify me'];
$text = $labels[$type] . "\n\n"
    . ($name !== '' ? "Name: $name\n" : '')
    . "Contact: $contact\n"
    . ($details ? 'Details: ' . $details . "\n" : '')
    . "Language: $lang\n"
    . ($message !== '' ? "\n$message\n" : '')
    . "\nAll requests: " . rtrim(cfg('base_url'), '/') . '/admin/';
// The request is saved: answer the visitor now, then send the email (SMTP can take a few seconds).
http_response_code(200);
echo json_encode(['ok' => true]);
session_write_close();
ignore_user_abort(true);
if (function_exists('litespeed_finish_request')) litespeed_finish_request();
elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();

send_notice('[Pit Stop] ' . $labels[$type] . ($name !== '' ? " - $name" : ''), $text, filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : null);
