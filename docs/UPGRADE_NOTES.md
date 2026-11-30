# Laravel upgrade (phase 2)

Branch: `phase2/laravel-upgrade`, merged to `main` when the full test suite passes at each step.

## Decisions

- **One major version at a time:** 10 → 11 → 12, full suite green after each step.
- **Keep the Laravel 10 application structure** (`app/Http/Kernel.php`, `app/Console/Kernel.php`, service providers). Laravel 11 and 12 support it; moving to the slim `bootstrap/app.php` style is optional and not needed for the upgrade.
- **Dependencies resolved for PHP 8.3** (`config.platform.php = 8.3.0` in `composer.json`). The lock file then installs on PHP 8.3 and 8.4, whichever MilesWeb offers. The original lock needed PHP 8.4.
- **Local installs** use `--ignore-platform-req=ext-redis` only because this container's phpredis is older than production's; production installs need no flags.

## Laravel 11 changes that touched this app

| Area | Change | Action |
|---|---|---|
| Sanctum 3 → 4 | Config key `verify_csrf_token` renamed `validate_csrf_token` | Updated `config/sanctum.php` |
| Carbon 2 → 3 | `diffIn*()` returns signed floats | No `diffIn*` calls in the app |
| FCM channel 4 → 5, Firebase 5 → 6 | Package majors | Payload covered by `tests/Unit/PushNotificationPayloadTest.php` |
| Old `->change()` migrations | Need all column attributes in L11 | Not re-run: tests and fresh installs load `database/schema/mysql-schema.sql` |
| Named rate limiters | An undefined limiter now throws (L10 silently fell back to 60/min) | Defined `review-claimed-url` again (finding #61) |

## Status

- **Laravel 11:** done (11.57.2), merged to `main`.
- **Laravel 12:** done (12.74.0, PHPUnit 11.5, Sanctum 4.5, Carbon 3). 142 tests pass.
- **Redis optional:** analytics buffer is pluggable (`ANALYTICS_BUFFER=redis|database`), so MilesWeb plans without Redis work. Covered by `DatabaseAnalyticsBufferTest`.

## Laravel 12 changes that touched this app

| Area | Change | Action |
|---|---|---|
| `image` validation | SVG no longer counts as an image | Accepted: SVG logos could carry scripts. Logged in `API_CHANGES.md` |
| `HasUuids` (Card) | New ids are UUIDv7 (time-ordered) | None: ids stay valid UUIDs, existing ids unchanged |
| Local disk root | Default moved to `storage/app/private` | None: `config/filesystems.php` sets `storage/app` explicitly |
| PHPUnit 11 | Attributes instead of doc-comment annotations | Tests already use attributes |

Known advisory: `firebase/php-jwt` < 7 (CVE-2025-45769, low, disputed); v7 isn't allowed by `kreait/firebase-php` yet. Re-check when it is.
