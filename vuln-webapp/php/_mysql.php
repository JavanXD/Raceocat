<?php

define('DB_HOST', 'mariadb');
define('DB_USER', 'root');
define('DB_PASSWORD', 'qwerty');
define('DB_DATABASE', 'vulnwebapp');

$mysqli = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_DATABASE, 3306);

if (mysqli_connect_errno()) {
    if (function_exists('demo_debug_enabled') && demo_debug_enabled()) {
        echo 'Failed to connect to MySQL: ' . htmlspecialchars(mysqli_connect_error());
    } else {
        echo 'Database unavailable.';
    }
    exit;
}

if (function_exists('demo_debug_enabled') && demo_debug_enabled()) {
    $mysqli->query('set profiling_history_size=100');
    $mysqli->query('set profiling=1');
}

function close_mysql($mysqli) {
    if (function_exists('demo_debug_enabled') && demo_debug_enabled()) {
        $result = $mysqli->query('show profiles');
        if ($result && $result->num_rows > 0) {
            echo '<p>Executed SQL queries:<br>';
            while ($row = $result->fetch_assoc()) {
                echo '#' . (int) $row['Query_ID'] . ' - <b>' . (round((float) $row['Duration'], 4) * 1000) . '</b> ms - "<code>' . htmlspecialchars($row['Query']) . '</code>"<br>';
            }
            echo '</p>';
        }
    }
    $mysqli->close();
    if (function_exists('demo_debug_enabled') && demo_debug_enabled()) {
        echo 'Processed in: ' . (bcsub((string) microtime(true), (string) $_SERVER['REQUEST_TIME_FLOAT'], 6) * 1000) . ' ms<br>';
    }
}
register_shutdown_function('close_mysql', $mysqli);