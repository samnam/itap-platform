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
| 16 | Low | Data | Nothing prevents two primary cards for one owner (2 accounts affected in the production snapshot, one with 6). | Making a card primary clears the owner's others. Existing duplicates: `itap:fix-duplicate-primary-cards` (see Production actions). | ✅ Fixed |
| 17 | High | Password reset | Fixed code `999999` reset the review account's password (anyone could take it over); registering `test@itap.qa` deleted the existing review account. | No fixed code for resets; review shortcuts only when configured (`REVIEW_ACCOUNT_EMAIL`/`_OTP`). | ✅ Fixed |
| 18 | High | OTP | Unlimited wrong-code attempts per account on verify and reset (6 digits, 15 min). | 5 wrong tries per account, then code cancelled + 429; route limits. | ✅ Fixed |
| 19 | Medium | Password reset | `forgot-password` unthrottled (inbox flooding). | 5/min per IP. | ✅ Fixed |
| 20 | Medium | Password reset | Existing sessions stay signed in after a reset. | Revoke all tokens on reset. | ✅ Fixed |
| 21 | Medium | Registration | Re-registering an **unverified** email replaces its password and returns a login token (account squatting/takeover before verification). | Don't overwrite; resend code instead. Needs the live app's sign-up flow confirmed first. | ⏳ Waiting on app developer |
| 22 | Low | Registration | Response says "New verification code sent" but none is sent; registration itself sends no code (the app must call `/resend-otp`). | Confirm app flow, then align. | ⏳ Waiting on app developer |
| 23 | Low | OTP | Codes generated with `rand()` (not cryptographically secure). | `random_int()`. | ✅ Fixed |
| 24 | Medium | Apple sign-in | First Apple sign-in without an email crashed (500). | Clear 422 asking to allow email sharing. | ✅ Fixed |
| 25 | Low | Google sign-in | Middle names were saved as an empty string. | Use the shared name parser (as Apple). | ✅ Fixed |
| 26 | High | Profile links | Link edit checks compared user ids with company ids: user #N could edit links on company #N's employee cards, and company #N on user #N's cards. | One rule (`Card::isManageableBy`): owner, owning company, or that company's admins. | ✅ Fixed |
| 27 | **Critical** | Company routes | No company check on `/api/company/*`; many endpoints used the signed-in account's id as the company id, so user #N could read company #N's analytics/stats and write its services, certifications, hours and settings (companies 1-13 all share ids with real users). | `company` middleware on the whole group (company account or company admin only); endpoints use the resolved company. | ✅ Fixed |
| 28 | Medium | Profile links | Any value accepted as a link, incl. `javascript:`/`data:` URLs shown as buttons on public profiles. | Refuse script-carrying schemes; deep links (`whatsapp:`, `tel:`) still allowed. | ✅ Fixed |
| 29 | Low | Dead code | `GET /api/company/analytics` pointed at a missing method (always 500); `CompanyController::updateEmployeeData` is unrouted. | Route removed; dead method to clean up later. | ✅ Route removed |
| 30 | **Critical** | Leads | `GET /api/cards/{cardId}/leads` returned any card's leads to any signed-in user; card ids are shown on every public profile, so anyone could download anyone's contacts. | Only the card's owner, company or company admins (404 otherwise). | ✅ Fixed |
| 31 | High | Leads | Leads list, manual add, edit, delete and export looked up cards by `user_id = signed-in id`, so company #N got user #N's leads. | Account-type aware card ownership. | ✅ Fixed |
| 32 | Medium | Company leads | Company leads list and transfer read a non-existent `users.company_id`: company admins were always refused. | Use the company resolved by the `company` middleware. | ✅ Fixed |
| 33 | Medium | Exports | Visitor-typed lead text exported raw: line breaks injected vCard fields; `=`/`+`/`-`/`@` became Excel formulas. | vCard escaping; apostrophe prefix in Excel. | ✅ Fixed |
| 34 | High | Account isolation | More `user_id = signed-in id` lookups reachable by company logins: company #N got user #N's **orders** (address, phone), **statistics**, **Wallet pass**, could change user #N's **review-tag redirect** (send their customers to any URL), run **AI jobs** on their cards, and overwrite their **device metadata**. | `Card::ownedBy()` for statistics/Wallet; new `individual` middleware on orders, AI, review and metadata routes. | ✅ Fixed |
| 35 | Medium | Card analytics | `POST /api/cards/{id}/stats` and `GET /api/cards/{id}/locations` returned any card's taps and visitor cities to any signed-in user. | Same rule as leads (`isManageableBy`), 404 otherwise. | ✅ Fixed |
| 36 | High | Orders | Public checkout had no quantity cap or rate limit; orders reserve stock with no payment, so stock could be drained with fake orders. | Max 10 per order; 5 orders/min per IP. | ✅ Fixed |
| 37 | Medium | Orders | Customers could change the quantity of shipped/completed orders (creating cards with no payment) and cancel shipped orders (restoring stock that had left). | Changes only while pending; cancel only pending/processing (409 otherwise). | ✅ Fixed |
| 38 | High | Orders | **Guest checkout always failed** for people without an account (`orders.user_id` NOT NULL). Deleting an account also deleted its orders. | Migration: `user_id` nullable, `ON DELETE SET NULL`. | ✅ Fixed |
| 39 | Medium | Orders | Internal errors sent to customers; cancelling someone else's order gave 500 with the raw error. | Generic messages, 404. | ✅ Fixed |
| 40 | **Critical** | Super admin | `CheckSuperAdmin` used `! $user->type == 'super_admin'` (negates the type, then compares), so **every signed-in individual user passed as super admin**: list/delete all users, edit orders and products, push notifications to everyone, create fake data. | Exact check: a `User` with `type === 'super_admin'`. | ✅ Fixed |
| 41 | Medium | Company locations | Location update saved the raw request, and `company_id` is fillable: a company could move its location onto another company's page. | Save validated fields only. | ✅ Fixed |
| 42 | Medium | Super admin | Bulk delete could remove other super admins or yourself. | Super admins skipped (reported as failures); max 500 ids. | ✅ Fixed |
| 43 | Medium | Super admin | Fake-data generators (`leads/random`, `analytics/fake`, `nfc-tags/fake-claimed`) live in production write made-up data into real accounts (FAKE-batch tags exist in the data). | Off unless `ALLOW_DEMO_DATA=true`. Existing fake rows: clean up during migration. | ✅ Fixed |
| 44 | Medium | Privacy | Users' push tokens (`fcm_token`) were returned in admin lists, login and profile responses. | Hidden from all responses. | ✅ Fixed |
| 45 | Medium | Uploads | Profile photo upload had no type check and company media checked only the uploader-chosen extension, so any content (incl. scripts, script-carrying SVG) could be stored and served from public storage. Checked: `store()` names files by detected type, so a PHP file is saved without a `.php` extension. Not code execution, but unsafe hosting. | Global `RejectExecutableUploads` middleware (name + detected content); real image checks; `public/.htaccess` refuses scripts under `/storage` and serves SVG with a no-script policy. | ✅ Fixed |
| 46 | Low | Hosting | No `public/.htaccess` in the repo (Apache/cPanel needs it to route requests to Laravel). | Added, with the storage protections. | ✅ Fixed |
| 47 | Low | Abuse limits | Public QR generator and the web account-deletion request had no rate limits; the deletion page echoed the email unescaped. | 30/min for QR, 3 per 10 min for deletion requests; escaped. | ✅ Fixed |
| 48 | **Critical (live)** | Passwords | Employee imports, the add-employee form, super-admin employee creation and setup commands used fixed passwords (`12345678` / `123456789`). In the production data **414 accounts still use one: 386 employees, 17 individuals, 10 of 13 company accounts, 1 review account.** Emails are on public profiles, so these accounts can be signed into by anyone. | No default passwords anywhere (random; owners use "Forgot password"). **Run `php artisan itap:expire-default-passwords` on production** (see deployment notes). | ✅ Code fixed · ⚠️ Production action needed |
| 49 | **Critical** | Employees | A company could add **any existing customer** as an employee by email (their account was silently converted), then set their password and email: full takeover of any account by any company admin. | Companies can't set employee passwords or change their email (422); employees manage their own login. | ✅ Fixed |
| 50 | Medium | Employee import | Imported `department_id` wasn't checked against the importing company. | Only the company's own departments. | ✅ Fixed |
| 51 | High | Employees | Removing an employee deleted their whole user account, so a company could add any customer by email and then wipe their account, cards and leads. | Accounts with their own cards are only unlinked (company cards removed, type back to individual); company-created accounts are deleted as before. | ✅ Fixed |
| 52 | Medium | Company NFC | Issuing an employee card accepted any in-stock tag (iTap's unsold stock or another company's tags); assigning accepted any user and blacklisted tags. | Only the company's own tags, only its employees, never blacklisted/lost/suspended tags. | ✅ Fixed |
| 53 | High | AI costs | Paid AI video generation (billed per second) had no limits: unlimited requests per user, several at once per card. Image-reading AI calls were unthrottled. | One animation in progress per card (409); `AI_ANIMATIONS_PER_DAY` per user (default 3, 429); image reading 20/hour per user. | ✅ Fixed |
| 54 | Medium | Company secrets | Every employee's `GET /api/user` included the company's Google Business API key and lead-email unsubscribe token (via company settings). | Hidden from all responses; settings show `google_business_api_key_set`; saving without the key keeps it. | ✅ Fixed |
| 55 | Low | Wallet passes | The `.p12` certificate password was passed on the OpenSSL command line (visible in process lists). | Passed via an environment variable (`-passin env:`). | ✅ Fixed |
| 56 | High | Public pages (XSS) | Profile slugs were built from raw names, and the NFC landing page wrote the redirect URL (containing the slug) into JavaScript unescaped: a name like `Eve";alert(1);//` ran script for everyone tapping that card. No current slug contains such characters (3 contain spaces). | Landing page uses JSON escaping; new slugs (registration, profile edit, social sign-up) keep only letters and digits (Arabic included). Existing slugs unchanged. | ✅ Fixed |
| 57 | Low | CORS | Production CORS allowed a plain-HTTP IP address and localhost origins. | `CORS_ALLOWED_ORIGINS` setting; defaults to the https iTap domains; localhost only when `APP_ENV=local`. | ✅ Fixed |
| 58 | Medium | Company analytics | `GET /api/company/analytics/activity` always returned 500 (an undefined variable in code that inflated numbers for one demo account: taps ×0.4, leads ×3). | Demo-scaling code removed; chart returns real numbers. Found during phase 2. | ✅ Fixed |
| 59 | Low | Company employees | `PUT /api/company/employees/{id}/status` ignored the role (validated `roles`, stored nothing). | Accepts `role` (`admin`, `employee`, `manager`, `subscriber`); `roles` still accepted. | ✅ Fixed |
| 60 | Low | Super admin | `GET /api/admin/cards` returned `data: {}` (query never run). | Paginated list (`per_page`, max 100). | ✅ Fixed |
| 61 | Low | Review account | The `review-claimed-url` rate limiter was commented out; Laravel 10 silently used 60/min, Laravel 11 fails with 500. | Limiter defined again (3 per 30 minutes). | ✅ Fixed |
| 62 | High | Company account | `PUT /api/company/profile/info` let any company **admin employee** change the company owner's sign-in email (then reset the password by email: account takeover), with no current password. Password changes crashed (missing import), so they never worked. | Email/password changes only by the company account itself, with `current_password`; password change works. | ✅ Fixed |
| 63 | Low | Super admin | Notification history used a MySQL-only setting and failed (500) on MariaDB, which MilesWeb may use. | Uses the right setting for MySQL or MariaDB. | ✅ Fixed |

## Production actions (outside the code)

1. **Default passwords (finding 48):** after deploying, run `php artisan itap:expire-default-passwords --dry-run` (counts only), agree a time and tell companies their staff will need "Forgot password", then run `php artisan itap:expire-default-passwords`. Until then, those 414 accounts can be signed into with a known password.
2. **Web shell:** see `docs/SECURITY_FINDINGS.md`.
3. Settings to set on the server: `REVIEW_ACCOUNT_EMAIL`, `REVIEW_ACCOUNT_OTP` (store review), `ALLOW_DEMO_DATA=false`, `AI_ANIMATIONS_PER_DAY` (default 3), `CORS_ALLOWED_ORIGINS` (add the staging dashboard domain on staging).
- Run `php artisan itap:fix-duplicate-primary-cards --dry-run`, check the list with the app developer (it decides which card an NFC tap opens), then run it without `--dry-run`. Snapshot: 6 cards on 2 accounts.

## Hosting implications (MilesWeb)

- **Redis is required** today (analytics buffer, findings 1 and 2). Most cPanel shared plans don't include it. Options: a plan with Redis, or switch the buffer to the database (simple, fine at current volume: ~11k visits total).
- **Scheduler runs every 30 seconds** (`analytics:process`), plus hourly/15-minute lead summaries. cPanel cron runs at most every minute; Laravel can cover the 30-second step within one cron run.
- **PHP 8.4** required by the locked dependencies.
- **MariaDB:** the production export loads cleanly into MariaDB 10.11 (the usual cPanel database).
- **Wallet passes** need the `openssl` command-line tool and PHP `proc_open` (some shared hosts disable it), plus the Apple certificates stored outside the web root.
- **AI video** runs as a queued job (`queue:work --timeout=660`): needs a long-running worker, or cron-driven `queue:work --stop-when-empty`.
- **Apache:** `public/.htaccess` is now in the repo (needed on cPanel); point the domain's document root at `backend/public`.

## Coverage (phase 1 complete)

| Area | Status |
|---|---|
| Login / logout, registration, OTP, password reset | ✅ |
| Google / Apple sign-in | ✅ |
| Public profiles (slug, card number, NFC tag, SEO landing page), public company profile | ✅ |
| Lead form, interaction tracking, analytics buffer job | ✅ |
| Cards, NFC claim, card analytics, Wallet pass | ✅ |
| Profile, profile links, notifications, account deletion (app and web) | ✅ |
| Leads dashboard and exports | ✅ |
| Company dashboard: access, employees, import, departments, locations, services, media, settings, NFC tags, analytics | ✅ |
| Super admin: access, bulk delete, demo-data tools, push tokens | ✅ (internals reviewed for access and data exposure; deeper behaviour tests during the API clean-up) |
| Orders and products | ✅ |
| AI features | ✅ (cost limits; provider calls not exercised in tests) |
| Uploads, CORS, QR proxy, global settings | ✅ |

Not covered by automated tests: calls to outside services (Google/Apple token checks are faked, Gemini/Veo AI, Firebase push, mail delivery, Apple Wallet signing), and Apache-level rules in `public/.htaccess`.

Left for the API clean-up: link-types admin saves the raw request (admin-only); `CompanyController::updateEmployeeData` is dead code.
