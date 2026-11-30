# Testing and verification

Use when changing behavior or selecting verification. Preserve the repository's
Pest/PHPUnit runner, supported versions, base classes, and CI commands. Prefer a
focused regression test for a defect; avoid tests that mirror private implementation.

## Contents

- Choose the smallest honest boundary
- Useful cases
- Database isolation
- Fake only the boundary not being tested
- Assertions and meaningful limitations
- Run and report

## Choose the smallest honest boundary

| Behavior | Test boundary |
| --- | --- |
| Pure price/limit/format decision | Unit test without Laravel/container/database |
| Workflow using Eloquent/transactions | Laravel-booted integration test on an isolated database |
| Route, validation, policy, JSON/redirect contract | HTTP feature test through the real route |
| Command arguments/output/exit behavior | Console test |
| Job/listener processing | Execute handler with controlled dependencies and assert outcomes |
| Dispatch/chaining/batching | Queue/Bus/Event fake assertion as appropriate |
| JavaScript interactions and browser-specific behavior | Existing browser runner against an isolated environment |
| External adapter/driver-specific behavior | Targeted integration/contract test with isolated resources |

A test using the database does not become a pure unit test merely by sitting under `tests/Unit`.
The base class/bootstrap determines available Laravel behavior; directory conventions
do not magically enable or disable it. Follow the project's test placement convention.

## Useful cases

Test a changed endpoint's observable contract: allowed actor, denied/guest actor,
invalid input, missing record, wrong parent/tenant, writable fields, status/JSON shape,
and relevant state changes/side effects. Select cases that exercise the actual risk;
do not multiply identical assertions across every layer.

For workflows, test business rejection and rollback/partial failure where meaningful.
For retries, test duplicate execution and idempotent outcome. Concurrency-sensitive
code needs a test capable of representing the real race/engine behavior; sequential
SQLite tests do not prove row-lock correctness.

Use factories/states with only relevant data. Avoid random values for the behavior
being asserted. Assert durable outcomes rather than exact private method calls or
class layout. Test names should explain the rule and expected outcome.

## Database isolation

Before database-mutating tests, verify the test configuration uses a dedicated
database/connection and cannot reach production/shared data. Consider cached config
and external environment variables. Do not run `migrate:fresh` on an unknown connection.

`RefreshDatabase` is useful for in-process integration/feature tests. Use the existing
setup rather than adding expensive resets to every test. Pure tests need no database.
SQLite in-memory is an option for portable behavior, not a universal mandate: use
the production engine for JSON operators, SQL syntax, constraints, locking, collations,
or transaction semantics that matter to the change.

Browser tests such as Dusk run requests in another process. An in-memory SQLite
database and wrapping test transaction are not shared with that process. Use the
runner's supported persistent isolated test database and migration/truncation lifecycle.
Parallel test workers also need independent database and external-resource namespaces.

## Fake only the boundary not being tested

| Tool | What it establishes; important limit |
| --- | --- |
| `Queue::fake` | A job was pushed; does not execute the handler |
| `Bus::fake` | Dispatch/chain/batch contract; does not prove work completed |
| `Event::fake` | Event dispatch; prevents matching listeners from running |
| `Mail::fake` | Sent versus queued mailable; test rendered content separately |
| `Notification::fake` | Intended recipient/channel dispatch |
| `Storage::fake` | App-level file behavior; not remote disk permissions/URLs |
| `Http::fake` | Controlled upstream responses; pattern maps can leave unmatched requests real |
| Process fake | Controlled command results; not actual binary/OS behavior |

Do not fake the behavior under test. If a listener creates the required row, faking
its event prevents that behavior and cannot prove the workflow. Fake a relevant
subset or test the handler separately. Create fixtures before broadly faking events
when model boot/creation events are required for fixture integrity.

No-argument `Http::fake()` intercepts all HTTP calls with empty successful responses.
Use explicit patterns/response bodies for useful contract tests and
`Http::preventStrayRequests()` to catch unconfigured calls when supported. Verify the
correct client is intercepted; a direct third-party SDK may bypass Laravel's client.

Do not mock the incoming Request to simulate an HTTP feature test; submit input to
the test request. Set config values instead of mocking the configuration facade.
Use container test bindings/facade spies for real external dependencies, not Eloquent
query-chain mocks that duplicate implementation. Freeze/travel time for expiry rules
and restore it according to the runner's lifecycle.

## Assertions and meaningful limitations

JSON subset assertions allow extra keys. Use exact/path/missing-field assertions when
the public shape or secret exclusion matters. A status-only test can miss discarded
attributes, missing ownership, duplicate mail, and unregistered policy enforcement.

Laravel HTTP tests commonly bypass CSRF checks; ordinary feature-test success alone
does not prove browser CSRF setup. Faked dispatch does not test after-commit execution
or serialization. Transaction-based fixtures may defer callbacks until a commit that
never occurs; use a suitable integration setup when testing commit timing.

Prefer one principal request/action per feature test unless the behavior is an
intentional sequence. Follow framework lifecycle requirements when overriding setup
or teardown. Query-count assertions are useful only when a stable query budget is the
contract; do not make an incidental exact count into a brittle universal test.

## Run and report

Use the runtime from the repository (e.g. containerized Artisan). Start with the
affected suite/test filter; run related suites and configured format/static checks
as the change warrants. Inspect available scripts rather than inventing tools/flags.
Formatting checks do not prove type correctness; static analysis does not replace
behavior tests. Do not install a new analyzer solely for a small unrelated edit.

Report actual commands and outcomes concisely. If execution is unavailable, state
what was inspected and which behavior remains unverified. Existing failing tests do
not automatically authorize unrelated fixes, and a green fake-heavy test is not proof
that a real external integration works.

Sources: testing, HTTP/console/database tests, mocking, Dusk, factories, and fake-owning
API topics in [the source map](source-map.md).
