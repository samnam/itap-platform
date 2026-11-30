# Packages, package development, and AI

Use when selecting or integrating a package. First inspect installed dependencies,
configuration, and existing integrations. Package APIs and requirements have independent
versions; do not assign every Laravel package the framework's major version.

## Contents

- Selection rules
- Billing and webhooks
- Search, flags, and live validation
- Package development
- Keep three AI concerns separate

## Selection rules

Prefer a built-in facility when adequate. Add a package when its capability earns
installation, runtime, maintenance, and security costs. Preserve established solutions
unless replacement is part of the task. Avoid generic install/publish/migrate recipes:
each package has its own provider, tags, config, storage, and commands.

| Need | Relevant option and boundary |
| --- | --- |
| Session auth UI/backend | Existing starter kit; Fortify provides headless auth actions/routes |
| SPA cookies/simple tokens | Sanctum; not an OAuth2 authorization server |
| OAuth2 server for third-party clients | Passport; not the default for every API |
| Consume external OAuth login | Socialite; not Passport |
| Stripe billing | Cashier Stripe; use its matching Stripe API/package guide |
| Paddle billing | Cashier Paddle; distinct from Stripe and version-dependent Classic/Billing APIs |
| Search indexing | Scout when model indexing/search needs it; choose engine from requirements |
| Stored/scoped feature flags | Pennant; preserve scope in jobs and commands |
| Server-driven live validation | Precognition with compatible frontend adapter/middleware |
| Blade page-based routing | Folio if consistent with the app |
| Interactive console UI | Prompts, accounting for platform/noninteractive fallback |
| WebSocket server | Reverb paired with broadcasting/client setup |
| Redis queue operations | Horizon, not an arbitrary queue-backend dashboard |
| Persistent HTTP workers | Octane; audit request-state lifetime and actual server features |
| Request-level diagnostics | Telescope with gates, filtering, retention |
| Aggregated performance/usage | Pulse with supported storage/ingest |
| PHP formatting | Pint; not a type checker or test runner |
| Container development | Sail if the project chooses it |
| Native local development | Existing Herd/Valet setup subject to platform support |
| Legacy assets/VMs | Maintain Mix/Homestead where already used; verify maintenance and migration options before new adoption |
| Remote task recipes | Envoy when chosen; respect remote execution scope and platform support |

New starter-kit choices and maintenance/support status change. Verify official docs
before recommending a new stack. Do not reinstall Fortify or change auth underneath
an existing kit. See [security](security.md) for identity boundaries.

## Billing and webhooks

Distinguish a checkout redirect from confirmed payment, and local subscription state
from provider state. Verify webhook signatures with the correct package/provider,
handle duplicate/out-of-order events, and scope any CSRF exception narrowly. Use
idempotency for create/charge/refund operations and store correlation identifiers.

Respect provider-specific amount/currency units, price identifiers, trial/cancellation
semantics, and required customer actions. Do not assume every currency has two decimal
places, every payment method is immediately chargeable, or every SDK uses the same
units. Verify these in the installed integration and provider docs. Test declined,
pending/action-required, duplicate, and delayed-webhook paths relevant to the task.

Do not treat example provider API dates as universal. Match the package and provider
API versions. External billing operations have real effects; use the existing sandbox
and task authorization when verifying them.

## Search, flags, and live validation

Choose SQL filtering/full-text before an external search cluster when sufficient.
Scout engines differ in supported filters, indexing, ranking, and pagination. Keep
indexes synchronized after bulk writes that skip observers. Apply tenant/access
restrictions to both search results and record fetches; an index is not permission.
Queue-backed indexing introduces eventual consistency and requires workers.

Pennant flags need a defined scope (often a user); a background job has no automatic
authenticated user. Clearing stored decisions can reroll experiments, not just refresh
configuration. Define rollout/retirement behavior rather than scattering raw checks.

Precognitive requests must pass the appropriate middleware and avoid mutations in
pre-controller hooks. Validation UX does not replace final server validation or
authorization. Check file-upload behavior and frontend package versions.

## Package development

Define supported Laravel/PHP/package ranges from actual compatibility, not guessed
caret pins. Use a provider for bindings, supported config merging, routes, views,
translations, migrations, and assets as needed. Verify discovery or explicit registration
and publish only resources consumers need.

Namespace package views/config/routes to avoid collisions. Keep published config
cacheable. `mergeConfigFrom` is not a recursive deep merge for every nested value;
test partial user configuration. Avoid assuming a host application's models, guards,
directories, or `.env` keys. Provide extension points only for concrete consumer needs.

Test with the project's package test harness (often Testbench) and supported dependency
matrix where available. Check install, discovery, published overrides, config caching,
and route caching when the package exposes those surfaces. Do not test only within
the author's full application and claim generic package compatibility.

## Keep three AI concerns separate

| Concern | Package family | Responsibility |
| --- | --- | --- |
| Application calls model providers | `laravel/ai` | Agents, structured output, tools, media, embeddings/provider integration |
| Application exposes MCP tools/resources/prompts | `laravel/mcp` | App-owned local/web MCP server and its auth/transport |
| Coding assistant inspects/develops the app | `laravel/boost` | Development tooling, package-aware docs and guidance |

They do not install or replace each other automatically. All exact APIs are version
gated; inspect locked package source and official docs rather than copying mutable
`master` attributes, generators, signatures, provider names, or migration instructions.

### Runtime AI

Specify provider/model configuration, structured-output schema, tool permissions,
latency/cost bounds, retry/fallback, and failure behavior needed by the feature. Treat
model output as untrusted data; schema validation does not authorize an action or prove
factual correctness. A model must not select arbitrary tenants, filesystem paths,
SQL, commands, or privileged operations outside server-enforced permissions.

Separate instructions from user/retrieved content. Protect tenant boundaries in
conversation storage, file retrieval, vector search, and caches. Do not send sensitive
records to providers merely because a broad tool can read them. Use explicit data
selection matching the product's existing authorization and provider configuration.

Conversation persistence may need package migrations; verify the selected package's
requirements. Embedding dimensions, distance operators, vector extensions, reranking,
and provider file-store lifecycle are version/driver-specific. Do not assume all
databases support APIs shown in the source collection. Test meaningful malformed,
unavailable-provider, denied-tool, and cross-tenant outcomes with controlled fakes.

### App-owned MCP

Authenticate remote clients, authorize each tool/resource, validate input, and bound
outputs/cost. Tool annotations are descriptive, not enforcement. Apply normal service
policies to mutations. Local stdio deployment has a different trust/credential model
from public HTTP deployment; do not expose development access as a public server.

Test schemas and actual response/error contracts. OAuth/Sanctum integration and MCP
transport options depend on the installed package; verify them. Avoid shell/network
capabilities that exceed the application's explicit product requirement.

### Boost and coding tools

Use available project-aware tools for docs/schema/routes when helpful. They are optional
capabilities, not mandatory dependencies of this skill. If unavailable, inspect the
repository and official docs; do not block or install a plugin automatically.

Schema/read-only queries differ from Tinker or arbitrary PHP/database execution.
Respect the actual environment and task scope. Installation/update can regenerate
guidance files; inspect changes and preserve user instructions. Keep development
tooling out of publicly exposed production services.

Sources: app/ops package guides, package development, AI SDK/MCP/Boost, and search
topics in [the source map](source-map.md).
