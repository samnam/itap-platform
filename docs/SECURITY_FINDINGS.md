# Security findings (original backend)

Found while importing `Ali-exe/itap-backend` (commit `b5fde52`) on 2026-11-30.

## 1. Web shell committed in the repository: URGENT

- **File:** `configs.php` at the repository root (19.7 KB). Footer: `L1L``XPL0IT v3.6`, a known public web shell.
- **What it does:** no password. Over plain HTTP GET/POST it lists, reads, writes, uploads, renames and deletes files, and runs shell commands (`system`, `shell_exec`, `proc_open`, `popen`).
- **Introduced in:** the latest commit (`b5fde52`, 2026-08-29, "feat: enhance SuperAdminController with endpoints for creating random leads and fake analytics"). The shallow clone doesn't show whether it existed earlier.
- **Not imported** into `itap-platform`. We did not call it on the live server: testing it would mean using the backdoor.

### What the server owner should do now

1. Check whether `configs.php` (or other unknown `.php` files) exists anywhere under the web server's document roots on the production server, and whether it's reachable over HTTP.
2. Search web server access logs for requests to `configs.php` (and any `?a=`/`?act=` requests) to see if and when it was used.
3. Treat the server as compromised if it was reachable: rotate **every** secret it holds (APP_KEY, database password, Firebase service account, Apple/Google sign-in keys, OpenAI or other AI keys, SMTP, Wallet pass certificates), revoke all Sanctum tokens, and check for other shells or cron jobs.
4. Find out how it got into the repository (e.g. committing from the server's working directory).

## 2. Plain-text demo credentials in the repository

`demo_accounts.md` lists demo logins with passwords. Not imported. Change those passwords if they are real accounts.

## 3. Customer uploads committed to the repository

`storage/app/public/` (user avatars, employee photos, company documents and videos) is committed. That is customer personal data in Git history. Not imported. Consider removing it from the original repository's history.

## 4. API issues already noted

- Admin lists return users' push tokens (`fcm_token`) and full user rows.
- Test-data generators in production: `POST /api/admin/analytics/fake`, `/api/admin/leads/random`, `/api/admin/nfc-tags/fake-claimed`, and NFC tags with `batch = FAKE`.
- Laravel debug tool routes (`_ignition/*`) are registered; they return 404 in production (debug off), which is correct. Keep `APP_DEBUG=false`.
- Laravel 10 has been out of security support since February 2025.
