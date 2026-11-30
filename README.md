# iTap Platform

Rebuild of the iTap dashboard and backend, to be hosted on MilesWeb (cPanel).

| Folder | What | Stack | Staging URL |
|---|---|---|---|
| `backend/` | The original iTap API, being refactored (see `docs/REFACTOR_PLAN.md`) | Laravel 12, PHP 8.3+, MySQL, Sanctum | `api-staging.itap.qa` |
| `dashboard/` | One app for the super-admin panel and the company dashboard (see `dashboard/README.md`) | React + TypeScript (Vite), React Query, Recharts, i18next (EN/AR) | `dashboard-staging.itap.qa` |
| `docs/` | API contract, decisions, cutover plan | | |

## Key decisions

- **Refactor the original backend** (not a rewrite). The rewrite prototype lives on branch `prototype/new-backend`.
- **API changes are allowed** (confirmed by the app developer) and logged in `docs/API_CHANGES.md`.
- **Security:** see `docs/SECURITY_FINDINGS.md` (a web shell was found in the original repository).
- **Staging first:** the live system at `admin.itap.qa` / `app.itap.qa` stays untouched until the new one has been verified side by side and data is migrated.
- **Design:** follows the iTap design system.

## Open items

- [x] Route list, database export and source code received from the original developer.
- [ ] Developer to act on `docs/SECURITY_FINDINGS.md`.
- [ ] Working cPanel API token for the soudagency MilesWeb account, for deployment.
