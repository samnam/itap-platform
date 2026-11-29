# Backend status

Contract tests (`backend/tests/Feature`) compare every built endpoint against field shapes captured from the live `app.itap.qa` API (`backend/tests/Fixtures/contract`, names and types only). Run: `cd backend && php artisan test`.

## Built

| Endpoint | Contract-tested |
|---|---|
| `POST /api/login`, `POST /api/logout`, `GET /api/user` | yes (`/api/user`) |
| `GET /api/products` | yes |
| `GET /api/admin/statistics` | yes |
| `GET /api/admin/search` (individuals, companies, employees, review), `GET /api/admin/search/counts` | yes |
| `GET /api/admin/orders`, `GET /api/admin/orders-stats`, `PUT /api/admin/orders/{id}/status` | yes |
| `GET /api/admin/nfc-tags` | yes |
| `GET /api/admin/notifications/history`, `POST /api/admin/notifications/send` | yes (history) |
| `POST /api/admin/users/bulk-delete`, `POST /api/admin/companies/bulk-delete` | behaviour |

## Changes vs legacy (intentional)

- `fcm_token` (push credential) is never returned; the key is kept with `null` so old apps don't break.
- Bulk delete can't remove super admins or the caller.
- Login is rate-limited (10 failures per email+IP, 5 min lockout).
- Test-data generators (`analytics/fake`, `leads/random`, `nfc-tags/fake-claimed`) are not ported.

## Assumptions to confirm with the original developer

1. **Revenue** on `/admin/statistics`: legacy shows 143,594 with 6 orders (~500 total). New = sum of completed orders.
2. **`review` count** in `/admin/search/counts`: assumed = companies not yet verified.
3. **Login `account_type`**: assumed = user role (`super_admin`, `company`, `employee`, `individual`). `/api/user` returns the stored `account_type`.
4. **Notification send payload**: assumed `{title, body, user_ids[] | all}`.
5. **Push delivery (FCM)**: notifications are stored; sending to devices needs the Firebase service-account key.

## Next

- Admin: user detail/edit (`/admin/users/{id}`, `/full`, profile image, cards), companies create/logo, employees bulk create, products/variants CRUD.
- Company dashboard: profile, employees, departments (import/export), locations, services, media, business hours, branding, QR config, NFC tags, leads notifications, analytics.
- Cards and public profile: `/cards/*`, `/profile/*`, lead capture, analytics tracking.
- Mobile-only endpoints: waiting on the route list.
- Data migration script from the legacy database export.
