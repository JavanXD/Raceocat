<?php

declare(strict_types=1);

$base = getenv('RACEOCAT_TEST_BASE') ?: 'http://127.0.0.1:8765';
$targetUrl = getenv('RACEOCAT_TEST_TARGET_URL') ?: $base . '/test/csrf-target.php';
$payload = json_encode(array(
	'method' => 'POST',
	'url' => $targetUrl,
	'headers' => array(
		array('name' => 'Content-Type', 'value' => 'application/x-www-form-urlencoded'),
		array('name' => 'Content-Length', 'value' => '999'),
	),
	'body' => 'csrf=racer-pipe&action=like',
));

$ch = curl_init($base . '/php/racer.php?reqPerConnection=1&repeats=1');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, 'payload=' . urlencode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$out = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code !== 200 || strpos((string) $out, '@ Start') === false) {
	fwrite(STDERR, "racer.php failed: HTTP $code\n$out\n");
	exit(1);
}

require_once dirname(__DIR__) . '/php/http_utils.php';
$verifyPayload = json_decode($payload);
$verifyHeaders = raceocat_build_curl_headers($verifyPayload->headers);
$v = curl_init($verifyPayload->url);
curl_setopt($v, CURLOPT_POST, true);
curl_setopt($v, CURLOPT_POSTFIELDS, $verifyPayload->body);
curl_setopt($v, CURLOPT_HTTPHEADER, $verifyHeaders);
curl_setopt($v, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($v);
curl_close($v);

if (strpos((string) $response, '"ok":true') === false) {
	fwrite(STDERR, "Expected success response, got: $response\n");
	exit(1);
}

echo "e2e_racer_csrf passed.\n";