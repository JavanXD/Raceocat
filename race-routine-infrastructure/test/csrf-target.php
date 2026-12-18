<?php
// Minimal CSRF-like endpoint for racer integration tests
header('Content-Type: application/json; charset=utf-8');
$raw = file_get_contents('php://input');
parse_str($raw, $parsed);
$ct = $_SERVER['HTTP_CONTENT_LENGTH'] ?? '(none)';
if (!isset($parsed['csrf']) || $parsed['csrf'] === '') {
    echo json_encode("Missing parameter 'csrf'");
    exit;
}
echo json_encode(['ok' => true, 'csrf' => $parsed['csrf'], 'body_len' => strlen($raw), 'content_length_header' => $ct]);