# Race Routine Infrastructure

## Prerequisites

- PHP Webserver / Webspace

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
