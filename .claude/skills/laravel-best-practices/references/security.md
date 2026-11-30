# Security and authorization

Apply the sections touched by the task. This is Laravel-specific implementation
guidance, not a requirement to conduct an unrelated full security audit.

## Contents

- Identity, access, and tenancy
- Choose authentication facilities
- Input and injection
- CSRF, cookies, and webhooks
- Files and secrets
- Deployment exposure

## Identity, access, and tenancy

Authentication identifies the caller; authorization decides whether that caller may
perform an action on a resource. Guards/providers are not roles or permissions.
Use policies for model-oriented abilities and gates for appropriate non-model actions.
Frontend permission flags only control presentation; enforce permissions on the server.

Resolve records inside the permitted tenant/parent scope and apply policy checks.
Route binding, `exists` validation, a token ability, or an unguessable ID alone does
not establish record ownership. Test cross-tenant access and privilege-bearing fields.
Keep actor/tenant context explicit for commands, queued jobs, and long-lived workers.

Global scopes can support tenant filtering but are not the whole access-control
system: raw queries, administrative paths, unscoped lookups, and queued restoration
can bypass assumptions. Document deliberate privileged paths and test them.

Policy discovery must work for custom feature namespaces. Keep deny behavior stable;
use concealment as 404 only when the application's contract calls for it. Do not
broaden superuser hooks or nullable guest access merely to make tests pass.

## Choose authentication facilities

| Need | Usual facility; preserve the existing solution |
| --- | --- |
| Browser sessions | Laravel session guard, existing starter kit/Fortify flow |
| First-party SPA session auth | Sanctum's stateful cookie flow when deployment permits it |
| Mobile/simple personal access tokens | Sanctum tokens |
| Application must act as OAuth2 server | Passport |
| Login using an external OAuth provider | Socialite |
| Registration/reset/verification/2FA backend endpoints | Fortify or existing starter kit |

These tools are not interchangeable. Inspect installed package versions and current
configuration; do not install duplicate authentication flows. For Sanctum SPA cookies,
verify domains/ports, session guard, CORS credentials, cookie settings, CSRF bootstrap,
and stateful middleware. Token capabilities do not replace record policies.

For manual session login, regenerate the session ID after successful authentication.
On logout, invalidate the session and regenerate the CSRF token. Use framework
credential checking; do not pre-hash the password supplied to `Auth::attempt`.
Throttle credential/reset/verification endpoints according to the threat and UX.

Use the password broker for reset flows and signed framework verification flows for
email confirmation. Validate trusted hosts and configured application URLs so links
cannot be minted for attacker-controlled hosts. Keep token lifetime/cleanup behavior
consistent with the installed version. Do not invent a reset-token scheme.

## Input and injection

- Only write authorized fields. Model mass-assignment allowlists do not replace
  validated mapping, and validation does not grant permission to set privileged values.
- Parameterize SQL values. SQL column/table names and sort directions need allowlists;
  placeholders do not bind identifiers. Never concatenate input into raw SQL.
- Shell/process arguments, remote URLs, storage paths, and redirect destinations each
  need context-specific validation; HTML escaping is not a general sanitizer.
- Escape untrusted output in Blade. Raw HTML and Markdown rendering require an explicit
  sanitization policy. HTML attributes, inline JavaScript, and URLs have distinct contexts.
- An outbound URL from a user can enable SSRF. Constrain permitted schemes/hosts and
  network destinations for URL-fetching features, including redirects and internal ranges.

## CSRF, cookies, and webhooks

Preserve CSRF protection for session-authenticated mutations; use `@csrf` in Blade
forms and the configured SPA token flow. Do not disable the whole middleware group
to fix a token/configuration error. New origin-checking options are version-specific.

A third-party webhook may require a narrowly scoped CSRF exception. Replace browser
CSRF assumptions with verification of the provider's actual signature over the
required payload, plus replay/idempotency handling. An excluded route is not an
authenticated route. Read provider/package documentation for signature details.

Keep secure/HTTP-only/SameSite cookie and proxy behavior compatible with deployment.
CORS is a browser access policy, not server authorization. Disabling encryption on a
cookie can expose tampering unless the application has an appropriate alternative.

## Files and secrets

Use private storage for private uploads and authorize download or temporary URL
generation. Validate file size/type/content; do not trust client names or extensions.
Do not publish executable/untrusted HTML/SVG on an application origin by default.
Use generated storage names and scoped paths; never accept arbitrary disk paths.

Passwords use framework hashing, not reversible encryption. Use encryption for data
that must be read back and protect decryption with authorization. Account for ciphertext
size and inability to query encrypted values normally. Key rotation needs a tested
compatibility/migration plan; do not regenerate an existing `APP_KEY` to fix setup.

Keep secrets in configuration-backed secret storage. Never commit plaintext `.env`,
log passwords/tokens, or return secrets through models/resources. Store operationally
useful correlation IDs without copying whole request/response bodies into logs.

## Deployment exposure

Serve the application's `public/` directory; keep debug output disabled in production.
Authorize diagnostics dashboards in every externally accessible environment, including
staging. A non-production environment name does not make public access safe.
Read [operations](operations.md) for configuration, logs, and worker lifecycle checks.

Sources: security, CSRF, requests, validation, Blade, filesystem, HTTP client, and
authentication package topics in [the source map](source-map.md).
