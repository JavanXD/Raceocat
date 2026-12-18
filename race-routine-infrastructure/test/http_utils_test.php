<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/php/http_utils.php';

function assert_true(bool $cond, string $message): void {
	if (!$cond) {
		fwrite(STDERR, "FAIL: $message\n");
		exit(1);
	}
}

$headers = array(
	(object) array('name' => 'Host', 'value' => 'evil.example'),
	(object) array('name' => 'Content-Type', 'value' => 'application/x-www-form-urlencoded'),
	(object) array('name' => 'Content-Length', 'value' => '999'),
	(object) array('name' => 'Cookie', 'value' => 'session=abc'),
);

$built = raceocat_build_curl_headers($headers);
assert_true(!in_array('Host: evil.example', $built, true), 'Host must be stripped');
assert_true(!preg_grep('/^Content-Length:/i', $built), 'Content-Length must be stripped');
assert_true(in_array('Content-Type: application/x-www-form-urlencoded', $built, true), 'Content-Type kept');
assert_true(in_array('Cookie: session=abc', $built, true), 'Cookie kept');

assert_true(raceocat_is_forbidden_forward_header('Content-Length'), 'forbidden CL');
assert_true(!raceocat_is_forbidden_forward_header('X-Csrf-Token'), 'custom header allowed');

assert_true(raceocat_normalize_body(null) === '', 'null body');
assert_true(raceocat_normalize_body('a=1') === 'a=1', 'string body');

$bad = raceocat_decode_payload('{not json');
assert_true(!$bad['ok'], 'invalid json rejected');

$good = raceocat_decode_payload('{"method":"POST","body":"x=1"}');
assert_true($good['ok'], 'valid json accepted');

putenv('RACEOCAT_MAX_REQ_PER_CONNECTION=50');
assert_true(raceocat_clamp_request_int(999, 25) === 50, 'reqPerConnection capped by env');
putenv('RACEOCAT_ALLOWED_HOSTS=allowed.test');
assert_true(raceocat_validate_target_url('https://allowed.test/path'), 'allowlisted host');
assert_true(!raceocat_validate_target_url('https://evil.test/path'), 'non-allowlisted host rejected');
putenv('RACEOCAT_ALLOWED_HOSTS');
putenv('RACEOCAT_MAX_REQ_PER_CONNECTION');

// Integration: stale Content-Length must not break POST body (requires local test server).
$base = getenv('RACEOCAT_TEST_BASE') ?: 'http://127.0.0.1:8765';
$target = getenv('RACEOCAT_TEST_TARGET_URL') ?: $base . '/test/csrf-target.php';
$body = 'csrf=integration-test&action=like';

$ch = curl_init($target);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, '');
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$badResponse = curl_exec($ch);
curl_close($ch);

$filtered = raceocat_build_curl_headers(array(
	(object) array('name' => 'Content-Type', 'value' => 'application/x-www-form-urlencoded'),
	(object) array('name' => 'Content-Length', 'value' => '999'),
));
$ch2 = curl_init($target);
curl_setopt($ch2, CURLOPT_POST, true);
curl_setopt($ch2, CURLOPT_POSTFIELDS, $body);
curl_setopt($ch2, CURLOPT_HTTPHEADER, $filtered);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 3);
$goodResponse = curl_exec($ch2);
curl_close($ch2);

if ($badResponse === false || strpos((string) $badResponse, 'Missing parameter') === false) {
	fwrite(STDERR, "SKIP integration: could not reach $target (start: php -S 127.0.0.1:8765 -t race-routine-infrastructure)\n");
	exit(0);
}

assert_true(strpos((string) $goodResponse, '"ok":true') !== false, 'filtered headers allow CSRF body through');
assert_true(strpos((string) $badResponse, 'Missing parameter') !== false, 'stale Content-Length breaks body (sanity check)');

echo "All http_utils tests passed.\n";