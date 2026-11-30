# Phase 1 findings

Bugs and risks found while writing characterization tests. Each one was pinned by a test before being fixed; fixed ones are now marked `FIXED (finding #N)` in `backend/tests/Feature/Characterization`. Client-visible changes are in `docs/API_CHANGES.md`.

Severity: **High** = data loss, data corruption or a security hole. **Medium** = wrong behaviour users can hit. **Low** = inconsistency or clean-up.

| # | Severity | Area | Finding | Fix | Status |
|---|---|---|---|---|---|
| 1 | High | Leads | If Redis is unavailable, the lead is rolled back and the visitor gets an error. On hosting without Redis, **no share-back would ever save**. | Save the lead first; treat the analytics write as best-effort. | ✅ Fixed |
| 2 | High | Analytics | `analytics:process` reads the buffer then deletes it; taps arriving in between, or a failed DB write, are **lost for good**. | Claim the batch atomically (RENAME), delete only after a successful write; retry leftovers. | ✅ Fixed |
| 3 | High | Cards | A **company** setting its primary card clears the primary flag of the **individual user with the same id** (`Card::where('user_id', $company->id)`). | Scope the update to the company's own cards. | ✅ Fixed |
| 4 | High | Login | Store-review account `test@itap.qa` logs in with a password hard-coded in the source, bypassing the hash check. | Remove the bypass; give the reviewer account a normal password. | ✅ Fixed |
| 5 | High | Login | No limit on login attempts (the 5-try limiter in `LoginRequest` is never used). | Apply a per-email+IP limit. | ✅ Fixed |
| 6 | Medium | Public profile | BLOCKED cards are still shown (code checks `DEACTIVATED`, which doesn't exist). | Check the real statuses. | ✅ Fixed |
| 7 | Medium | Leads | Frozen or suspended cards still accept leads. | Reject leads for inactive cards (403). | ✅ Fixed |
| 8 | Medium | NFC | An unowned BLACKLISTED tag can be claimed again by anyone. | Refuse to claim BLACKLISTED/LOST tags. | ✅ Fixed |
| 9 | Medium | Cards | Deleting a card renumbers the owner's other cards, so printed QR links `/{card_number}/{slug}` can point at the wrong card or nothing. | Keep card numbers stable; never reuse. | ✅ Fixed |
| 10 | Medium | Cards | Editing, setting primary or freezing someone else's (or a missing) card crashes with 500 instead of 404. No data leaks. | Return 404. | ✅ Fixed |
| 11 | Medium | Errors | Internal error text (incl. SQL) is sent to clients on card claim and virtual card creation. | Log internally; return a generic message. | ✅ Fixed |
| 12 | Medium | Leads | Unknown card id on the lead form returns 500 instead of 404. | Return 404. | ✅ Fixed |
| 13 | Low | OTP | The email OTP code is written to the application log in plain text. | Stop logging codes. | ✅ Fixed |
| 14 | Low | Analytics | Local/test visits are recorded as Egypt (hard-coded IP), and each visitor IP is looked up one by one with an outside service. | Skip private/local IPs; cache lookups for a day. | ✅ Fixed |
| 15 | Low | API shape | `/cards/me` returns a list for individuals but a single object for companies; `/cards/primary` returns a list. | Unify in the API clean-up (log in `API_CHANGES.md`). | Planned (API clean-up) |
| 16 | Low | Data | Nothing prevents two primary cards for one owner. | Enforce one primary per owner. | Planned (API clean-up) |

## Hosting implications (MilesWeb)

- **Redis is required** today (analytics buffer, findings 1 and 2). Most cPanel shared plans don't include it. Options: a plan with Redis, or switch the buffer to the database (simple, fine at current volume: ~11k visits total).
- **Scheduler runs every 30 seconds** (`analytics:process`), plus hourly/15-minute lead summaries. cPanel cron runs at most every minute; Laravel can cover the 30-second step within one cron run.
- **PHP 8.4** required by the locked dependencies.
- **MariaDB:** the production export loads cleanly into MariaDB 10.11 (the usual cPanel database).

## Coverage so far

| Area | Status |
|---|---|
| Login / logout | ✅ |
| Public profiles (slug, card number, NFC tag) | ✅ |
| Lead form and interaction tracking | ✅ |
| Analytics buffer job | ✅ |
| Card management, claim, delete | ✅ |
| Registration, OTP, Google/Apple sign-in, password reset | next |
| Profile links, leads dashboard, profile and notifications | to do |
| Company dashboard | to do |
| Super admin, orders, products | to do |
| AI features, Wallet passes | to do |
