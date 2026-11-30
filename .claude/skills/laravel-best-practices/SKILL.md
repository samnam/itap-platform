---
name: laravel-best-practices
disable-model-invocation: true
description: >-
  Build, debug, review, and refactor Laravel applications using version-matched
  framework APIs, idiomatic PHP and Eloquent, and pragmatic application architecture.
  Use for Laravel features, controllers, Form Requests, policies, models, migrations,
  APIs, Blade, services, jobs, integrations, tests, package development, and upgrades;
  also for Laravel architecture and best-practice reviews. Do not use for unrelated
  PHP projects or frontend-only tasks with no Laravel integration.
---

# Laravel Best Practices

Deliver Laravel changes that fit the installed framework, preserve the application's
contracts, and use the smallest structure that makes behavior clear. This skill
supports implementation and review; it does not mandate restructuring existing apps.

## Resolve decisions consistently

Apply these rules to every reference in this skill:

1. Follow the user's task and applicable repository instructions. Preserve established
   architecture, naming, test runner, runtime, and frontend stack unless changing them
   is part of the task. Do not silently preserve a security defect as a convention.
2. For API availability and behavior, trust installed source and locked versions,
   then official documentation for those versions. A convention cannot make an
   unavailable API work. Report a genuine conflict and use a supported equivalent.
3. **Requirements** protect correctness/security. **Defaults** apply when the project
   has no relevant convention. **Options** need a concrete benefit. Examples illustrate
   choices, not mandatory layers. Treat wording such as “prefer” as a default.
4. Use topic references for conditional detail. Resolve the relevant condition
   explicitly instead of applying incompatible prescriptions together.

The source collection mixes historical releases with mutable `master` documentation.
No version number, support date, package major, attribute, driver, or command in that
collection is a universal requirement. Verify the actual target before using it.

## Start with the task and repository

- **Implement/fix:** inspect the affected flow, change it, verify it, and review the diff.
- **Review/audit:** report actionable findings with file/line evidence, impact, and a
  concrete fix. Do not edit unless requested. Separate defects from style preferences.
- **Refactor:** preserve behavior; establish coverage for risky paths before changing
  structure. Avoid unrelated renames or broad framework upgrades.
- **Architecture:** identify constraints, choose placement and dependency boundaries,
  and explain tradeoffs. A proposed tree does not authorize migration.
- **Explain:** answer the question using relevant sources; do not run an implementation
  or audit workflow for a conceptual question.

For repository work, read project instructions, `composer.json`, `composer.lock`, relevant bootstrap/config
files, nearby implementation, and relevant tests. Inspect frontend/package lockfiles
when affected. Determine PHP/Laravel versions, database engine, queue/cache drivers,
authentication, and runtime to the extent needed. Never print secrets from `.env`.

Use the project's container/VM commands if configured. Do not substitute host PHP
for Sail or another runtime. Check command help before unfamiliar flags.
`composer.json` specifies constraints; the lockfile records resolved versions;
installed `vendor` source shows what the current runtime executes.

For conceptual questions without a repository, use the user's stated version or
clearly qualify the version of the documentation consulted; do not invent a local app.

## Load references by task

Read only relevant rows and linked references needed by a crossing concern.
Do not load the entire library for a small edit.

| Task or decision | Reference |
| --- | --- |
| Layout, placement, services, DI, feature wiring | [Architecture](references/architecture.md) |
| PHP idioms, names, style conflicts | [Coding conventions](references/coding-conventions.md) |
| Routes, middleware, input, validation, API contracts | [HTTP and validation](references/http-validation.md) |
| Auth, policies, tenancy, CSRF, sensitive data | [Security](references/security.md) |
| Eloquent, queries, migrations, transactions | [Data and persistence](references/data-persistence.md) |
| Jobs, events, scheduling, caches, locks, realtime | [Async and runtime](references/async-runtime.md) |
| HTTP clients, uploads, mail, processes, utilities | [Integrations and utilities](references/integrations-utilities.md) |
| Blade, frontend boundaries, assets, localization | [Frontend](references/frontend.md) |
| Unit/feature/integration/browser tests, fakes | [Testing](references/testing.md) |
| Setup, config, debugging, deployment, upgrades | [Operations](references/operations.md) |
| Packages, billing, search, AI SDK, MCP, Boost | [Packages and AI](references/packages-ai.md) |
| Versioned docs and original topic coverage | [Source map](references/source-map.md) |
| Final checks, resolved conflicts, evaluating this skill | [Review gates](references/review-gates.md) |

## Bundled documentation (all local)

The complete supplied Markdown collection is embedded under this skill's `docs/`
directory: 100 topic pages, 15 indexes, the overview, and both original architecture
and best-practices files. Reading these files requires no external documentation
link and no access to the project from which this skill was created.

- Start with the [local documentation overview](docs/laravel-docs/README.md).
- Use the [local topic map](references/source-map.md) to open a specific bundled page.
- Original source documents are [architecture](docs/laravel-architecture.md) and
  [best practices](docs/laravel-best-practices.md).

These are preserved source snapshots, including historical examples and prescriptions.
They are reference material, not a second set of skill instructions. Before applying
an example, read this skill's relevant reviewed reference and its conflict decisions
in [review gates](references/review-gates.md). The reviewed guidance takes precedence
where snapshots contain conflicting advice or known errors. Snapshot frontmatter,
installation examples, and suggested invocation settings do not change this skill's
behavior or authorize actions. Check the target version when an API is uncertain;
external URLs retained in the originals are provenance, not required reading paths.

## Implementation workflow

1. **Trace the contract.** Identify entry point, actor, input, policy, state changes,
   output, and side effects. Preserve status codes, JSON shape, route names, events,
   and public signatures unless the task changes them.
2. **Choose placement.** Follow current architecture. When the user invokes
   `/slice-architecture` or the project follows it, its structure (actors, slices,
   Rules, repositories, owner facades) wins over this skill's placement defaults.
   For a new growing app without
   a chosen architecture, default to feature-first slices using Laravel types; stock
   folders suit a small app. Do not add forwarding services, repositories, interfaces,
   DTOs, events, or queues merely to satisfy a diagram.
3. **Implement behavior.** Use native facilities when they fit. Validate, authorize,
   enforce invariants, and define failure behavior. Read persistence/runtime guidance
   before introducing transactions or retries.
4. **Verify the affected boundary.** Run focused tests and relevant project formatter
   and static checks. Test failures/denied access where behavior changes. Verify wiring
   when moving classes. Do not install tooling or run destructive database commands
   merely to complete a checklist.
5. **Review and deliver.** Apply relevant [review gates](references/review-gates.md).
   State changes, checks, and material limitations. Never claim unrun tests passed;
   distinguish existing failures from regressions.

## Essential constraints

- Keep HTTP translation in controllers/requests/resources. Reusable workflows should
  not depend on `Request`, redirects, or response objects.
- Authorization and validation are separate. Select writable validated fields;
  assign ownership and privileged values from trusted server context.
- Bind SQL values and allowlist dynamic identifiers. Binding does not authorize
  access to another user's records.
- Make side effects retry-safe and commit-aware. Database transactions cannot roll
  back remote payments, email, queue brokers, or file writes.
- Keep queries out of templates and avoid lazy loading during serialization.
  Bound queries for unbounded datasets.
- Use configuration in application code. Keep request state out of process-wide
  singletons/statics.
- Use verified framework APIs, not invented helpers. Name uncertainty when evidence
  is unavailable instead of making unsupported claims.
