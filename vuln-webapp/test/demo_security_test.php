<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/php/demo_security.php';

function assert_true(bool $cond, string $message): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

assert_true(demo_clamp_race_window(99_999_999) === demo_max_race_window_us(), 'race_window capped');
assert_true(demo_clamp_race_window(-5) === 0, 'negative race_window clamped to 0');
assert_true(demo_is_demo_email('raceme@example.org'), 'demo email allowed');
assert_true(!demo_is_demo_email('user@evil.com'), 'non-demo email rejected');

$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
assert_true(!demo_allows_state_change(), 'cross-site blocked');
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
assert_true(demo_allows_state_change(), 'same-origin allowed');
unset($_SERVER['HTTP_SEC_FETCH_SITE']);
assert_true(demo_allows_state_change(), 'missing Sec-Fetch-Site allowed (curl/Raceocat)');

echo "All demo_security tests passed.\n";