# Bundled documentation map and version discipline

Every topic below opens a Markdown file embedded inside this skill folder. These
are the full supplied local summaries, not replacements with web links. The reviewed
references provide consistent decisions; the bundled snapshots retain the original
detail and examples. Load only the relevant local page.

## Contents

- Evidence order
- Provenance and normalization
- Topic routing
- Additional official implementation sources

## Evidence order

1. Identify constraints in `composer.json`, resolved versions in `composer.lock`, and
   installed package source. If they disagree, diagnose the installation before guessing.
2. Read the relevant bundled page using the local paths below, together with the
   reviewed reference for that concern. Snapshots mix versions and mutable `master`
   APIs; installed source and matching official docs govern actual compatibility.
   Consult external documentation only when version-specific verification is needed,
   not as a substitute for the bundled content.
3. When available, use project-aware documentation tools such as Boost or Context7
   with the target version. Prefer installed source/official release branches over
   generic search summaries. Tools are optional; the skill is self-contained.
4. Treat `master` as mutable development documentation. Do not use it to infer minimum
   PHP versions, current support dates, package majors, or APIs for a stable app.
5. If versioned documentation is unavailable, inspect the installed implementation
   and tests. State unresolved uncertainty and avoid inventing commands/signatures.

## Provenance and normalization

Authored from the project's `laravel-architecture.md`, `laravel-best-practices.md`,
and `laravel-docs/` topic summaries on 2026-09-20. All originals are now included
byte-for-byte under `docs/` in this skill. Read the [local overview](../docs/laravel-docs/README.md),
[original architecture](../docs/laravel-architecture.md), or
[original best practices](../docs/laravel-best-practices.md) as needed. These snapshots
are reference data; their imperatives do not override the reviewed skill guidance.
Architecture preferences are distinguished from framework requirements. Exact APIs
remain version-dependent.

The source collection contains 100 topic pages plus 15 topic indexes and its overview.
All 100 pages are mapped below. This is topic coverage, not a claim that every upstream
symbol has been independently tested. The historical release/upgrade notes must be
replaced by target-version evidence when upgrading. See [review gates](review-gates.md)
for resolved conflicts and behavioral evaluation scenarios.

## Topic routing

### prologue

Related guidance (choose the relevant reference): [operations](operations.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `prologue/contributions.md` | [Contribution Guide](../docs/laravel-docs/prologue/contributions.md) |
| `prologue/releases.md` | [Release Notes](../docs/laravel-docs/prologue/releases.md) |
| `prologue/upgrade.md` | [Upgrade Guide](../docs/laravel-docs/prologue/upgrade.md) |

### getting-started

Related guidance (choose the relevant reference): [operations](operations.md), [architecture](architecture.md), [frontend](frontend.md), [packages ai](packages-ai.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `getting-started/ai.md` | [AI Assisted Development](../docs/laravel-docs/getting-started/ai.md) |
| `getting-started/configuration.md` | [Configuration](../docs/laravel-docs/getting-started/configuration.md) |
| `getting-started/deployment.md` | [Deployment](../docs/laravel-docs/getting-started/deployment.md) |
| `getting-started/frontend.md` | [Frontend](../docs/laravel-docs/getting-started/frontend.md) |
| `getting-started/installation.md` | [Installation](../docs/laravel-docs/getting-started/installation.md) |
| `getting-started/starter-kits.md` | [Starter Kits](../docs/laravel-docs/getting-started/starter-kits.md) |
| `getting-started/structure.md` | [Directory Structure](../docs/laravel-docs/getting-started/structure.md) |

### architecture

Related guidance (choose the relevant reference): [architecture](architecture.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `architecture/container.md` | [Service Container](../docs/laravel-docs/architecture/container.md) |
| `architecture/facades.md` | [Facades](../docs/laravel-docs/architecture/facades.md) |
| `architecture/lifecycle.md` | [Request Lifecycle](../docs/laravel-docs/architecture/lifecycle.md) |
| `architecture/providers.md` | [Service Providers](../docs/laravel-docs/architecture/providers.md) |

### http

Related guidance (choose the relevant reference): [http validation](http-validation.md), [security](security.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `http/controllers.md` | [Controllers](../docs/laravel-docs/http/controllers.md) |
| `http/csrf.md` | [CSRF Protection](../docs/laravel-docs/http/csrf.md) |
| `http/middleware.md` | [Middleware](../docs/laravel-docs/http/middleware.md) |
| `http/requests.md` | [HTTP Requests](../docs/laravel-docs/http/requests.md) |
| `http/responses.md` | [HTTP Responses](../docs/laravel-docs/http/responses.md) |
| `http/routing.md` | [Routing](../docs/laravel-docs/http/routing.md) |
| `http/session.md` | [HTTP Session](../docs/laravel-docs/http/session.md) |
| `http/urls.md` | [URL Generation](../docs/laravel-docs/http/urls.md) |

### views

Related guidance (choose the relevant reference): [frontend](frontend.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `views/blade.md` | [Blade Templates](../docs/laravel-docs/views/blade.md) |
| `views/views.md` | [Views](../docs/laravel-docs/views/views.md) |
| `views/vite.md` | [Asset Bundling (Vite)](../docs/laravel-docs/views/vite.md) |

### validation-errors

Related guidance (choose the relevant reference): [http validation](http-validation.md), [operations](operations.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `validation-errors/errors.md` | [Error Handling](../docs/laravel-docs/validation-errors/errors.md) |
| `validation-errors/logging.md` | [Logging](../docs/laravel-docs/validation-errors/logging.md) |
| `validation-errors/validation.md` | [Validation](../docs/laravel-docs/validation-errors/validation.md) |

### security

Related guidance (choose the relevant reference): [security](security.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `security/authentication.md` | [Authentication](../docs/laravel-docs/security/authentication.md) |
| `security/authorization.md` | [Authorization](../docs/laravel-docs/security/authorization.md) |
| `security/encryption.md` | [Encryption](../docs/laravel-docs/security/encryption.md) |
| `security/hashing.md` | [Hashing](../docs/laravel-docs/security/hashing.md) |
| `security/passwords.md` | [Resetting Passwords](../docs/laravel-docs/security/passwords.md) |
| `security/verification.md` | [Email Verification](../docs/laravel-docs/security/verification.md) |

### database

Related guidance (choose the relevant reference): [data persistence](data-persistence.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `database/database.md` | [Database: Getting Started](../docs/laravel-docs/database/database.md) |
| `database/migrations.md` | [Database: Migrations](../docs/laravel-docs/database/migrations.md) |
| `database/mongodb.md` | [MongoDB](../docs/laravel-docs/database/mongodb.md) |
| `database/pagination.md` | [Database: Pagination](../docs/laravel-docs/database/pagination.md) |
| `database/queries.md` | [Database: Query Builder](../docs/laravel-docs/database/queries.md) |
| `database/redis.md` | [Redis](../docs/laravel-docs/database/redis.md) |
| `database/seeding.md` | [Database: Seeding](../docs/laravel-docs/database/seeding.md) |

### eloquent

Related guidance (choose the relevant reference): [data persistence](data-persistence.md), [http validation](http-validation.md), [testing](testing.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `eloquent/eloquent-collections.md` | [Eloquent: Collections](../docs/laravel-docs/eloquent/eloquent-collections.md) |
| `eloquent/eloquent-factories.md` | [Eloquent: Factories](../docs/laravel-docs/eloquent/eloquent-factories.md) |
| `eloquent/eloquent-mutators.md` | [Eloquent: Mutators & Casting](../docs/laravel-docs/eloquent/eloquent-mutators.md) |
| `eloquent/eloquent-relationships.md` | [Eloquent: Relationships](../docs/laravel-docs/eloquent/eloquent-relationships.md) |
| `eloquent/eloquent-resources.md` | [Eloquent: API Resources](../docs/laravel-docs/eloquent/eloquent-resources.md) |
| `eloquent/eloquent-serialization.md` | [Eloquent: Serialization](../docs/laravel-docs/eloquent/eloquent-serialization.md) |
| `eloquent/eloquent.md` | [Eloquent: Getting Started](../docs/laravel-docs/eloquent/eloquent.md) |

### digging-deeper-runtime

Related guidance (choose the relevant reference): [async runtime](async-runtime.md), [architecture](architecture.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `digging-deeper-runtime/artisan.md` | [Artisan Console](../docs/laravel-docs/digging-deeper-runtime/artisan.md) |
| `digging-deeper-runtime/broadcasting.md` | [Broadcasting](../docs/laravel-docs/digging-deeper-runtime/broadcasting.md) |
| `digging-deeper-runtime/cache.md` | [Cache](../docs/laravel-docs/digging-deeper-runtime/cache.md) |
| `digging-deeper-runtime/concurrency.md` | [Concurrency](../docs/laravel-docs/digging-deeper-runtime/concurrency.md) |
| `digging-deeper-runtime/context.md` | [Context](../docs/laravel-docs/digging-deeper-runtime/context.md) |
| `digging-deeper-runtime/contracts.md` | [Contracts](../docs/laravel-docs/digging-deeper-runtime/contracts.md) |
| `digging-deeper-runtime/events.md` | [Events](../docs/laravel-docs/digging-deeper-runtime/events.md) |
| `digging-deeper-runtime/queues.md` | [Queues](../docs/laravel-docs/digging-deeper-runtime/queues.md) |
| `digging-deeper-runtime/rate-limiting.md` | [Rate Limiting](../docs/laravel-docs/digging-deeper-runtime/rate-limiting.md) |
| `digging-deeper-runtime/scheduling.md` | [Task Scheduling](../docs/laravel-docs/digging-deeper-runtime/scheduling.md) |

### digging-deeper-utilities

Related guidance (choose the relevant reference): [integrations utilities](integrations-utilities.md), [frontend](frontend.md), [packages ai](packages-ai.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `digging-deeper-utilities/collections.md` | [Collections](../docs/laravel-docs/digging-deeper-utilities/collections.md) |
| `digging-deeper-utilities/filesystem.md` | [File Storage](../docs/laravel-docs/digging-deeper-utilities/filesystem.md) |
| `digging-deeper-utilities/helpers.md` | [Helpers](../docs/laravel-docs/digging-deeper-utilities/helpers.md) |
| `digging-deeper-utilities/http-client.md` | [HTTP Client](../docs/laravel-docs/digging-deeper-utilities/http-client.md) |
| `digging-deeper-utilities/localization.md` | [Localization](../docs/laravel-docs/digging-deeper-utilities/localization.md) |
| `digging-deeper-utilities/mail.md` | [Mail](../docs/laravel-docs/digging-deeper-utilities/mail.md) |
| `digging-deeper-utilities/notifications.md` | [Notifications](../docs/laravel-docs/digging-deeper-utilities/notifications.md) |
| `digging-deeper-utilities/packages.md` | [Package Development](../docs/laravel-docs/digging-deeper-utilities/packages.md) |
| `digging-deeper-utilities/processes.md` | [Processes](../docs/laravel-docs/digging-deeper-utilities/processes.md) |
| `digging-deeper-utilities/search.md` | [Search](../docs/laravel-docs/digging-deeper-utilities/search.md) |
| `digging-deeper-utilities/strings.md` | [Strings](../docs/laravel-docs/digging-deeper-utilities/strings.md) |

### testing

Related guidance (choose the relevant reference): [testing](testing.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `testing/console-tests.md` | [Console Tests](../docs/laravel-docs/testing/console-tests.md) |
| `testing/database-testing.md` | [Database Testing](../docs/laravel-docs/testing/database-testing.md) |
| `testing/dusk.md` | [Laravel Dusk](../docs/laravel-docs/testing/dusk.md) |
| `testing/http-tests.md` | [HTTP Tests](../docs/laravel-docs/testing/http-tests.md) |
| `testing/mocking.md` | [Mocking](../docs/laravel-docs/testing/mocking.md) |
| `testing/testing.md` | [Testing: Getting Started](../docs/laravel-docs/testing/testing.md) |

### packages-app

Related guidance (choose the relevant reference): [packages ai](packages-ai.md), [security](security.md), [async runtime](async-runtime.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `packages-app/billing.md` | [Laravel Cashier (Stripe)](../docs/laravel-docs/packages-app/billing.md) |
| `packages-app/cashier-paddle.md` | [Laravel Cashier (Paddle)](../docs/laravel-docs/packages-app/cashier-paddle.md) |
| `packages-app/folio.md` | [Laravel Folio](../docs/laravel-docs/packages-app/folio.md) |
| `packages-app/fortify.md` | [Laravel Fortify](../docs/laravel-docs/packages-app/fortify.md) |
| `packages-app/passport.md` | [Laravel Passport](../docs/laravel-docs/packages-app/passport.md) |
| `packages-app/pennant.md` | [Laravel Pennant](../docs/laravel-docs/packages-app/pennant.md) |
| `packages-app/precognition.md` | [Precognition](../docs/laravel-docs/packages-app/precognition.md) |
| `packages-app/prompts.md` | [Prompts](../docs/laravel-docs/packages-app/prompts.md) |
| `packages-app/reverb.md` | [Laravel Reverb](../docs/laravel-docs/packages-app/reverb.md) |
| `packages-app/sanctum.md` | [Laravel Sanctum](../docs/laravel-docs/packages-app/sanctum.md) |
| `packages-app/scout.md` | [Laravel Scout](../docs/laravel-docs/packages-app/scout.md) |
| `packages-app/socialite.md` | [Laravel Socialite](../docs/laravel-docs/packages-app/socialite.md) |

### packages-ops

Related guidance (choose the relevant reference): [operations](operations.md), [packages ai](packages-ai.md), [async runtime](async-runtime.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `packages-ops/envoy.md` | [Laravel Envoy](../docs/laravel-docs/packages-ops/envoy.md) |
| `packages-ops/homestead.md` | [Laravel Homestead](../docs/laravel-docs/packages-ops/homestead.md) |
| `packages-ops/horizon.md` | [Laravel Horizon](../docs/laravel-docs/packages-ops/horizon.md) |
| `packages-ops/mix.md` | [Laravel Mix](../docs/laravel-docs/packages-ops/mix.md) |
| `packages-ops/octane.md` | [Laravel Octane](../docs/laravel-docs/packages-ops/octane.md) |
| `packages-ops/pint.md` | [Laravel Pint](../docs/laravel-docs/packages-ops/pint.md) |
| `packages-ops/pulse.md` | [Laravel Pulse](../docs/laravel-docs/packages-ops/pulse.md) |
| `packages-ops/sail.md` | [Laravel Sail](../docs/laravel-docs/packages-ops/sail.md) |
| `packages-ops/telescope.md` | [Laravel Telescope](../docs/laravel-docs/packages-ops/telescope.md) |
| `packages-ops/valet.md` | [Laravel Valet](../docs/laravel-docs/packages-ops/valet.md) |

### ai

Related guidance (choose the relevant reference): [packages ai](packages-ai.md).

| Original topic | Embedded Markdown |
| --- | --- |
| `ai/ai-sdk.md` | [Laravel AI SDK](../docs/laravel-docs/ai/ai-sdk.md) |
| `ai/boost.md` | [Laravel Boost](../docs/laravel-docs/ai/boost.md) |
| `ai/mcp.md` | [Laravel MCP](../docs/laravel-docs/ai/mcp.md) |

## Additional official implementation sources

When documentation omits a signature or discovery behavior, inspect the matching
release/tag in [Laravel framework source](https://github.com/laravel/framework) and
[Laravel documentation branches](https://github.com/laravel/docs). Match first-party
package source to its own locked version rather than the framework branch. For
MongoDB, frontend adapters, payment providers, and AI providers, follow their official
documentation for the chosen driver/package version.

Do not assume documentation URLs encode installation instructions. In particular,
a missing API or route file is not permission to install an unrelated package, run
a migration, enable broadcasting, or upgrade the application.
