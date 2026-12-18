<?php

require_once __DIR__ . '/demo_security.php';

if (!demo_debug_enabled()) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}

phpinfo();