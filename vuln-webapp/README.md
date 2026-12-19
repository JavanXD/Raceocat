# Web App with Race Condition Vulnerabilities

## Quick start

### Live demo

Live: https://raceocat.asec.app

### Using docker

1. Add `127.0.0.1 php-docker.local` to your `/etc/hosts`
2. Go to `/Raceocat/vuln-webapp/docker/` and execute:

```
docker compose up -d
```

* `http://php-docker.local` — web app
* `http://localhost:8000` — phpMyAdmin (`root` / `qwerty`, host `mariadb`)
* `/docker/init.sql` — imported database seed

## Technologies

* PHP 8.3 (Docker image `php:8.3-fpm`)
* MariaDB 10.11
* Cloudflare Workers + D1 for the public demo at `raceocat.asec.app`

See `/docker/docker-compose.yml` for required PHP extensions.

## Security model

The three challenges stay **intentionally vulnerable to race conditions** (read-check-write windows). Other issues are hardened:

* **CSRF:** State-changing GET actions reject browser requests with `Sec-Fetch-Site: cross-site`. Direct links, same-site use, `curl`, and Raceocat (no `Sec-Fetch-Site`) still work—this is the trade-off for keeping simple raceable URLs.
* **SQL injection:** PHP uses prepared statements; the Worker uses D1 bound parameters.
* **XSS:** User-controlled output is escaped or cast to integers.
* **DoS:** `race_window` is capped at 2 seconds (microseconds in the query string).
* **Data growth:** Challenge 3 logins are limited per email; public demos accept only `*@example.org` addresses.
* **Headers:** `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and a restrictive `Content-Security-Policy`.
* **Disclosure:** `phpinfo.php` and verbose SQL timing run only when `RACEOCAT_DEMO_DEBUG=true`.

## Screenshots

![Screenshot vuln-webapp](./docs/Screenshot_vulnwebapp.png)