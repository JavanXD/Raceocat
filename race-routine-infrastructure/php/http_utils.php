<?php

/**
 * Headers that must not be forwarded from a captured browser request.
 * libcurl recalculates Content-Length from POSTFIELDS; a stale value causes the
 * server to read an empty or truncated body (e.g. "Missing parameter 'csrf'").
 */
function raceocat_is_forbidden_forward_header(string $name): bool {
	$normalized = strtolower(trim($name));
	$forbidden = array(
		'host',
		'content-length',
		'transfer-encoding',
		'connection',
		'keep-alive',
		'expect',
		'upgrade',
		'proxy-connection',
		'te',
		'trailer',
	);
	return in_array($normalized, $forbidden, true);
}

/**
 * @param array<int, object|array{name?: string, value?: string}> $headers
 * @return array<int, string> curl-ready "Name: value" lines
 */
function raceocat_build_curl_headers($headers): array {
	$curl_headers = array();
	if (!is_iterable($headers)) {
		return $curl_headers;
	}
	foreach ($headers as $header) {
		if (is_array($header)) {
			$name = isset($header['name']) ? $header['name'] : '';
			$value = isset($header['value']) ? $header['value'] : '';
		} elseif (is_object($header)) {
			$name = isset($header->name) ? $header->name : '';
			$value = isset($header->value) ? $header->value : '';
		} else {
			continue;
		}
		$name = trim((string) $name);
		if ($name === '' || raceocat_is_forbidden_forward_header($name)) {
			continue;
		}
		$curl_headers[] = $name . ': ' . (string) $value;
	}
	return $curl_headers;
}

/**
 * Normalize payload body for CURLOPT_POSTFIELDS (always a string).
 *
 * @param mixed $body
 */
function raceocat_normalize_body($body): string {
	if ($body === null || $body === false) {
		return '';
	}
	if (is_string($body)) {
		return $body;
	}
	if (is_scalar($body)) {
		return (string) $body;
	}
	return (string) json_encode($body);
}

/**
 * @return array{ok: bool, error?: string, payload?: object}
 */
function raceocat_decode_payload(string $raw): array {
	$payload = json_decode($raw);
	if ($payload === null && json_last_error() !== JSON_ERROR_NONE) {
		return array('ok' => false, 'error' => 'Invalid JSON payload: ' . json_last_error_msg());
	}
	if (!is_object($payload)) {
		return array('ok' => false, 'error' => 'Payload must be a JSON object.');
	}
	return array('ok' => true, 'payload' => $payload);
}

function raceocat_env_string(string $name): ?string {
	$value = getenv($name);
	if ($value === false || $value === '') {
		return null;
	}
	return $value;
}

function raceocat_env_bool(string $name, bool $default): bool {
	$value = raceocat_env_string($name);
	if ($value === null) {
		return $default;
	}
	return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}

function raceocat_env_int(string $name, int $default, int $min, int $max): int {
	$value = raceocat_env_string($name);
	if ($value === null || !is_numeric($value)) {
		return $default;
	}
	$n = (int) $value;
	return max($min, min($max, $n));
}

function raceocat_configure_php_errors(): void {
	$debug = raceocat_env_bool('RACEOCAT_DEBUG', false);
	ini_set('display_errors', $debug ? '1' : '0');
	ini_set('display_startup_errors', $debug ? '1' : '0');
	error_reporting(E_ALL);
}

function raceocat_auth_token(): ?string {
	return raceocat_env_string('RACEOCAT_AUTH_TOKEN');
}

/**
 * When RACEOCAT_AUTH_TOKEN is set, require matching X-Raceocat-Auth header or auth_token parameter.
 */
function raceocat_require_auth(): void {
	$expected = raceocat_auth_token();
	if ($expected === null) {
		return;
	}
	$provided = $_SERVER['HTTP_X_RACEOCAT_AUTH'] ?? $_REQUEST['auth_token'] ?? null;
	if (!is_string($provided) || !hash_equals($expected, $provided)) {
		http_response_code(403);
		header('Content-Type: text/plain; charset=utf-8');
		echo 'Forbidden: invalid or missing auth token.';
		exit;
	}
}

/** @return list<string>|null null = no restriction */
function raceocat_allowed_target_hosts(): ?array {
	$raw = raceocat_env_string('RACEOCAT_ALLOWED_HOSTS');
	if ($raw === null) {
		return null;
	}
	$hosts = array_values(array_filter(array_map('trim', explode(',', $raw)), static function ($h) {
		return $h !== '';
	}));
	return $hosts === array() ? null : $hosts;
}

function raceocat_host_matches_allowlist(string $host, array $allowedHosts): bool {
	foreach ($allowedHosts as $allowed) {
		if (strcasecmp($host, $allowed) === 0) {
			return true;
		}
	}
	return false;
}

function raceocat_validate_http_url(string $url): bool {
	return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function raceocat_validate_target_url(string $url): bool {
	if (!raceocat_validate_http_url($url)) {
		return false;
	}
	$allowed = raceocat_allowed_target_hosts();
	if ($allowed === null) {
		return true;
	}
	$host = parse_url($url, PHP_URL_HOST);
	if (!is_string($host) || $host === '') {
		return false;
	}
	return raceocat_host_matches_allowlist($host, $allowed);
}

function raceocat_clamp_request_int($value, int $default): int {
	$max = raceocat_env_int('RACEOCAT_MAX_REQ_PER_CONNECTION', 100, 1, 1000);
	if ($value === null || $value === '') {
		return min($default, $max);
	}
	$n = (int) $value;
	return max(1, min($max, $n));
}

function raceocat_clamp_repeats($value, int $default): int {
	$max = raceocat_env_int('RACEOCAT_MAX_REPEATS', 20, 1, 500);
	if ($value === null || $value === '') {
		return min($default, $max);
	}
	$n = (int) $value;
	return max(1, min($max, $n));
}

function raceocat_max_servers(): int {
	return raceocat_env_int('RACEOCAT_MAX_SERVERS', 10, 1, 50);
}

function raceocat_curl_timeout(): int {
	return raceocat_env_int('RACEOCAT_CURL_TIMEOUT', 10, 1, 300);
}

function raceocat_tls_verify_peer(): bool {
	return raceocat_env_bool('RACEOCAT_TLS_VERIFY', true);
}

function raceocat_should_log_full_payload(): bool {
	return raceocat_env_bool('RACEOCAT_LOG_PAYLOAD', false);
}

function raceocat_append_dispatcher_log(string $payload): void {
	$file = __DIR__ . '/payload.log';
	$microtime = microtime(true);
	$time = date('Y-m-d H:i:s');
	$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
	if (raceocat_should_log_full_payload()) {
		$detail = $payload;
	} else {
		$detail = '[len=' . strlen($payload) . ' omitted; set RACEOCAT_LOG_PAYLOAD=true to log body]';
	}
	$line = $microtime . ' | ' . $time . ' | ' . $ip . ' | ' . $detail . "\r\n";
	file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}

/** Headers to forward when calling racer endpoints from the dispatcher. */
function raceocat_outbound_auth_headers(): array {
	$token = raceocat_auth_token();
	if ($token === null) {
		return array();
	}
	return array('X-Raceocat-Auth: ' . $token);
}

/** @param resource $ch */
function raceocat_apply_tls_curl_options($ch): void {
	$verify = raceocat_tls_verify_peer();
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verify ? 2 : 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify);
}