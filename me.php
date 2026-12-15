<?php
// Tells the static homepage whether the visitor is logged in (to show "My account" instead of "Log in").
require __DIR__ . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$u = current_user();
echo json_encode(['in' => (bool)$u, 'admin' => $u && $u['role'] === 'admin']);
