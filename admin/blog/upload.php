<?php
// Image upload from the editor. Answers JSON: {"url": "..."} or {"error": "..."}.
require dirname(__DIR__, 2) . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$u = current_user();
if (!$u || $u['role'] !== 'admin') {
    http_response_code(403);
    exit(json_encode(['error' => t('forbidden')]));
}
if (!is_post() || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    http_response_code(400);
    exit(json_encode(['error' => 'Invalid form. Reload the page.']));
}
try {
    echo json_encode(['url' => blog_save_image($_FILES['image'] ?? [])]);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
}
