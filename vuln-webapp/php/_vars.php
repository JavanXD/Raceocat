<?php

require_once __DIR__ . '/demo_security.php';

if (demo_debug_enabled()) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}
error_reporting(E_ALL);

demo_send_security_headers();

function race_window($microseconds = 0) {
    if ($microseconds > 0) {
        usleep($microseconds);
        echo 'Executed a artifically race window of ' . round($microseconds / 1000, 3) . ' ms.<br>';
    }
}

$race_window = demo_clamp_race_window($_REQUEST['race_window'] ?? null);
define('RACE_WINDOW', $race_window);