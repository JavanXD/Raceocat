# Race Routine Infrastructure

## Prerequisites

- PHP 8.x webserver / webspace with `curl` enabled

## Security environment variables (optional)

| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `RACEOCAT_AUTH_TOKEN` | unset | When set, dispatcher and racer require `X-Raceocat-Auth` (or `auth_token`) on every request. The dispatcher forwards the token to racer nodes. |
| `RACEOCAT_ALLOWED_HOSTS` | unset | Comma-separated hostnames the payload `url` may target (prevents accidental open HTTP relays). |
| `RACEOCAT_MAX_REQ_PER_CONNECTION` | 100 | Upper cap for `reqPerConnection`. |
| `RACEOCAT_MAX_REPEATS` | 20 | Upper cap for `repeats`. |
| `RACEOCAT_MAX_SERVERS` | 10 | Maximum racer URLs in the dispatcher form. |
| `RACEOCAT_CURL_TIMEOUT` | 10 | Per-request cURL timeout in seconds. |
| `RACEOCAT_TLS_VERIFY` | `true` | Set `false` in local labs with self-signed TLS. |
| `RACEOCAT_LOG_PAYLOAD` | `false` | Log full payload bodies to `payload.log` (off by default). |
| `RACEOCAT_DEBUG` | `false` | Show PHP errors in the browser. |

## Usage

Capture the request you want to race with the [Firefox browser extension](../browser-extension/#readme) or the [OWASP ZAP extender](../zap-extender/#readme). **ZAP is optional**—either tool forwards method, URL, headers, and body into the dispatcher payload. Manual JSON in the dispatcher also works when you include the full POST `body` and session `Cookie` header.

### CSRF-protected POST requests

If the dispatcher output contains `"Missing parameter 'csrf'"` (or similar), the target received an empty or incomplete POST body. Common causes:

1. **Stale `Content-Length` header** in the payload from the captured browser request. `racer.php` strips hop-by-hop headers (including `Content-Length`) so libcurl can send the real body length.
2. **Missing `body` field** in the JSON payload (for example only headers were copied). The dispatcher warns before racing when `POST`/`PUT`/`PATCH` has an empty body.
3. **Expired CSRF token or session** in the copied request—capture a fresh request and race immediately.

### Parameters

| Parameter | Required? | Description | Example Values | 
| :------------- | :------------- | :------------- | :------------- | 
| payload | required | The HTTP request which is beeing called  | `{"method":"GET","url":"https://localhost:443/log.php"}` | 
| server | at least one item required | A **comma seperated list** of servers which are parallel called by the dispatcher | `https://host1/racer.php,https://host2/racer.php,https://host3/racer.php` | 
| proxy | optional | A proxy which is used by the `racer.php` while requesting your payload. Not recommended because the proxy is affecting your speed. | `localhost:8080` | 


### Dispatcher Script

Distributes the request (payload) to the given list of servers. 

```
dispatcher.php?payload=PAYLOAD&proxy=PROXY&server=SERVER
```

### Race Script "Racer"

Sends a huge amount of requests to the given payload. Requests are perfomed in an optimized way to get the best speed. 

```
racer.php?payload=PAYLOAD&proxy=PROXY
```
