# Integrations and utilities

Use for external HTTP, files, mail, notifications, processes, and data helpers.

## Contents

- Outbound HTTP
- Files and uploads
- Mail and notifications
- Processes and CLI integration
- Collections, strings, dates, and context

## Outbound HTTP

Use the project's Laravel HTTP client or established client wrapper. Keep base URLs,
credentials, and timeout policy in configuration. Inject a focused integration
collaborator when behavior is reused; do not create an abstraction for every request.

Set connection and total timeouts according to the operation. Laravel's HTTP client
does not throw for every HTTP error by default: inspect status or use the supported
throwing behavior. Distinguish transport failure, timeout, upstream error, and malformed
successful responses. Validate response shape before treating it as trusted state.

Retry only appropriate transient failures. Retrying a POST/payment/upload can duplicate
work; use the provider's idempotency contract or do not retry blindly. A disabled
HTTP-status throw option does not necessarily suppress transport exceptions. Respect
rate limits and bounded backoff; do not retry authentication/validation errors forever.

Pools are useful for independent calls. Ensure each pooled request carries required
headers/auth/timeouts; options applied to another request builder may not propagate.
Define partial-failure behavior rather than assuming every response exists.

Constrain user-controlled fetch targets to prevent SSRF, including redirect targets.
Keep TLS verification enabled. Redact credentials and sensitive payloads from logs.
In tests, use targeted `Http::fake` responses and `Http::preventStrayRequests` when
available. No-argument `Http::fake()` fakes all requests; a pattern map can leave
unmatched URLs real unless stray requests are blocked or a catchall is defined.

## Files and uploads

Use Storage disks and framework upload APIs. Validate size and content/MIME, authorize
the destination, generate storage names, and persist the resulting disk/path metadata.
Original names are display metadata, not trusted paths. Define public/private
visibility explicitly instead of assuming a disk's default root.

Choose streaming for large content instead of loading the full file into PHP memory.
Handle write failures according to disk configuration, which may return failure or
throw. Temporary links need authorization and appropriate expiration. Support for
temporary download/upload URLs differs by disk and version; verify it.

Storage and database writes are not one transaction. Choose ordering and compensation:
for example, retain the old file until the new metadata commits, then schedule cleanup.
Make retries safe and clean up orphaned files. Do not delete a shared file just because
one referencing record is removed.

Storage fakes test application behavior; they do not verify S3 permissions, real URLs,
streaming limits, or remote adapter semantics. Use a suitable integration check when
those behaviors change, with isolated resources.

## Mail and notifications

Use a mailable for email presentation and a notification for a meaningful multi-channel
notification contract. Keep content data explicit and sensitive data minimal.
Queue slow delivery when the task tolerates delay, and dispatch after commit if the
message references newly persisted state. Verify that a worker consumes that queue.

Construct a fresh mailable per independently addressed recipient set; recipient methods
can accumulate addresses. Avoid leaking recipients. Test content separately from
dispatch, and distinguish sent versus queued assertions.

Choose database and broadcast notification payloads deliberately; they need not share
the same fields. Authorize reading/marking notifications. Queue retries can duplicate
delivery; establish acceptable duplicate behavior or delivery tracking when needed.
Render Markdown mail to catch indentation/layout mistakes instead of trusting text alone.

## Processes and CLI integration

Use the existing process abstraction and safe argument APIs. Do not interpolate
untrusted input into a shell command. Specify working directory, environment subset,
timeout, exit-code handling, and bounded output where relevant. Secrets can leak through
arguments and logs; prefer supported secure input mechanisms.

TTY, PCNTL, fork, and interactive prompt behavior differ on Windows/WSL/Unix. Verify
runtime capabilities rather than prescribing shell syntax from another OS. Process
fakes should prevent real external execution in unit/feature tests; assert the business
outcome and important invocation contract, not incidental string formatting.

## Collections, strings, dates, and context

Use collections when transformations become clearer. `map` produces transformed
output; operations such as `transform`/`forget` mutate. `all()` returns underlying
items, while `toArray()` can recursively serialize models. Preserve key semantics
deliberately when producing JSON lists; filtered keys may produce an object-shaped
payload unless reindexed. Lazy operations execute on iteration, not declaration.

Use string/date helpers supported by installed dependencies, with explicit Unicode,
locale, timezone, and null semantics when relevant. Sanitize user Markdown; escaping
and Markdown rendering are separate operations. Do not use string helpers as HTML,
SQL, URL, or shell sanitizers indiscriminately.

Context/correlation facilities can carry trace metadata through requests and queues.
Keep sensitive values out of normal logs, and inspect hydration/dehydration behavior.
Object mutation can escape an apparently scoped context; immutable scalar metadata
is easier to reason about.

Sources: utilities, filesystem, HTTP client, mail, notifications, processes, context,
collections, and strings topics in [the source map](source-map.md).
