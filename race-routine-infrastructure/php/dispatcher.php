<?php

require_once __DIR__ . '/http_utils.php';

raceocat_configure_php_errors();

header('Content-Type: text/html; charset=utf-8');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

function flush_buffers() {
	@ob_end_flush();
	@ob_flush();
	flush();
	ob_start();
}

ob_implicit_flush(1);

?>
<!DOCTYPE html>
<html>
    <head>
        <title>Race Dispatcher</title>
        <meta charset="UTF-8">
		<script type="application/javascript">
		document.addEventListener("DOMContentLoaded", function(event) {
			document.getElementById("addServer").addEventListener("click", () => addServer());
			document.getElementById("removeServer").addEventListener("click", () => removeServer());
		});

		function addServer(server) {
			var div = document.createElement("div");
			var input = document.createElement("input");

			input.setAttribute("type", "text");
			input.setAttribute("size", "50");
			input.setAttribute("name", "server[]");
			div.appendChild(input);

			var serverBody = document.getElementById('serverBody');
			serverBody.appendChild(div);
		}
		function removeServer(server) {
			var serverBody = document.getElementById('serverBody');
			if(serverBody.childElementCount > 1) {
				serverBody.removeChild(serverBody.lastChild);
			}
		}
		</script>
		<style>
		input[type=submit].myAttack{
		    padding: 5px;
			background-color: orangered;
		    color: white;
		}
		.raceocat-warning { border-left: 4px solid #e6a700; padding: 0.5em 1em; background: #fff8e6; }
		.raceocat-error { border-left: 4px solid #c00; padding: 0.5em 1em; background: #ffecec; }
		.raceocat-racer-output { max-height: 20em; overflow: auto; background: #f4f4f4; font-size: 0.85em; }
		</style>
    </head>
    <body>

<?php

raceocat_require_auth();

echo '<form action="dispatcher.php" method="post">';
$default_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$servers = $_REQUEST['server'] ?? 'https://' . $default_host . '/racer.php';

if (!is_array($servers) && strpos($servers, ',') !== false) {
	$servers = explode(',', trim(urldecode($servers)));
	$servers = array_filter($servers);
}

$maxServers = raceocat_max_servers();
$servers = is_array($servers) ? array_slice($servers, 0, $maxServers) : array($servers);
echo '<fieldset>
	<legend>List of Servers</legend><div id="serverBody">';
foreach ($servers as $server) {
	echo '<div><input type="text" name="server[]" value="' . htmlspecialchars($server) . '" placeholder="https://example.org/racer.php" size="50"></div>';
	if (!raceocat_validate_http_url($server)) {
		die('<p>Not a valid Server-URL.</p>');
	}
}
echo '</div><button type="button" class="myDefault" id="addServer">Add Server</button><button type="button" class="myDefault" id="removeServer">Remove Server</button><br>';
echo '</fieldset>';
$proxy = $_REQUEST['proxy'] ?? null;
echo '<fieldset>
	<legend>Proxy</legend>
	<input type="text" name="proxy" ' . (isset($proxy) ? ' value="' . htmlspecialchars((string) $proxy) . '"' : '') . ' placeholder="localhost:8080 (keep empty if none)" size="50">
</fieldset>';

$payload = $_REQUEST['payload'] ?? '{"method":"GET","url":"https://' . $default_host . '/log.php"}';
echo '<fieldset>
	<legend>Payload</legend>
	<textarea name="payload" cols="50" rows="25">' . htmlspecialchars($payload) . '</textarea></fieldset>';

$reqPerConnection = raceocat_clamp_request_int($_REQUEST['reqPerConnection'] ?? null, 25);
echo '<fieldset>
	<legend>Requests per Connection</legend>
	<input type="number" name="reqPerConnection" value="' . $reqPerConnection . '" placeholder="25" size="50" min="1">
</fieldset>';

$repeats = raceocat_clamp_repeats($_REQUEST['repeats'] ?? null, 3);
echo '<fieldset>
	<legend>Repeats per Server</legend>
	<input type="number" name="repeats" value="' . $repeats . '" placeholder="3" size="50" min="1">
</fieldset>';

echo '
	<input type="submit" name="submit" class="myAttack" value="Race it!">
</form>';

if (isset($_POST['payload'], $_POST['submit'])) {

	$payload = (string) $_POST['payload'];
	$decoded = raceocat_decode_payload($payload);
	if (!$decoded['ok']) {
		echo '<p class="raceocat-error">' . htmlspecialchars($decoded['error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
	} else {
		$racePayload = $decoded['payload'];
		$raceMethod = isset($racePayload->method) ? strtoupper((string) $racePayload->method) : 'GET';
		$raceBody = raceocat_normalize_body($racePayload->body ?? null);
		if (in_array($raceMethod, array('POST', 'PUT', 'PATCH'), true) && $raceBody === '') {
			echo '<p class="raceocat-warning"><strong>Warning:</strong> Your payload uses ' . htmlspecialchars($raceMethod, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' but the <code>body</code> field is empty. CSRF-protected endpoints often respond with errors such as &quot;Missing parameter \'csrf\'&quot;. Capture the full request with the <a href="https://github.com/JavanXD/Raceocat/tree/master/browser-extension">Firefox extension</a> or <a href="https://github.com/JavanXD/Raceocat/tree/master/zap-extender">ZAP extender</a> (ZAP is optional) so the body and cookies are included.</p>';
		}
		if (!isset($racePayload->url) || !raceocat_validate_target_url((string) $racePayload->url)) {
			echo '<p class="raceocat-error">Payload URL is missing, invalid, or not on the allowed host list (RACEOCAT_ALLOWED_HOSTS).</p>';
			$decoded = array('ok' => false);
		}
	}

	if ($decoded['ok']) {

		$postServers = $_POST['server'] ?? array();
		if (!is_array($postServers)) {
			$postServers = array($postServers);
		}
		$postServers = array_slice(array_filter($postServers), 0, $maxServers);
		foreach ($postServers as $server) {
			if (!raceocat_validate_http_url($server)) {
				die('<p>Not a valid Server-URL.</p>');
			}
		}
		if ($postServers === array()) {
			die('<p>At least one racer server is required.</p>');
		}

		raceocat_append_dispatcher_log($payload);

		$timeout = raceocat_curl_timeout();
		$authHeaders = raceocat_outbound_auth_headers();
		$ch = array();
		$queryBase = http_build_query(array(
			'reqPerConnection' => $reqPerConnection,
			'repeats' => $repeats,
		));
		if (isset($proxy) && $proxy !== '') {
			$queryBase .= '&proxy=' . rawurlencode((string) $proxy);
		}

		for ($j = 0; $j < count($postServers); $j++) {
			$ch[$j] = curl_init();
			if ($ch[$j] === false) {
				die('<p>Failed to initialize cURL.</p>');
			}
			$racerUrl = $postServers[$j] . '?' . $queryBase;
			curl_setopt($ch[$j], CURLOPT_URL, $racerUrl);
			curl_setopt($ch[$j], CURLOPT_HEADER, false);
			curl_setopt($ch[$j], CURLOPT_POST, true);
			curl_setopt($ch[$j], CURLOPT_POSTFIELDS, 'payload=' . urlencode($payload));
			curl_setopt($ch[$j], CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch[$j], CURLOPT_FOLLOWLOCATION, false);
			curl_setopt($ch[$j], CURLOPT_TIMEOUT, $timeout);
			raceocat_apply_tls_curl_options($ch[$j]);
			if ($authHeaders !== array()) {
				curl_setopt($ch[$j], CURLOPT_HTTPHEADER, $authHeaders);
			}
		}

		$mh = curl_multi_init();

		flush_buffers();
		echo microtime(true) . ' @ Start Dispatcher<br />';
		flush_buffers();

		for ($j = 0; $j < count($postServers); $j++) {
			curl_multi_add_handle($mh, $ch[$j]);
		}

		$running = null;
		do {
			usleep(1000);
			$multiStatus = curl_multi_exec($mh, $running);
			if ($multiStatus !== CURLM_OK) {
				echo '<p class="raceocat-error">curl_multi_exec: ' . (int) $multiStatus . '</p>';
				break;
			}
		} while ($running > 0);

		flush_buffers();
		echo microtime(true) . ' @ Stop Dispatcher<br />';
		flush_buffers();

		for ($j = 0; $j < count($postServers); $j++) {
			$errno = curl_errno($ch[$j]);
			if ($errno !== 0) {
				echo '<p class="raceocat-error">Server ' . htmlspecialchars($postServers[$j]) . ' cURL error: ' . htmlspecialchars(curl_error($ch[$j])) . '</p>';
			}
			$racerOutput = curl_multi_getcontent($ch[$j]);
			if ($racerOutput !== false && $racerOutput !== '') {
				echo '<pre class="raceocat-racer-output">' . htmlspecialchars($racerOutput, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
			}
			curl_multi_remove_handle($mh, $ch[$j]);
			curl_close($ch[$j]);
		}

		curl_multi_close($mh);
	}
}

?>
	</body>
</html>