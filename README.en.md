# Rutix

[Español](README.md)

Parcel delivery platform: customers, warehouse, couriers, payments and tracking. UI and code comments are in Spanish.

## Problem

Customers, warehouse staff, couriers and admins must share one package state, while the browser must never decide prices, payments, states or permissions.

## Features

- Server-side distance quoting, QR labels, status log, PIN-confirmed delivery.
- Seven roles, from customer to administrator.
- Courier records with private document storage and review; route with Google Maps navigation links.
- Stripe Checkout with signed webhook, manual collection, refund records, monthly summary.
- Gemini assistant limited to two read-only tools, with daily caps.
- Multi-company mode (experimental): one Postgres schema and user per company.

## Architecture

```mermaid
flowchart LR
  B[Browser] -->|HttpOnly cookie + CSRF| W[Next.js]
  W -->|proxies /api and /webhooks| A[Laravel API]
  A --> P[(PostgreSQL)]
  A -.optional.-> S[Stripe]
  A -.optional.-> L[LocationIQ]
  A -.optional.-> G[Gemini]
  A -.optional.-> C[SMTP]
```

## Stack

Laravel 13 (PHP 8.3), PostgreSQL 17, Next.js 16, React 19, TypeScript, Tailwind 4.

## Layout

`backend/` API and business rules · `frontend/` web UI · `docs/` screenshots and a Cloud Run service template (placeholders only).

## Install, configure, run

Requires PHP 8.3 (`pdo_pgsql`), Composer, Node 24 and PostgreSQL.

```bash
cd backend && composer install && cp .env.example .env && php artisan key:generate
# set DB_URL and DB_URL_DIRECTA in .env
php artisan migrate --database=pgsql_directa && php artisan db:seed
cd ../frontend && npm ci && cp .env.example .env.local
cd .. && ./iniciar.sh   # http://localhost:3000
```

Local-only demo accounts (password `password`): `administrador@demo.test`, `cliente@demo.test`, `repartidor@demo.test`, `bodeguista@demo.test`. External integrations are optional; without a LocationIQ key new shipments cannot be quoted.

## Tests

```bash
cd backend && php artisan test && vendor/bin/phpstan analyse --memory-limit=1G && vendor/bin/pint --test
cd frontend && npm run lint && npm run build && npm run tipos
```

Results for this copy (2026-12-30, local):

| Check | Result |
|---|---|
| PHPUnit on PostgreSQL 17 | 60/60 (570 assertions) |
| Pint, PHPStan, `composer audit` | Clean |
| Frontend lint, build, types | Pass |
| `npm audit --omit=dev` | 0 vulnerabilities |

No automated frontend tests. External services are not exercised.

## Security

HttpOnly session with CSRF protection; server-side authorization; price, state, payment and role never come from form input; signed and idempotent Stripe webhook; rate limiting; private courier documents.

## Demo

No public demo linked. Screenshots with fictitious data in [`docs/capturas/`](docs/capturas).

## Technical decisions

- Next.js proxies the API so the session cookie stays first-party (the entry proxy must overwrite `X-Forwarded-For`).
- No repository layer; Eloquent already plays that role.
- One Postgres user per company, so the database itself denies cross-company access.
- External services behind interfaces, so tests run without them.

The first PHP version was rewritten because of security flaws; its code is no longer in the current version, only in the history (`legado/` folder).

## Limitations

Demo OSRM routing server; Stripe call inside a DB transaction; no end-to-end suite; multi-company billing and subdomains pending; no CFDI (Mexican e-invoicing); real email delivery not verified.

## Status

| Component | Status |
|---|---|
| Core backend | Implemented and tested |
| Frontend | Implemented; builds, no automated tests |
| External integrations | Implemented; not verified in this copy |
| Multi-company | Experimental |
| Deployment of this copy | Pending |

Part of the development was AI-assisted.
