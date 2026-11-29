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

### Company dashboard (`/api/company/*`)

All queries are scoped to the caller's company. Reads: any company member. Changes: company owner, or employees with role `admin`/`manager`.

| Area | Endpoints |
|---|---|
| Profile | `PUT /profile/info`, public `GET /company/{slug}` |
| Employees | list, `/department`, create (login + primary card), `/{id}/info` read/update (`_method=PUT` supported), delete, `/slug/check` |
| Departments | list, create, update, delete, CSV `/import`, CSV `/export` |
| Locations | list, create, update, delete (one headquarters) |
| Services | list, create/update with image, delete, `/reorder` |
| Media | list grouped as photos/videos/documents, upload `files[]`, delete |
| Business hours | read, replace week |
| Settings | `/settings/branding` (logo, cover, colours, font, template), `/settings/qr-config` |
| NFC tags | list, show, `/assign`, `/{id}/unassign`, `/{id}/blacklist` |
| Lead notifications | read, update, `/resubscribe` (owners/admins) |
| Analytics | `/analytics/overview`, `/activity`, `/devices`, `/leads-heatmap`, `/top-employees` |

These are tested for behaviour, tenant isolation and roles (`CompanyAccessTest`, `CompanyApiTest`), but **not yet against real legacy responses**: the shapes come from how the current dashboard reads them. Capturing samples with a company account would close that gap.

## Changes vs legacy (intentional)

- `fcm_token` (push credential) is never returned; the key is kept with `null` so old apps don't break.
- Bulk delete can't remove super admins or the caller.
- Company changes are limited to owners/admins; regular employees get read-only access.
- Lead heatmap points are rounded to ~1 km so exact visitor locations aren't exposed.
- Deleting an employee returns their NFC tags to stock.
- Login is rate-limited (10 failures per email+IP, 5 min lockout).
- Test-data generators (`analytics/fake`, `leads/random`, `nfc-tags/fake-claimed`) are not ported.

## Assumptions to confirm with the original developer

1. **Revenue** on `/admin/statistics`: legacy shows 143,594 with 6 orders (~500 total). New = sum of completed orders.
2. **`review` count** in `/admin/search/counts`: assumed = companies not yet verified.
3. **Login `account_type`**: assumed = user role (`super_admin`, `company`, `employee`, `individual`). `/api/user` returns the stored `account_type`.
4. **Notification send payload**: assumed `{title, body, user_ids[] | all}`.
5. **Company response shapes** (media grouping, services fields, `analytic_map` items, leaderboard items, public `/company/{slug}`): inferred from the dashboard code.
6. **Who counts as company admin**: owner, or employee role `admin`/`manager`.
7. **Leaderboard score**: taps + 5 × leads, this month, refreshed hourly.
8. **Push delivery (FCM)**: notifications are stored; sending to devices needs the Firebase service-account key.

## Next

- Admin: user detail/edit (`/admin/users/{id}`, `/full`, profile image, cards), companies create/logo, employees bulk create, products/variants CRUD.
- Cards and public profile: `/cards/*`, `/profile/*`, lead capture, analytics tracking.
- Mobile-only endpoints: waiting on the route list.
- Data migration script from the legacy database export.
