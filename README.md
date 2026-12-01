# Dado Final WST — RSVP Finance API

A Laravel REST API for organising RSVP events and keeping track of their money.
Each event owns its guest list, expenses, and contributions, so organisers can see
their budget, what they have spent, and what they have collected in one place.

## Features

- JWT authentication with refresh and logout revocation
- Role and token-ability based authorization (admin, organizer, staff, viewer)
- Versioned REST API under `/api/v1`
- Guests with RSVP status, party size, and response timestamps
- Expenses by category and contributions by payment method
- Per-event finance summary: budget, total expenses, total contributions, balance
- Validation, filtering, sorting, pagination, and optional includes
- Consistent JSON success and error envelopes
- Scribe-generated HTML, Postman, and OpenAPI documentation
- 80 PHPUnit tests

## Domain

| Resource | Purpose |
| --- | --- |
| Events | An RSVP event with a date, venue, status, and budget |
| Guests | Invitees and their RSVP status |
| Expenses | Money spent on an event, grouped by category |
| Contributions | Money collected from guests or sponsors |
| Users | Organisers, staff, and administrators |

## Roles

| Role | Access |
| --- | --- |
| Admin | Everything, including user management and any event |
| Organizer | Create events and manage their own event, guests, and finances |
| Staff | Read events and manage guests, expenses, and contributions for any event |
| Viewer | Read-only access; the default for new registrations |

## API documentation

Start the server and open <http://localhost:8000/docs>. The generated files also
live in `public/docs/`:

- `index.html` — browsable HTML documentation
- `openapi.yaml` — OpenAPI 3.0 specification
- `collection.json` — Postman collection

Regenerate after changing routes or request rules:

```sh
php artisan scribe:generate
```

## Authentication

```sh
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

Send the returned token on protected requests:

```sh
curl http://localhost:8000/api/v1/events \
  -H "Authorization: Bearer <token>"
```

Tokens last 60 minutes by default. `POST /auth/refresh` revokes the old token and
returns a new one; `POST /auth/logout` revokes the current token.

## Endpoints

| Method | URI | Ability |
| --- | --- | --- |
| GET | `/api/v1/ping` | public |
| POST | `/api/v1/auth/register` | public |
| POST | `/api/v1/auth/login` | public |
| GET | `/api/v1/auth/me` | authenticated |
| POST | `/api/v1/auth/refresh` | authenticated |
| POST | `/api/v1/auth/logout` | authenticated |
| GET | `/api/v1/events` | `events:read` |
| GET | `/api/v1/events/{event}` | `events:read` |
| POST | `/api/v1/events` | `events:create` |
| PUT/PATCH | `/api/v1/events/{event}` | `events:update` |
| DELETE | `/api/v1/events/{event}` | `events:delete` |
| GET | `/api/v1/events/{event}/guests` | `events:read` |
| POST | `/api/v1/events/{event}/guests` | `guests:manage` |
| PUT/PATCH | `/api/v1/events/{event}/guests/{guest}` | `guests:manage` |
| DELETE | `/api/v1/events/{event}/guests/{guest}` | `guests:manage` |
| GET | `/api/v1/events/{event}/expenses` | `events:read` |
| POST | `/api/v1/events/{event}/expenses` | `expenses:manage` |
| PUT/PATCH | `/api/v1/events/{event}/expenses/{expense}` | `expenses:manage` |
| DELETE | `/api/v1/events/{event}/expenses/{expense}` | `expenses:manage` |
| GET | `/api/v1/events/{event}/contributions` | `events:read` |
| POST | `/api/v1/events/{event}/contributions` | `contributions:manage` |
| PUT/PATCH | `/api/v1/events/{event}/contributions/{contribution}` | `contributions:manage` |
| DELETE | `/api/v1/events/{event}/contributions/{contribution}` | `contributions:manage` |
| GET | `/api/v1/users/{user}/events` | `events:read` |
| GET | `/api/v1/users/{user}/events/{event}` | `events:read` |
| GET/POST | `/api/v1/users` | `users:manage` |
| GET | `/api/v1/users/{user}` | `users:manage` |
| PUT/PATCH | `/api/v1/users/{user}` | `users:manage` |
| DELETE | `/api/v1/users/{user}` | `users:manage` |

### Query parameters

- `filter[name]`, `filter[location]`, `filter[status]`, `filter[min_budget]`,
  `filter[max_budget]`, `filter[starts_after]`, `filter[starts_before]`,
  `filter[upcoming]` on event collections.
- `sort=name,-starts_at,budget` — prefix a column with `-` for descending order.
- `include=guests,expenses,contributions,finance` on event endpoints.
- `filter[role]` and `filter[search]` on the users collection.
- Paginated collections return `current_page`, `per_page`, `last_page`, and `total`
  in `meta`.

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The API is served from `http://localhost:8000/api/v1`.

Seeded accounts all use the password `password`:

| Email | Role |
| --- | --- |
| `admin@example.com` | admin |
| `staff@example.com` | staff |
| `test@example.com` | organizer |

## Testing

```sh
php artisan test
```

## Project map

See [`docs/PROJECT_MAP.md`](docs/PROJECT_MAP.md) for the 27-step build map and a
guide to where authentication, authorization, and finance logic live.
