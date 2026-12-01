# Appendix A: Where Each File Is Finished

This appendix maps the 27 build steps to the code that fulfils them.

## Build steps

| Step | Commit | Main files |
| --- | --- | --- |
| 1. Git Initialization | `chore: initialize repository for RSVP finance API` | `.gitignore`, `.gitattributes`, `.editorconfig`, `README.md` |
| 2. Laravel Installation | `feat: install Laravel 13 application skeleton` | `artisan`, `bootstrap/app.php`, `config/`, `composer.json` |
| 3. `php artisan install:api` | `feat: scaffold API installation with Sanctum support` | `routes/api.php`, `app/Models/User.php`, base migrations |
| 4. Git Commit to Main | `ci: run the test suite on main` | `.github/workflows/tests.yml` |
| 5. API Response | `feat: return a consistent JSON envelope from the API` | `app/Http/Responses/ApiResponse.php` |
| 6. Designing the URL | `feat: design RESTful URLs for RSVP events` | `app/Models/Event.php`, `app/Http/Controllers/Api/EventController.php` |
| 7. Version Your API | `feat: version the API under v1` | `config/api.php`, `routes/api.php` |
| 8. Authentication with JWT | `feat: authenticate API clients with JWT` | `app/Auth/*`, `app/Http/Controllers/Api/AuthController.php`, `config/jwt.php` |
| 9. Designing Response Payloads | `feat: design stable API response payloads` | `app/Http/Resources/*` |
| 10. Conditionally Omitting and Including Data | `feat: include or omit response fields by context` | `EventResource`, `UserResource` |
| 11. Optional Parameters | `feat: load optional event data through includes` | `app/Http/Queries/EventIncludes.php`, finance models |
| 12. Writing Filters | `feat: filter event listings with validated query parameters` | `app/Http/Queries/EventFilter.php` |
| 13. Nested Resources | `feat: expose nested guest, expense, and contribution resources` | `GuestController`, `ExpenseController`, `ContributionController` |
| 14. Sorting Data | `feat: sort collections with allow-listed columns` | `app/Http/Queries/SortQuery.php` |
| 15. POST Requests | `feat: create events, guests, expenses, and contributions` | `app/Http/Requests/Store*Request.php` |
| 16. DELETE Requests | `feat: delete events and nested finance records` | `destroy()` methods and FK cascades |
| 17. PUT Requests | `feat: replace resources with PUT requests` | `app/Http/Requests/Update*Request.php` |
| 18. PATCH Requests | `feat: update resources with PATCH requests` | PATCH routes and partial rules |
| 19. Policies | `refactor: authorize records with policies` | `app/Policies/*` |
| 20. Token Abilities | `feat: control route access with token abilities` | `app/Enums/TokenAbility.php`, `CheckTokenAbility` |
| 21. Granular Permissions | `feat: apply granular role based permissions` | `app/Enums/UserRole.php`, ability routes |
| 22. Users Events Controller | `feat: expose a user's events through a nested controller` | `app/Http/Controllers/Api/UserEventController.php` |
| 23. Managing Users | `feat: manage user accounts as an administrator` | `UserController`, `UserPolicy`, user requests |
| 24. Principle of Least Privilege | `feat: enforce the principle of least privilege` | role defaults, self-delete and last-admin guards |
| 25. Handling Errors | `feat: return consistent JSON errors from the API` | `bootstrap/app.php`, `tests/Feature/ErrorHandlingTest.php` |
| 26. API Documentation with Scribe | `docs: generate API documentation with Scribe` | `config/scribe.php`, `public/docs/` |
| 27. Appendix | `docs: add project map appendix` | `README.md`, `docs/PROJECT_MAP.md` |

## Request flow

```
Route (routes/api.php)
  -> auth:jwt            JwtGuard verifies signature, expiry, and revocation
  -> abilities:...       CheckTokenAbility reads the token's abilities claim
  -> FormRequest         validates and normalises input
  -> Controller          calls the policy, then the model/query objects
  -> ApiResponse         wraps resources in the success envelope
```

Errors bypass the controller and are mapped in `bootstrap/app.php` to the same
envelope with a stable `code`, an HTTP status, and optional validation errors.

## Where authorization lives

| Concern | File |
| --- | --- |
| Token signature, issue, decode, revoke | `app/Auth/JwtService.php` |
| Request user resolution and abilities | `app/Auth/JwtGuard.php` |
| Required ability per route | `routes/api.php` + `app/Http/Middleware/CheckTokenAbility.php` |
| Role to ability mapping | `app/Enums/UserRole.php` |
| Record ownership | `app/Policies/*` |
| Role escalation and last-admin protection | `app/Http/Controllers/Api/UserController.php`, `UserPolicy` |

## Finance model

| Table | Relationship |
| --- | --- |
| `events` | belongs to an organiser; has many guests, expenses, contributions |
| `guests` | belongs to an event; RSVP status and party size |
| `expenses` | belongs to an event; records the user who entered it |
| `contributions` | belongs to an event; optionally linked to a guest |

The event finance summary is calculated from the loaded collections:

```
balance = budget - total expenses + total contributions
```

Request `GET /api/v1/events?include=finance` (or the show endpoint) to receive it.
