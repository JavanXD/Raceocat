<?php

require_once __DIR__ . '/http_utils.php';

raceocat_configure_php_errors();

raceocat_require_auth();

if (isset($_POST['payload'])) {
	$decoded = raceocat_decode_payload((string) $_POST['payload']);
	if (!$decoded['ok']) {
		die('<p>' . htmlspecialchars($decoded['error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>');
	}
	$payload = $decoded['payload'];
	$method = isset($payload->method) ? strtoupper((string) $payload->method) : '';
	$url = isset($payload->url) ? (string) $payload->url : '';
	$body = raceocat_normalize_body($payload->body ?? null);
	$curl_headers = isset($payload->headers) ? raceocat_build_curl_headers($payload->headers) : array();
	$proxy = $_GET['proxy'] ?? null;
	if ($proxy === '') {
		$proxy = null;
	}

	$reqPerConnection = raceocat_clamp_request_int($_REQUEST['reqPerConnection'] ?? null, 25);
	$repeats = raceocat_clamp_repeats($_REQUEST['repeats'] ?? null, 3);

	if (!raceocat_validate_target_url($url)) {
		die('<p>Not a valid URL or host is not allowed (RACEOCAT_ALLOWED_HOSTS).</p>');
	}

	$timeout = raceocat_curl_timeout();
	$ch = array();

	for ($j = 0; $j < $reqPerConnection; $j++) {
		$ch[$j] = curl_init();
		if ($ch[$j] === false) {
			die('<p>Failed to initialize cURL.</p>');
		}
		curl_setopt($ch[$j], CURLOPT_URL, $url);

		if ($method === 'POST') {
			curl_setopt($ch[$j], CURLOPT_POST, true);
			curl_setopt($ch[$j], CURLOPT_POSTFIELDS, $body);
		} elseif ($method === 'PUT') {
			curl_setopt($ch[$j], CURLOPT_CUSTOMREQUEST, 'PUT');
			curl_setopt($ch[$j], CURLOPT_POSTFIELDS, $body);
		} else {
			curl_setopt($ch[$j], CURLOPT_CUSTOMREQUEST, $method !== '' ? $method : 'GET');
		}
		if ($proxy !== null) {
			curl_setopt($ch[$j], CURLOPT_PROXY, $proxy);
		}
		curl_setopt($ch[$j], CURLOPT_HEADER, false);
		curl_setopt($ch[$j], CURLOPT_FOLLOWLOCATION, false);
		curl_setopt($ch[$j], CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch[$j], CURLOPT_TIMEOUT, $timeout);
		raceocat_apply_tls_curl_options($ch[$j]);
		if ($curl_headers !== array()) {
			curl_setopt($ch[$j], CURLOPT_HTTPHEADER, $curl_headers);
		}
	}

	for ($i = 0; $i < $repeats; $i++) {
		$mh = curl_multi_init();

		flush();
		echo microtime(true) . ' @ Start<br />';
		flush();

		for ($j = 0; $j < $reqPerConnection; $j++) {
			curl_multi_add_handle($mh, $ch[$j]);
		}

		$running = null;
		do {
			$multiStatus = curl_multi_exec($mh, $running);
			if ($multiStatus !== CURLM_OK) {
				echo '<p>cURL multi error: ' . htmlspecialchars((string) $multiStatus) . '</p>';
				break;
			}
			curl_multi_select($mh);
		} while ($running > 0);

		flush();
		echo microtime(true) . ' @ Stop<br />';
		flush();

		for ($j = 0; $j < $reqPerConnection; $j++) {
			curl_multi_remove_handle($mh, $ch[$j]);
		}
		curl_multi_close($mh);
	}

	for ($j = 0; $j < $reqPerConnection; $j++) {
		curl_close($ch[$j]);
	}
}