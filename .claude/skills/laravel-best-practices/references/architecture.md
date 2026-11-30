# Architecture and placement

Use when choosing placement, extracting workflows, or moving classes. Feature-first
is this skill's default for a new growing app, not a Laravel requirement.

## Contents

- Choose structure
- Feature organization
- Assign responsibilities
- Contracts and authorization
- Between features
- Container and providers
- Wiring checklist for moved classes
- Escalation and migration

## Choose structure

| Situation | Decision |
| --- | --- |
| Existing coherent architecture | Extend it; change structure only within scope |
| User invokes `/slice-architecture`, or the project follows it | Its structure wins: actors, slices, pure Rules, concrete repositories, owner facades — no services |
| Small app/prototype with no chosen layout | Stock Laravel folders |
| New growing app with no chosen layout | Feature-first slices using Laravel types |
| Capability with complex rules or real isolation needs | Strengthen that slice; extract pure rules/ports when earned |
| Explicit or established Clean Architecture | Respect its dependency direction; place Eloquent at the chosen boundary |

A second implementation is not the only justification for an interface. A volatile
external boundary, independent package contract, or domain isolation can justify one
with a single implementation. Do not generate an interface per class.

## Feature organization

Name slices by recognizable capabilities: `Checkout`, `InvoiceExport`, `PasswordReset`.
A catalog feature named `Products` is reasonable too. Avoid ambiguous catchalls such
as `Common`. The authenticated `User` model may stay shared in `app/Models`.

Start small slices flat. Add type folders when navigation benefits; do not use a fixed
file-count threshold. This illustrative tree is not a scaffold to create in full:

```text
app/
  Features/
    Checkout/
      Http/Controllers/
      Http/Requests/
      Http/Resources/
      Services/
      Models/
      Policies/
      Jobs/
      Events/
      Listeners/
      routes.php
  Models/
  Providers/
```

Rules, mailables, notifications, and commands can live in their owning slice. Split
large features by sub-capability before inventing domain/data/presentation layers.
Keep migrations, factories, bootstrap files, and frontend resources in existing
conventional locations unless the project has a working alternative. Create folders
only for actual files. The usual `App\\` to `app/` mapping covers feature namespaces;
verify the actual Composer mapping. Autoloadability does not imply discovery.

## Assign responsibilities

| Concern | Place |
| --- | --- |
| Input shape/normalization | Form Request or established validation boundary |
| Actor permission | Policy/gate, enforced at the appropriate entry point/use case |
| HTTP output/status | Controller and API Resource/view |
| Repeated query predicates | Eloquent scope; query object for complex reusable queries |
| Persistence, relationships, local model behavior | Eloquent model/query builder |
| Multi-step application workflow | Focused service/action |
| Pure calculation/decision | Pure function/class close to its use case |
| Retryable background execution | Job invoking workflow code where reuse helps |
| Reaction to a completed fact | Event/listener for independent consumers |
| Binding and framework registration | Provider/existing composition root |

An authorized simple CRUD action may call Eloquent directly. Do not hide one
`create()` in a forwarding service. Extract a service for multistep decisions,
integration work, or a workflow shared by HTTP, CLI, and jobs. A pragmatic feature
service may use Eloquent directly; a framework-independent domain layer may not.

Prefer `PlaceOrderService` or the project's `PlaceOrder` action convention. Meaningful
verbs and conventional `handle()`/`execute()` are all valid. Do not rename consistent
APIs for suffix/verb preferences.

## Contracts and authorization

Pass explicit inputs: validated arrays, typed values, DTOs, IDs, models, and actor.
Add a DTO when a stable typed contract or repeated translation earns it. Return
results/models rather than redirects, views, or `JsonResource`. Define failures.

Format validation belongs at boundaries. Business invariants belong in reusable
workflow/model code so HTTP, CLI, and jobs obey them. A Form Request cannot be the
only enforcement point for a reusable business rule.

Keep permission definitions in policies. A use case exposed through multiple
user-driven entry points must enforce policy with an explicit actor, or have a
documented, tested authorized-caller contract at every entry point. Jobs and system
commands need an explicit system/actor policy. Do not rely on ambient `auth()` outside
HTTP. Recheck mutable business state when a delayed job runs if the operation needs it.

Laravel-coupled services may use Laravel exceptions when consistent with the project.
Pure domain layers should use domain results/exceptions translated by adapters.
Independence from HTTP does not mean absence of failure reporting.

## Between features

Use a stable public service/contract for cross-feature commands/queries. Use events
for reactions when the caller does not need an immediate result. Do not import a
chain of another feature's internals or use asynchronous events to enforce an
invariant that must hold immediately.

Shared models/infrastructure need explicit ownership. Extract business rules when
callers share the same contract and reason to change; a rigid “third copy” rule must
not delay correcting inconsistent security rules. Superficial repetition alone does
not justify a shared abstraction.

## Container and providers

- Inject behavioral/configured collaborators. Concrete classes with resolvable
  constructors usually need no binding; interfaces/scalars/custom construction may.
- Bind at the composition root. Avoid scattered `app()` lookups in business code;
  Laravel facades are still valid framework APIs.
- `register()` binds services; `boot()` registers behavior needing registered services,
  such as policies, observers, and views.
- Transient services suit ordinary stateless work. Scoped bindings suit per-request
  or per-job state. Singletons can span requests/jobs; never capture tenant, actor,
  request, or other lifecycle-specific state in them.
- `new` is valid for values, DTOs, events, exceptions, and unsaved models. DI is not
  a ban on object construction.
- Deferred providers suit binding-only services; startup routes/listeners must not
  depend on a provider that is loaded only when an unrelated service is resolved.

## Wiring checklist for moved classes

Modern skeletons commonly use `bootstrap/app.php` and `bootstrap/providers.php`;
older/upgraded projects may retain kernels/provider registration elsewhere.

| Surface | Verify |
| --- | --- |
| Routes | Loaded once with intended prefixes/names/middleware; `require` inside `web.php` inherits its group |
| API | Actual API registration exists; do not run an installer just because a file is absent |
| Listeners | Custom discovery paths or explicit listeners; preserve existing discovery paths and avoid duplicates |
| Commands | Custom directories/classes registered using supported mechanism |
| Policies | Discovery works or model/policy pair registered with `Gate::policy` |
| Factories | Model-to-factory and factory-to-model resolution both work |
| Providers | Registered in the actual application provider list |
| Bindings | Route imports, nested scope, policy and explicit binding callbacks updated |
| Stored names | Morph types, queued payloads, cached routes/events, serialized class names remain compatible |

Supported builder versions offer `withEvents(discover: [...])` and `withCommands([...])`.
Verify paths and accepted arguments; do not assume all discovery mechanisms support
wildcards. Use an explicit factory mapping such as supported `newFactory()` when
convention cannot resolve a feature model. Autoloading alone cannot fix these links.

Inspect registrations and exercise affected routes, policies, commands, and factories.
Compilation does not prove Laravel will discover a class.

## Escalation and migration

Extract pure rules when branching obscures orchestration; introduce ports where
external volatility or independence benefits the feature. Keep escalation local
unless the user requests a broader migration. Move one coherent capability with its
wiring. Temporary coexistence of stock/feature folders is valid during migration;
define the destination of new code and leave unrelated classes alone.

Sources: supplied architecture guidance and official structure, container, providers,
authorization, events, Artisan, factories topics in [the source map](source-map.md).
