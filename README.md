# iTap Platform

Rebuild of the iTap dashboard and backend, to be hosted on MilesWeb (cPanel).

| Folder | What | Stack | Staging URL |
|---|---|---|---|
| `backend/` | REST API, drop-in compatible with the current `app.itap.qa` API | Laravel 13 (PHP 8.3+), MySQL, Sanctum | `api-staging.itap.qa` |
| `dashboard/` | One app for the super-admin panel and the company dashboard | React + TypeScript (Vite), React Query, Recharts, i18next (EN/AR) | `dashboard-staging.itap.qa` |
| `docs/` | API contract, decisions, cutover plan | | |

## Key decisions

- **API compatibility (option a):** existing iOS/Android app versions must keep working after cutover, so the new backend keeps every current path and response format. See `docs/API_CONTRACT.md`.
- **Staging first:** the live system at `admin.itap.qa` / `app.itap.qa` stays untouched until the new one has been verified side by side and data is migrated.
- **Design:** follows the iTap design system.

## Open items

- [ ] Full route list from the original developer (`php artisan route:list`), to cover mobile-app endpoints.
- [ ] Database export from the current backend, for migration.
- [ ] Working cPanel API token for the soudagency MilesWeb account, for deployment.
