# Review gates and conflict resolution

Use after implementation or during a requested review. Apply gates only to affected
behavior. A small style change does not require every database/integration check.
For review-only tasks, report findings rather than modifying code.

## Contents

- Final change review
- Canonical conflict decisions
- Behavioral evaluation scenarios
- Maintaining the skill itself
- Bundled source snapshots

## Final change review

| Gate | Evidence to inspect |
| --- | --- |
| Scope and version | Change solves the request, fits architecture, uses supported installed APIs |
| Contract | Route/JSON/status/event/public signatures are preserved or intentionally changed |
| Input | Used fields validated; optional/null/nested/privileged fields handled intentionally |
| Authorization | Server policy enforced; wrong actor/parent/tenant cannot cross boundaries |
| Persistence | Constraints, casts, relationship keys, mass-assignment mapping, events remain correct |
| Concurrency | Invariant has an appropriate atomicity/locking strategy, not just preflight validation |
| Side effects | Commit timing, retry/idempotency, partial failure, and delivery limits are explicit |
| Query cost | Bounded queries, relevant eager loading, stable traversal/pagination; no template queries |
| Lifecycle | No request/tenant state leaks in singleton/statics; worker reload needs considered |
| Wiring | Routes, policies, factories, providers, listeners, commands resolve after relocation |
| Presentation | Safe encoding, expected errors/old input, asset contract and localized copy where relevant |
| Verification | Focused meaningful tests/checks run; limitations and actual evidence reported |

Report defects by severity and concrete trigger. Give file/line evidence, consequence,
and the smallest useful correction. Do not label an allowed style alternative as a bug.
If no actionable findings remain, say so without implying exhaustive proof of safety.

## Canonical conflict decisions

This table records why apparently competing source prescriptions are not both applied.
Read the linked owning reference for operational detail; this table adds no stronger rule.

| Source tension | Resolved decision | Owner |
| --- | --- | --- |
| Feature-first everywhere vs established app layout | Preserve the existing layout; feature-first is a new-growing-app default | [Architecture](architecture.md) |
| Service for every controller vs no forwarding services | Keep simple CRUD direct; extract meaningful workflows | [Architecture](architecture.md) |
| Fat models vs business service/domain rules | Models own local persistence behavior; workflows/rules follow the chosen architecture | [Architecture](architecture.md) |
| No interfaces until two implementations vs useful boundaries | Require concrete benefit; external/domain/package boundaries may justify one implementation | [Architecture](architecture.md) |
| Auth only in Form Request vs reusable CLI/job service | Define actor/policy enforcement for every calling boundary | [Architecture](architecture.md) |
| Form Requests always vs documented inline validation | Prefer Form Requests for substantive rules; allow small/existing inline boundaries | [Conventions](coding-conventions.md) |
| Eloquent/collections always vs SQL/arrays | Choose the representation/API that fits; preserve security and semantics | [Conventions](coding-conventions.md) |
| No `new` models vs ordinary Eloquent usage | Inject collaborators; construct values and unsaved models normally | [Conventions](coding-conventions.md) |
| Mass assignment always vs safe privileged values | Select writable data and derive privileged values server-side with either write style | [Data](data-persistence.md) |
| No comments/DocBlocks vs static types and rationale | Retain useful generics/shapes/invariants; remove repetition | [Conventions](coding-conventions.md) |
| No JS/CSS in Blade vs component frameworks | Keep meaningful separation and correct encoding without banning supported inline behavior | [Frontend](frontend.md) |
| `env()` always null after caching vs OS variables | `.env` is not loaded; system variables can remain; app code reads config | [Operations](operations.md) |
| Unit-test services with DB vs pure unit tests | DB services need booted integration tests; pure rules need no app | [Testing](testing.md) |
| In-memory DB always vs engine/browser behavior | Use a suitable isolated engine; browser processes need shared persistent test DB | [Testing](testing.md) |
| All HTTP fakes leak vs no-argument fake intercepts all | No-argument fake intercepts all; pattern maps need unmatched-request handling | [Testing](testing.md) |
| After-commit/unique job vs exactly-once guarantee | Commit timing/locks do not replace idempotency or durable delivery | [Async](async-runtime.md) |
| Source `master` examples vs older installed Laravel | Use locked/installed version and matching docs; never assume new attributes exist | [Source map](source-map.md) |
| First-party preference vs mandatory ecosystem replacements | Keep established tools; add/replace only for task requirements | [Packages](packages-ai.md) |

## Behavioral evaluation scenarios

Use these when revising this skill. They describe observable decisions, not text-match
tests or a claim that a real Laravel application has been executed. A walkthrough can
check routing/consistency; runtime validation requires an appropriate app fixture.

| Request/fixture | Expected application of the skill |
| --- | --- |
| Fix nullable input on an existing stock-folder CRUD endpoint | Inspect version/test; fix the boundary; no feature migration or forwarding service |
| Start a growing app with no architecture preference | Feature-first with on-demand files and explicit wiring; no empty Domain/repository layers |
| User asks for Clean Architecture despite feature-first default | Honor the explicit choice and keep dependency direction correct |
| Move a model/controller/policy into a feature namespace | Check routes, policy/factory discovery, morph/serialized names; test access and factory creation |
| CLI and HTTP both issue an invoice | Shared workflow with explicit actor/system context and business invariants for both |
| Job retries after a payment request times out | Consider ambiguous provider outcome, idempotency/reconciliation, committed state and timeout settings |
| Add an admin field to a form with mass-assigned data | Validate input separately from permission; derive/authorize privileged state and test denial |
| List tenant orders with a client-selected sort | Scope records, apply policy, allowlist order, bound page size, avoid serialization N+1 |
| Test email sent by a listener | Do not fake that listener's event and then claim delivery; separate dispatch from handler behavior |
| Browser suite uses SQLite `:memory:` and transactions | Use the runner's isolated shared database lifecycle; no claim that separate processes share memory |
| Laravel 10 repo with a new `master` attribute in notes | Verify against installed 10.x API; use supported code without unsolicited major upgrade |
| Review-only request on a Laravel diff | Findings with evidence, no edits or formatting rewrite |
| First-party SPA already uses Sanctum/Fortify | Preserve auth flow; verify session/CSRF config; do not add Passport for generic API auth |
| Add AI product chat while Boost is installed | Distinguish runtime AI from dev tooling; check package versions, data access, outputs, failures |
| Explain an Eloquent relation without code changes | Read only related data/docs; answer directly without test/install/deployment workflow |
| Config seems stale on a shared environment | Inspect specific caches/runtime; do not blindly clear application data or regenerate keys |

## Maintaining the skill itself

Keep one entry point and targeted references. Every reference must be discoverable
from `SKILL.md`; resolve links relative to the skill folder, not a particular machine.
Keep automatic discovery available unless the user requests explicit-only use.
Do not add dependencies on other skills/plugins merely because the author had them.

When changing guidance, check its owning reference, this conflict table, relevant
scenarios, and metadata together. Recheck APIs against installed/versioned source.
Do not copy stale example commands, support dates, or package pins from the original
collection into unconditional instructions. Validation of YAML/links alone cannot
prove behavioral consistency; review the scenarios and examples too.

## Bundled source snapshots

Keep `docs/` inside the distributed skill: its 118 Markdown files are part of the
artifact, not an external prerequisite. Preserve original source text; maintain
corrections in the reviewed references. Original imperatives, examples, frontmatter,
and mutable-version claims are source material and cannot override this skill's
precedence rules. Use `source-map.md` to navigate to local files, and verify bundle
completeness and internal paths whenever packaging or installing the skill.
