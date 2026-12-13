# iTrucker Central Backend

The single backend of the iTrucker platform. It is the only component that talks to the
MySQL database, and it will own authentication, authorization, validation, business rules,
file processing and notifications.

```text
trucking-web (Blade web frontend) ──┐
                                    ├──  HTTPS JSON API  ──▶  Laravel_Backend  ──▶  MySQL
iTrucker_app (Flutter mobile app) ──┘
```

- **trucking-web** calls this API from its own server with a server-side API client.
  API tokens are never exposed to browser JavaScript.
- **iTrucker_app** calls this API directly with Sanctum bearer tokens (added in a later milestone).
- Neither frontend connects to the database or implements business rules.

## Status

Milestone **M1 (foundation)** is complete:

- Laravel 13 application with a versioned API skeleton (`/api/v1`)
- `GET /api/health` liveness endpoint (plus Laravel's `/up`)
- One JSON response format (`App\Http\Responses\ApiResponse`) and JSON error handling for all `/api` routes
- Feature and unit tests

Not yet included: the database connection, business migrations, authentication (Sanctum),
PDF generation (dompdf) and business features. They are migrated from `trucking-web` in later
milestones, starting with M2 (database and domain layer).

## Requirements

- PHP 8.3+ with the extensions Laravel needs (`mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `curl`, `zip`, ...)
- Composer 2
- Later milestones also need: MySQL 8.4, and the PHP `gd` extension (PDF generation) and `intl` extension

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan serve            # http://localhost:8000
```

Check it is running:

```sh
curl http://localhost:8000/api/health
```

Do **not** run `php artisan migrate` yet. The database is connected in M2, and it will point at a
separate development copy of the existing database.

## Tests

```sh
php vendor/bin/phpunit
```

Tests always use an in-memory SQLite database (forced in `phpunit.xml`), so they never touch MySQL.

## API conventions

All endpoints live under `/api`. Business endpoints are versioned under `/api/v1`.

Success:

```json
{ "success": true, "data": { }, "message": "optional", "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 0 } }
```

`message` and `meta` appear only when relevant; `meta` holds pagination for lists.

Error:

```json
{ "success": false, "message": "Human-readable message.", "code": "validation_failed", "errors": { "email": ["..."] } }
```

| HTTP | `code` |
|---|---|
| 401 | `unauthenticated` |
| 403 | `forbidden` |
| 404 | `not_found` |
| 405 | `method_not_allowed` |
| 409 | `conflict` |
| 422 | `validation_failed` (with `errors`) |
| 429 | `throttled` (with `Retry-After` header) |
| 500 | `server_error` (details only when `APP_DEBUG=true`) |

Every `/api` route is limited to 60 requests per minute per user, or per IP for guests.

## Project structure

```text
app/
  Exceptions/ApiExceptionRenderer.php   JSON error envelope for /api requests
  Http/
    Controllers/Api/                     HealthCheckController (unversioned)
    Controllers/Api/V1/                  versioned controllers (from M2)
    Middleware/ForceJsonResponse.php     /api always answers JSON
    Requests/Api/V1/                     validation (from M2)
    Resources/Api/V1/                    response transformers (from M2)
    Responses/ApiResponse.php            the one response builder
  Enums/  Policies/  Services/  Support/ domain layer (from M2)
routes/
  api.php                                /api/health and the /api/v1 group
  api/v1.php                             versioned endpoints (from M2)
tests/
  Feature/Api/                           endpoint tests
  Unit/                                  unit tests
```

## Security

- Never commit `.env`, keys, certificates, credentials or private documents. `.gitignore` covers them.
- From M2, `APP_KEY` and the compliance keys must match the existing application, because
  they decrypt stored data. They are supplied out of band, never through Git.
- Production runs with `APP_DEBUG=false`.
