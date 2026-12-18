<?php

// enable PHP error reporting (only for testing)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/http_utils.php';

//print_r($_REQUEST);
//echo "<br>";

if (isset($_POST['payload'])) {
	$decoded = raceocat_decode_payload((string) $_POST['payload']);
	if (!$decoded['ok']) {
		die('<p>' . htmlspecialchars($decoded['error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>');
	}
	$payload = $decoded['payload'];
	$method = isset($payload->method) ? strtoupper((string) $payload->method) : "";
	$url = isset($payload->url) ? (string) $payload->url : "";
	$body = raceocat_normalize_body($payload->body ?? null);
	$curl_headers = isset($payload->headers) ? raceocat_build_curl_headers($payload->headers) : array();
	if (isset($_GET['proxy'])) {
		$proxy = $_GET['proxy'];
	}
	//$curl_cookie = isset($payload->headers["Cookies"]) ? $payload->headers["Cookies"] : NULL;
	//$curl_useragent = isset($payload->headers["User-Agent"]) ? $payload->headers["User-Agent"] : "RACE";
	//$curl_referer = isset($payload->headers["Referer"]) ? $payload->headers["Referer"] : NULL;

	$reqPerConnection = isset($_REQUEST['reqPerConnection']) ? $_REQUEST['reqPerConnection'] : 25;
	$repeats = isset($_REQUEST['repeats']) ? $_REQUEST['repeats'] : 3;

	if (filter_var($url, FILTER_VALIDATE_URL) === FALSE) {
		die('<p>Not a valid URL.</p>');
	}

	for ($j=0;$j<$reqPerConnection;$j++) {

		// Create cURL Resources
		$ch[$j] = curl_init();
		// Set Options
		curl_setopt($ch[$j], CURLOPT_URL, $url);

		if($method === 'POST'){
			curl_setopt($ch[$j], CURLOPT_POST, true);
			curl_setopt($ch[$j], CURLOPT_POSTFIELDS, $body);
		} else if ($method === 'PUT'){
			curl_setopt($ch[$j], CURLOPT_CUSTOMREQUEST, "PUT");
			curl_setopt($ch[$j], CURLOPT_POSTFIELDS, $body);
		} else {
			curl_setopt($ch[$j], CURLOPT_CUSTOMREQUEST, $method);
		}
		if(isset($proxy)){
			curl_setopt($ch[$j], CURLOPT_PROXY, $proxy);
			//curl_setopt($ch[$j], CURLOPT_PROXY_SSL_VERIFYPEER, false);
		}
		curl_setopt($ch[$j], CURLOPT_HEADER, false);
		curl_setopt($ch[$j], CURLOPT_FOLLOWLOCATION, false);
		curl_setopt($ch[$j], CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch[$j], CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch[$j], CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch[$j], CURLOPT_TIMEOUT, 1);
		//if(isset($curl_cookie)){ curl_setopt($ch[$j], CURLOPT_COOKIE, $curl_cookie); }
		//if (isset($curl_referer)) { curl_setopt($ch[$j], CURLOPT_REFERER, $curl_referer); }
		//if (isset($curl_useragent)) { curl_setopt($ch[$j], CURLOPT_USERAGENT, $curl_useragent); }
		if (isset($curl_headers)) { curl_setopt($ch[$j], CURLOPT_HTTPHEADER, $curl_headers); }

	}

	for ($i=0;$i<$repeats;$i++) {
		// Create Multi Handle
		$mh = curl_multi_init();

		flush();
		echo microtime(true)." @ Start<br />";
		flush();

		// Add handles
		for ($j=0;$j<$reqPerConnection;$j++) {
			curl_multi_add_handle($mh,$ch[$j]);
		}

		$running = null;
		do {
		  curl_multi_exec($mh, $running);
		  curl_multi_select($mh);
		} while ($running > 0);
		// Run handle
		//do {
		//    usleep(10000);
		//    curl_multi_exec($mh,$running);
		//} while ($running > 0);

		flush();
		echo microtime(true)." @ Stop<br />";
		flush();

		// Close Handle
		for ($j=0;$j<$reqPerConnection;$j++) {
			curl_multi_remove_handle($mh, $ch[$j]);
		}
		curl_multi_close($mh);
	}

}
