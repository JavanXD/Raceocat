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