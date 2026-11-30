# Coding conventions

Use for implementation and style review. Defaults yield to established conventions;
correctness and security constraints do not become optional style preferences.

## Contents

- Laravel-shaped code
- Resolve competing prescriptions
- Naming and types
- Data clarity
- Presentation and reuse

## Laravel-shaped code

Use framework routing, validation, authorization, hashing, storage, HTTP, queues, and
testing facilities when they fit. Preserve established packages. Keep classes cohesive;
extract meaningful decisions, not every branch or short method. Simple controller
queries are valid; reusable queries belong in scopes/query objects, workflows in
services. “Fat models” does not mean all payments, HTTP state, and orchestration live
on a model. Prefer public extension points; check legitimate existing overrides for
signature and upgrade compatibility.

## Resolve competing prescriptions

| Question | Default and exception |
| --- | --- |
| Form Request or inline validation? | Prefer Form Requests for nontrivial/reused rules and request authorization. Inline validation is documented and suits small endpoints/existing patterns. Validate all untrusted fields used. |
| Service for every controller? | No; extract multistep, reused, side-effecting workflows. Keep simple CRUD direct. |
| Eloquent or Query Builder/SQL? | Eloquent for records/relationships; Query Builder for bulk/reporting/set-based work; parameterized SQL when clearer for a verified query. |
| Collections or arrays? | Collections for readable pipelines; arrays for payloads/config/simple data. Avoid gratuitous conversions. |
| DI or `new Model`? | Static model queries, relationships, and `new Model` are normal. Inject collaborators, not empty models solely to avoid `new`. |
| Mass assignment or individual properties? | Both valid with explicit writable fields and trusted ownership. Mass assignment needs model allowlists; direct assignment still needs field authorization. |
| Helpers/facades/injection? | Follow project clarity; use DI for meaningful dependencies. Facades/helpers are normal Laravel APIs. |
| PHPDoc? | Retain generics, array shapes, units, invariants, and rationale unavailable in native types. Remove comments that only repeat code. |
| Constants/config/translations? | Enums/constants for repeated closed business vocabulary; config for environmental choices; translations for localized copy. One-off keys need not become constants. |
| Branches or helpers? | Extract a named concept when useful; straightforward branching is not a defect. |

## Naming and types

Use the project's formatter and nearby naming. Otherwise:

| Element | Default |
| --- | --- |
| Classes/models/controllers | Singular PascalCase, e.g. `InvoiceController` |
| Methods/variables | camelCase; business verbs for actions |
| Tables/columns | Plural snake_case tables; snake_case columns |
| Keys | `id`, `{related_model}_id`; respect UUID/ULID/custom schemas |
| Relationships | Singular for one record, plural for collections |
| Pivot table | Alphabetical singular model names unless explicitly configured |
| Resource actions | index/create/store/show/edit/update/destroy as applicable |
| Route names | Unique dotted names; preserve local hyphen/snake-case choice |
| Requests | Intent-specific, e.g. `StoreInvoiceRequest` |
| Service/action | Business use case, not an unrelated-method container |
| Tests | Existing Pest/PHPUnit naming/discovery; no cosmetic renaming |

Do not redeclare default table/key/timestamp configuration without need. Use accurate
types supported by the PHP version: a redirect returns a response, not `string`.
Do not introduce `strict_types` or `final` everywhere as unrelated cleanup. Retain
useful generic annotations for static analysis.

## Data clarity

Explicit request access is preferable when dynamic properties could confuse route
parameters, input, or files. Use the supported validated-data API. Avoid shortening
code at the cost of a clear contract.

Normalize dates at boundaries and cast model dates. Distinguish instants, local dates,
business schedules, and durations. Use a consistent storage timezone, commonly UTC;
format at presentation/API boundaries. Carbon is idiomatic; immutable values and
serialized date strings are valid when contracts require them. Money needs a
currency-aware minor-unit or decimal representation, not binary floating point.

Read `env()` in configuration and `config()` in application code. With cached config,
`.env` is not loaded, but system environment variables may still be visible; avoid
claiming every `env()` call returns `null`.

## Presentation and reuse

Keep queries/business workflows out of Blade. Presentation conditionals and supported
inline component scripts/styles are valid. Move substantial reusable frontend logic
into the project's assets; do not break Livewire/Alpine conventions with an absolute
ban on JavaScript in templates. Encode values safely for their actual HTML/JS context.

Use scopes for repeated predicates representing the same rule and components/partials
for repeated presentation. Textual similarity alone does not earn a shared abstraction.

Sources: supplied best-practices and architecture guidance; official validation,
Eloquent, Blade, configuration, and testing topics in [the source map](source-map.md).
