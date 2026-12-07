# Cadence API

A small project and task tracker API in Laravel, written spec-first: `openapi.yaml` is the source
of truth, the docs page is rendered from it, and the contract tests check every response against
it. Bearer tokens, rate limits and documented error shapes.

![The docs page, rendered from openapi.yaml](docs/screenshots/01-docs.png)

## What it does

- **Tokens** — `POST /tokens` exchanges an email and password for a bearer token. Only a SHA-256
  hash is stored, the plain token is shown once, and tokens expire after 30 days by default.
- **Projects** — list (paginated, filterable by status), create, read, update, delete. Every query
  is scoped to the token's user.
- **Tasks** — nested under a project, with status and priority. Moving a task to `done` stamps
  `completed_at`; moving it back clears it.
- **Rate limits** — 60 requests a minute per token, 5 a minute per IP on token issuance, with
  `Retry-After` and `X-RateLimit-*` headers.
- **Errors as data** — 401, 404, 422 and 429 all have a documented schema, and the tests assert
  the bodies match it.
- **A docs page** at `/` built by reading `openapi.yaml` at request time, and the raw document at
  `/openapi.json`.

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Spec | OpenAPI 3.1, parsed with `symfony/yaml` |
| Auth | Custom bearer tokens, hashed at rest |
| Database | SQLite by default, MySQL/Postgres by changing `.env` |
| Tests | PHPUnit 12, 21 tests, 494 assertions |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> cadence-api && cd cadence-api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 for the docs page. The seeder creates one account:

```
email:    demo@cadence.test
password: password
```

```bash
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/v1/tokens \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@cadence.test","password":"password"}' | jq -r .token)

curl -s http://127.0.0.1:8000/api/v1/projects \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```

## How the spec drives the code

`tests/Support/SpecValidator.php` is a small OpenAPI checker: it resolves `$ref`s and checks the
status code, content type, required properties, types, enums, `additionalProperties: false` and
`maxLength`. It is not a full JSON Schema implementation, and that is deliberate: it is about 150
lines you can read in one sitting, with no dependency to keep updated.

Two test files use it:

- `SpecTest` fails if the app has a route the document does not describe, or the document
  describes a route the app does not answer, or a `$ref` does not resolve.
- `ContractTest` walks the whole surface (issue a token, create a project, patch it, add a task,
  complete it, delete both) and validates every response, plus the four documented error shapes.

So a change to a resource breaks a test until `openapi.yaml` is updated, and a change to the
document breaks a test until the code catches up.

## Tests

```bash
php artisan test
```

| File | Covers |
| --- | --- |
| `SpecTest` | Document shape, routes vs paths in both directions, `$ref` resolution, response descriptions |
| `ContractTest` | Every documented operation round-tripped, plus 401, 404, 422 and 429 bodies |
| `AuthTest` | Token issue, wrong password, missing/unknown/expired token, per-user scoping |
| `RateLimitTest` | 60 a minute per token, 5 a minute on issuance, 429 headers |
| `TaskTest` | `completed_at` set and cleared, status filter, cross-user 404, cascade delete, `per_page` cap |

## Decisions worth arguing about

- **A hand-written validator, not a JSON Schema library.** A library would be more complete and
  would also validate things this API never emits. The point is to prove the responses match, and
  to keep the test suite dependency-light.
- **Tokens hashed at rest.** A stolen database should not hand over working tokens. The cost is
  that a token cannot be looked up or re-displayed, only reissued.
- **Rate limits keyed by the token, not the user.** Two integrations on one account then get
  their own budget, and the limiter does not depend on middleware order.
- **No Sanctum.** Sanctum would bring cookie sessions and SPA helpers this API does not need; the
  token table is 30 lines and its rules are explicit.
- **Pagination in Laravel's shape** (`data`, `links`, `meta`) rather than a custom envelope,
  because every Laravel developer already knows it.

## If this went to production

Add per-token scopes, move to MySQL or Postgres, put the docs behind a real viewer
(Scalar or Redoc) generated at build time, add ETags for conditional GETs, and publish the spec
as an artifact so clients can pin a version.

## License

MIT. See [LICENSE](LICENSE).
