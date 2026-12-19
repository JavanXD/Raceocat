<?php

/**
 * Hardening for the intentional race-condition lab app.
 * Race exploits via direct HTTP clients (Raceocat, curl) stay allowed; cross-site browser CSRF is blocked.
 */

/** Maximum artificial delay (microseconds); caps CPU DoS on shared demos. */
function demo_max_race_window_us(): int {
    return 2_000_000;
}

function demo_clamp_race_window($value): int {
    $default = 50_000;
    if ($value === null || $value === '') {
        return $default;
    }
    $n = (int) $value;
    return max(0, min($n, demo_max_race_window_us()));
}

/**
 * Block cross-site browser-driven state changes (CSRF) while allowing curl/Raceocat
 * (no Sec-Fetch-Site) and same-site navigation.
 */
function demo_allows_state_change(): bool {
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if ($site === 'cross-site') {
        return false;
    }
    return true;
}

function demo_reject_cross_site_state_change(): void {
    if (!demo_allows_state_change()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<p>Cross-site request blocked (demo CSRF protection). Use Raceocat/curl or open the action link directly on this site.</p>';
        exit;
    }
}

function demo_debug_enabled(): bool {
    $v = getenv('RACEOCAT_DEMO_DEBUG');
    if ($v === false || $v === '') {
        return false;
    }
    return filter_var($v, FILTER_VALIDATE_BOOLEAN);
}

function demo_send_security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; style-src 'unsafe-inline'");
    header('Cache-Control: no-store');
}

function demo_is_demo_email(string $email): bool {
    return (bool) preg_match('/^[^@\s]+@example\.org$/i', $email);
}

function demo_clamp_positive_int($value, int $max = 1_000_000): int {
    $n = (int) $value;
    return max(0, min($max, $n));
}