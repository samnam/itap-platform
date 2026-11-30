# Configuration, diagnostics, deployment, and upgrades

Read only the section needed by the task. Describing a deployment or migration does
not itself authorize running it on a live environment.

## Contents

- Establish the runtime
- Configuration
- Diagnose from evidence
- Errors, logging, and observability
- Deployment readiness when deployment is in scope
- Upgrades

## Establish the runtime

Inspect Composer constraints, resolved lockfile, installed dependencies, PHP version
and extensions, project scripts, database engine, and relevant service configuration.
The source notes' release/support matrix is historical, not a current compatibility
promise. Use official versioned release/upgrade information and installed source.

For new apps, choose the user's requested version/stack; if unspecified, verify a
supported stable release and compatibility before creating it. Respect existing
Herd, Sail, Docker, VM, or native workflows. Sail's shell tooling on Windows normally
uses WSL; do not assume host PHP and container PHP share settings or database access.

Avoid global package installation or changing machine-wide services unless needed
for the task. A Laravel installer, Composer, PHP, and the application are separate
versioned components. Check which one a command actually invokes.

## Configuration

Read environment values in config files and consume `config()` in application code.
Cached configuration stops normal `.env` loading; external system variables may
still exist. Inspect cached-versus-live configuration before diagnosing ignored changes.
Do not print secret-bearing environment/config dumps into the conversation or logs.

Keep cacheable configuration serializable; do not store closures in config. Put
runtime registrations in providers. Use `.env.example` placeholders for new keys,
without real credentials. Distinguish local/test/staging/production settings and avoid
assuming a non-production name makes an exposed system private.

Changes to cache/session/queue drivers can alter durability and isolation. Verify
required tables/services and actual consumers. File/array stores cannot coordinate
every multi-node feature. An `APP_KEY` replacement is not a harmless config refresh;
it affects encrypted data/cookies and needs a deliberate plan.

## Diagnose from evidence

Trace the failing request/job/command from logs and reproduction to the relevant
route, policy, validation, query, integration, and response. Inspect the root exception
and connection/runtime context before changing broad settings. Do not “fix” a failure
by disabling authorization, CSRF, TLS verification, or error reporting.

| Symptom | Inspect before changing code |
| --- | --- |
| 404 | Route registration/cache, prefix, verb, model binding, soft deletes, scope |
| 401/403 | Guard, credentials/session, policy mapping, actor and tenant, signed URL |
| 419/browser CSRF failure | Session cookie domain/SameSite/HTTPS, token flow, middleware/proxies |
| 422 | Actual submitted shape, nullable/missing semantics, nested rules, error contract |
| Missing attributes | Validated mapping, fillable/guarded settings, casts, database columns |
| Job never runs | Connection/queue name, active worker, delay/after-commit, failed jobs, locks |
| Duplicate job/effect | Timeout vs visibility, retry path, expired lock, idempotency |
| Slow endpoint | Query count/plan, eager loading, pagination, external I/O, serialization |
| Old code/config | Config/route/view/event cache and persistent worker lifecycle |
| Wrong generated URL | Trusted proxy/host, app URL, forwarded scheme and route parameters |

Prefer targeted fixes over flushing all caches. Cache clearing can destroy application
data; `optimize:clear` may clear the default application cache as well as compiled
artifacts. Inspect the command behavior and environment before executing it.

## Errors, logging, and observability

Map expected domain failures to the existing HTTP/CLI/job contract. Let unexpected
failures surface through the normal exception pipeline. Catch only when translating,
recovering, compensating, or adding needed context; do not return empty success.

Use structured logs with correlation/operation identifiers. Avoid credentials,
personal data, full payloads, and unsafe SQL binding dumps. Configure channel levels,
retention, and exception reporting deliberately; reporting and rendering are separate.
Custom report callbacks may still trigger default logging, so avoid duplicate reports.

Telescope investigates individual requests/events; Pulse provides aggregate insights;
Horizon operates Redis queue workloads. Use existing tools rather than installing all
three. Restrict dashboard access and sensitive data recording, including staging.
Measure slow operations before adding cache or new infrastructure.

## Deployment readiness when deployment is in scope

Prepare changes and checks within existing authorization; use the project's release
process. For a live change, identify environment, data impact, rollout, and recovery.
Do not turn an implementation request into an unsolicited live deployment.

1. Build/install reproducibly from lockfiles using the established pipeline. Respect
   compatible PHP/extensions, dependencies, frontend artifacts, and runtime configuration.
2. Serve `public/`, protect secrets, disable production debug output, and give only
   needed write permissions to storage/cache paths. Do not prescribe blanket permissions.
3. Plan schema compatibility for old/new code coexistence. Run migrations on the intended
   connection through the existing deployment mechanism, with backup/recovery appropriate
   to the actual change. A lock-skipped migration command can exit successfully without
   applying work; inspect resulting status.
4. Build required config/route/view/event caches in the correct release/environment;
   verify custom feature registrations. Do not cache secrets into public artifacts.
5. Gracefully reload/restart queue, Horizon, Octane, Reverb, or other persistent workers
   using supported commands and process supervision. Verify the supervisor brings them
   back and queued jobs remain compatible across the rollout.
6. Smoke-test the changed path and relevant health/worker checks. A simple HTTP liveness
   route does not prove database, queue, integration, or business readiness.

Avoid assuming one universal `reload` command exists in all versions. Consult help
and the installed package. Do not run destructive schema/reset/cache commands as
generic deployment cleanup. Rolling back code may not roll back schema/data/events.

## Upgrades

Determine exact current and target versions and package constraints. Read each relevant
major's upgrade guide plus package-specific guides. Do not apply the supplied 11-to-12
guide indiscriminately to a different upgrade, pin all packages to the framework major,
or promise a fixed upgrade duration.

Check PHP/extensions, Composer conflicts, framework APIs, authentication, bootstrap,
factories, casts, dates/UUID behavior, filesystem defaults, validation, queues, and
frontend adapters affected by the actual release. Use the skeleton diff as a reference,
not a command to replace an upgraded application's valid structure wholesale.

Make dependency changes deliberately, inspect lockfile scope, and test public behavior
and operational paths. Named arguments to framework APIs depend on parameter names;
verify names instead of assuming compatibility. Keep upgrade changes distinct from
unrelated architectural/style cleanup unless explicitly requested together.

Sources: getting-started/configuration/deployment, releases/upgrade, errors/logging,
operations package topics in [the source map](source-map.md).
