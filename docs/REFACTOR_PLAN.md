# Backend refactor plan

Decision (2026-11-30): refactor the original backend (`Ali-exe/itap-backend`) rather than finish the clean-room rewrite. The rewrite is kept on branch `prototype/new-backend` for reuse (contract-test helper, company tenant checks, analytics queries).

The original developer confirmed the mobile app can be updated, so API changes are allowed. Every change that affects a client is logged in `docs/API_CHANGES.md`.

Method: `.claude/skills/legacy-code` (cover, then modify) and `refactoring` (small steps, tests after each).

## Phases

1. **Baseline** ✅ Original code imported into `backend/` minus the web shell, demo credentials and customer uploads. Boots locally: Laravel 10.49.1, 202 routes.
2. **Safety net.** Local MySQL loaded with the production export (never committed). HTTP characterization tests pinning current responses, in priority order: login/auth and OTP, public profile and card lookup (`/api/{slug}`, `/api/tag/{id}`, `/api/{card}/{slug}`), lead capture and analytics tracking, cards, company dashboard, super admin, orders, AI, wallet pass.
3. **Security fixes** (each with a test): remove test-data generators, stop leaking push tokens and private fields, rate-limit auth/OTP/lead routes, authorization checks on every card/lead/company route, upload validation.
4. **Upgrade** Laravel 10 → 11 → 12 (→ 13), one major at a time, tests green after each. PHP 8.4.
5. **Clean-up** of the worst areas found in phase 2 (large controllers, duplicated logic), behaviour-preserving.
6. **Deploy to MilesWeb** staging (`api-staging.itap.qa`): needs PHP 8.4, MySQL 8, cron for the scheduler, queue worker (or `sync`), storage symlink. Import data, test with the apps, then cut over DNS.
7. **Dashboard revamp** (React) on top of the cleaned API.

## Needs from the original developer

- Production `.env` key **names** (not values) and which external services are live (Firebase, Apple/Google sign-in, AI provider, mail, Wallet).
- Answers on the security findings in `docs/SECURITY_FINDINGS.md`.
