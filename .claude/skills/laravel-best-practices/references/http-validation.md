# HTTP, validation, and API contracts

Read for endpoint work. Use [security](security.md) for authentication/authorization
and [data](data-persistence.md) for persistence. Keep each boundary explicit.

## Contents

- Trace the request
- Routing and middleware
- Form Requests and validation
- Authorization entry points
- Responses and errors
- Verify

## Trace the request

Identify route verb/path/name, middleware and guard, model binding, actor/policy,
input contract, use case, response shape/status, and side effects. Distinguish a
session-backed browser request from token APIs and stateful SPA APIs. Do not infer
the authentication model solely from a route filename.

Routes declare delivery behavior, not business workflows. Small closures returning
static views/responses are valid. Use controllers for substantive behavior. Resource
controllers suit CRUD; invokable controllers suit focused actions. Add only methods
actually exposed, and put specific routes before conflicting parameter/resource routes.

## Routing and middleware

- Use named routes consistently. Preserve externally used URLs/names unless changing
  them is requested. Limit exposed resource actions and verify verbs.
- Implicit model binding requires compatible type hints and route parameter names.
  Binding finds a record; it does not authorize it. Scope nested records to their
  parent where required and still apply policies/tenant checks.
- A missing bound model normally produces 404. Decide deliberately whether soft-deleted
  records can be bound, and authorize restoration/permanent deletion separately.
- Route groups carry middleware, prefixes, and names. Loading feature files must not
  accidentally remove `web` session/CSRF or API auth/throttling behavior.
- Configure middleware where the actual skeleton does. `withoutMiddleware()` removes
  route middleware, not global middleware. Order matters for sessions, auth, bindings,
  tenant selection, and URL defaults.
- Treat trusted proxies/hosts as deployment configuration. Untrusted forwarded headers
  can corrupt generated URLs, client IPs, and throttling keys.
- Signed URLs protect integrity/expiry of signed parameters. They are not a general
  substitute for authorization. Ignored query parameters remain attacker-controlled.

Inspect route registration and middleware after changes. Do not replace an existing
routing callback with an API that disables default routing unless intentional.

## Form Requests and validation

Prefer a Form Request when validation/authorization is nontrivial or reused. A small
existing controller validation call can stay. `authorize()` evaluates access;
`rules()` defines input shape. Denial and malformed input have different semantics.
Do not add a second contradictory permission check or assume validation grants access.

Use preparation hooks for deterministic normalization, not database writes or external
calls. Side effects before validation can run for invalid/precognitive requests.

Select validated writable fields, not `$request->all()`. Validation and mass-assignment
protection are separate. If a request contains fields for multiple models or a command,
map only relevant fields into each write. Derive tenant/owner IDs, approved prices,
administrative flags, and workflow status from trusted server state.

For nested data, validate allowed array keys as well as each used field. Merely
validating an outer array can retain unintended inner keys in validated output.
Define missing/null/empty semantics using rules such as `required`, `sometimes`,
`nullable`, and exclusion rules as appropriate; do not use them interchangeably.

| Input concern | Check |
| --- | --- |
| Unique/update | Ignore only the trusted bound model/system ID; never user-supplied values in `ignore()` |
| Foreign ID | Validate existence in the allowed tenant/ownership scope and authorize the relationship |
| Database uniqueness | Pair validation with a unique constraint when correctness depends on it |
| File | Enforce size and content/MIME rules; extension alone is insufficient |
| Date | Validate before parsing; specify timezone/date-only semantics |
| Boolean/number | Validate before conversion; conversion helpers are not validation |
| Optional PATCH field | Preserve omitted fields; distinguish explicit null from absence |
| Nested collection | Bound length and validate item keys/types, including duplicates where meaningful |
| Sort/filter | Allowlist columns, operators, direction, and supported filter names |

Custom rule objects should encapsulate reusable validation. Business invariants that
must hold for CLI/jobs belong in reusable application logic as well; recheck mutable
state in the transaction when races matter. Validation queries alone cannot close
concurrency windows. Avoid assuming version-specific strict validation rules exist.

## Authorization entry points

Use `Gate::authorize` or the project's supported policy mechanism. `$this->authorize`
requires the appropriate trait/base-controller support; modern application controllers
may omit it. Inspect inheritance before copying helper calls. HTTP authorization can
live in Form Requests, middleware, or controllers; select one clear primary enforcement
point and preserve reusable use-case authorization described in [architecture](architecture.md).

## Responses and errors

Follow the existing API contract before changing wrapping, pagination, field casing,
date precision, error envelopes, or status codes. Typical meanings, where applicable:

| Status | Meaning |
| --- | --- |
| 200 | Successful response with content |
| 201 | Resource created |
| 202 | Accepted for asynchronous work, not proof of completion |
| 204 | Success without a response body |
| 401 | Authentication required/invalid credentials for a JSON API |
| 403 | Authenticated request lacks permission, or signature/security check denies it |
| 404 | Resource absent or intentionally concealed by policy |
| 409 | Conflict with current state when the API defines this contract |
| 422 | JSON validation failure under Laravel's normal validation handling |
| 429 | Throttled request |

Browser validation commonly redirects with errors/old input; browser auth commonly
redirects to login. Do not force JSON conventions on browser flows or wrap failures
in a successful status. Use normal exception rendering unless a specified contract
requires custom mapping. Do not expose internal exceptions, bindings, or secrets.

API Resources own explicit external shape. Load needed relations in the query layer
and use conditional relation inclusion such as `whenLoaded` to avoid hidden N+1
queries. Hiding a field on a model is useful but does not define the entire API
contract. Pagination envelopes have their own wrapping behavior; verify actual output.

Downloads must authorize file access. Redirect targets need validation when derived
from input. Streams require attention to buffering, disconnects, content type, and
errors after headers have been sent; do not claim a partially streamed failure can
be replaced with a normal JSON response.

## Verify

Exercise success, validation failure, guest/forbidden access, wrong-parent/tenant ID,
and missing resource as relevant. Check persisted fields and response serialization,
not just status. Read [testing](testing.md) for fakes and boundary selection.

Sources: HTTP, validation/errors, authorization, resources, and pagination topics in
[the source map](source-map.md).
