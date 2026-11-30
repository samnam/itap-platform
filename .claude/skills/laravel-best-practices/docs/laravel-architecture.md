---
name: laravel-architecture
description: >-
  Choose and apply Laravel application architecture: feature-first slices as the
  default, Laravel type folders inside a feature, and a service class to move
  application logic out of controllers. Use when starting a Laravel app, adding
  a feature, placing a class, extracting a fat controller, or choosing between
  default Laravel folders, feature-first, and Clean Architecture. Do not use
  for generic PHP style, Eloquent query style, or naming tables
  (see laravel-best-practices.md).
# Copy this frontmatter into SKILL.md when turning this file into a skill.
# Suggested: disable-model-invocation: true
---

# Laravel architecture

Default: **feature-first slices**, using Laravel’s own class types inside each slice, plus a **service** when the controller would otherwise hold application logic.

This is not Clean Architecture. Do not add `Domain/`, ports, mappers, or repository interfaces unless the earned checks at the end of this file are already true.

Sources: [Laravel 13.x docs](https://laravel.com/framework/docs), especially [directory structure](https://laravel.com/framework/docs/13.x/structure.md), [controllers](https://laravel.com/framework/docs/13.x/controllers.md), [validation](https://laravel.com/framework/docs/13.x/validation.md), [container](https://laravel.com/framework/docs/13.x/container.md), [artisan](https://laravel.com/framework/docs/13.x/artisan.md), [queues](https://laravel.com/framework/docs/13.x/queues.md), [events](https://laravel.com/framework/docs/13.x/events.md). Companion coding rules: [laravel-best-practices.md](laravel-best-practices.md).

## Decide the architecture

Stop at the first line that fits.

```
Which layout?
- [ ] 1. Tiny throwaway (one or two screens, no reuse)?  -> Laravel default folders
- [ ] 2. Normal app / anything you will keep adding to?  -> Feature-first (this file)
- [ ] 3. This one slice has complex shared rules, several
        delivery channels, or a real second implementation?  -> Escalate THAT slice only
        toward Clean Architecture (see Escalation)
```

Line 2 is the default for this skill. Line 1 is the stock [app directory](https://laravel.com/framework/docs/13.x/structure.md) (`Http`, `Models`, `Providers`). Line 3 is rare; do not start there.

Laravel’s own rule that makes feature folders legal:

> You are free to organize your application however you like. Laravel imposes almost no restrictions on where any given class is located — as long as Composer can autoload the class.
> — [Directory structure](https://laravel.com/framework/docs/13.x/structure.md)

Laravel does **not** document DDD, Clean Architecture, `app/Features`, or `make:service`. It **does** document the types you put inside a feature, and it **does** say Http/Console are entry APIs, not the home of application logic.

## What Laravel already gives you (use these first)

Move work out of the controller with official types before inventing a new layer.

| Concern | Official type | Generator | Lives in the feature under |
| --- | --- | --- | --- |
| HTTP entry | Controller (resource or `--invokable`) | `make:controller` | `Http/Controllers/` |
| Shape + request authorize | Form Request | `make:request` | `Http/Requests/` |
| API shape | Eloquent API Resource | `make:resource` | `Http/Resources/` |
| HTTP filter | Middleware | `make:middleware` | `Http/Middleware/` |
| Model authz | Policy | `make:policy` | `Policies/` |
| Persistence | Eloquent model | `make:model` | `Models/` |
| Custom validation object | Rule | `make:rule` | `Rules/` |
| Slow / background work | Job | `make:job` | `Jobs/` |
| Decoupled side effect | Event + Listener | `make:event`, `make:listener` | `Events/`, `Listeners/` |
| Email | Mailable | `make:mail` | `Mail/` |
| Multi-channel notice | Notification | `make:notification` | `Notifications/` |
| CLI entry | Command | `make:command` | `Console/` |
| Application orchestration | Service class | none — create by hand | `Services/` |

Docs that define those exits: [validation](https://laravel.com/framework/docs/13.x/validation.md) (Form Requests so you “do not need to clutter your controller with any validation logic”), [controllers](https://laravel.com/framework/docs/13.x/controllers.md) (split fat resource controllers; `--invokable` for one complex action), [queues](https://laravel.com/framework/docs/13.x/queues.md), [events](https://laravel.com/framework/docs/13.x/events.md), [authorization](https://laravel.com/framework/docs/13.x/authorization.md).

A **service** is the extra piece this file adds. Laravel has no `make:service`, but Artisan docs tell you to keep commands light and **defer to application services**, and the container docs type-hint classes such as `App\Services\AppleMusic`. Treat a service as a plain, container-resolved PHP class.

## Feature-first top level

Folders scream **what the product does**, not what the code is.

```
app/
├── Features/
│   ├── Checkout/
│   ├── PasswordReset/
│   └── InvoiceExport/
├── Models/                 # only truly shared models (User, and similar)
├── Providers/
└── Http/                   # only global middleware / kernel-adjacent HTTP
```

Good slice names: `Checkout`, `PasswordReset`, `InvoiceExport`.
Bad slice names: `User`, `Api`, `Common`, `Admin` (a coat over many capabilities).

**Rules between slices**

- No slice imports another slice’s internals.
- Need data another slice owns → that slice exposes one public entry (a service or a small facade-like class). Prefer an event if A should only *react*.
- Share a mechanism (logger, HTTP client helper) early. Share a business rule only on the third same-reason copy.
- `User` stays in `app/Models` when it is the auth model. Do not dump all user-adjacent features into `Features/User`.

## Folders inside a feature

Do not pre-create the whole tree. Add a folder when you have a file that belongs there.

**Start flat** (new slice, a handful of files):

```
app/Features/Products/
├── ProductController.php
├── StoreProductRequest.php
├── Product.php
└── routes.php
```

No service yet: the controller would only `Product::create($request->validated())` and return. A forwarding service is unearned.

**Grow into Laravel type folders** when the root gets crowded (around 8 files) or a type has two or more files. Split by Laravel type, not by Clean Architecture layer (`Domain/` / `Data/` / `Http` as circles). `Http/` here means “this feature’s HTTP adapters”, which is what the [structure docs](https://laravel.com/framework/docs/13.x/structure.md) already call an API into the core.

Canonical map (create on demand):

```
app/Features/Checkout/
├── Http/
│   ├── Controllers/
│   │   └── CheckoutController.php
│   ├── Requests/
│   │   └── PlaceOrderRequest.php
│   ├── Resources/
│   │   └── OrderResource.php
│   └── Middleware/                 # only if this feature owns it
├── Services/
│   └── PlaceOrderService.php
├── Models/
│   ├── Order.php
│   └── Cart.php
├── Jobs/
│   └── CapturePayment.php
├── Events/
│   └── OrderPlaced.php
├── Listeners/
│   └── SendOrderReceipt.php
├── Mail/
│   └── OrderPlacedMail.php
├── Notifications/
├── Policies/
│   └── OrderPolicy.php
├── Rules/
├── Console/
│   └── ReplayFailedCheckouts.php
└── routes.php
```

If the feature itself becomes unreadable, split by **sub-capability** (`Checkout/Cart`, `Checkout/Payment`), each with the same on-demand type folders. Do not regroup into `domain/` / `data/` / `presentation/`.

**Namespace:** `App\Features\Checkout\Services\PlaceOrderService`. Composer’s `App\\` → `app/` PSR-4 mapping already covers this. No extra autoload entry.

**What stays outside features**

| Stay global | Why |
| --- | --- |
| `bootstrap/app.php`, `bootstrap/providers.php` | Composition root ([lifecycle](https://laravel.com/framework/docs/13.x/lifecycle.md), [providers](https://laravel.com/framework/docs/13.x/providers.md)) |
| `app/Providers/AppServiceProvider.php` | Bindings, gates; add more providers when this file gets large |
| `routes/web.php` / `routes/api.php` | Require or `then()`-load feature `routes.php` files |
| `app/Http/Middleware` used on every request | Kernel-wide |
| `database/migrations`, `database/factories` | Laravel’s database tree |
| `resources/views`, `resources/js` | Views may use `resources/views/checkout/` mirroring the slice |

## The service — move logic out of the controller

### When to add one

Add a service when **any** of these is true:

- The controller method would do more than: authorize, call one model/query, return a response.
- The same work must run from HTTP **and** an Artisan command, job, or listener ([artisan](https://laravel.com/framework/docs/13.x/artisan.md): keep commands light, defer to services).
- There are several steps: load, decide, persist, dispatch side effects.
- A file upload, payment call, or other side effect would sit in the controller.

Do **not** add a service that only forwards `Model::create($validated)`.

### What it is allowed to do

- Orchestrate one use case (`PlaceOrderService`, not a god `OrderService`).
- Talk to Eloquent models it owns (queries, `create`, relationships). Prefer scopes on the model for repeated filters.
- Dispatch jobs and events; send mail/notifications **or** raise an event and let a listener do it when other slices must react.
- Call other feature-public services, not their internals.
- Take **validated primitives, DTOs, or Eloquent models**. Not `Illuminate\Http\Request`. Not redirects, status codes, or JSON.

### What it must not do

| Keep out of the service | Put it here instead |
| --- | --- |
| Presence / format validation | Form Request |
| “Can this user do this to this model?” | Policy / FormRequest `authorize()` |
| HTTP redirects, `view()`, `JsonResource` | Controller |
| Raw SQL as the default | Eloquent on `Models/` |
| Wrapper methods whose only job is to hide Eloquent | Delete the wrapper; use the model |
| Business rules copied into Blade or the FormRequest only | Named method on the service or a small pure function next to it |

### Controller stays an HTTP adapter

The [structure docs](https://laravel.com/framework/docs/13.x/structure.md) treat `Http` as an API into the core. The controller type-hints the Form Request and the service; the container injects both ([container](https://laravel.com/framework/docs/13.x/container.md), [controllers](https://laravel.com/framework/docs/13.x/controllers.md)).

```php
namespace App\Features\Checkout\Http\Controllers;

use App\Features\Checkout\Http\Requests\PlaceOrderRequest;
use App\Features\Checkout\Http\Resources\OrderResource;
use App\Features\Checkout\Services\PlaceOrderService;

class CheckoutController
{
    public function store(PlaceOrderRequest $request, PlaceOrderService $placeOrder)
    {
        $this->authorize('create', Order::class);

        $order = $placeOrder->handle(
            $request->user(),
            $request->validated(),
        );

        return OrderResource::make($order);
    }
}
```

```php
namespace App\Features\Checkout\Services;

use App\Features\Checkout\Events\OrderPlaced;
use App\Features\Checkout\Models\Cart;
use App\Features\Checkout\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PlaceOrderService
{
    public function handle(User $buyer, array $payload): Order
    {
        $cart = Cart::query()->ownedBy($buyer)->with('lines')->firstOrFail();

        if ($cart->total() > $buyer->order_limit) {
            throw ValidationException::withMessages([
                'cart' => __('checkout.over_limit'),
            ]);
        }

        $order = Order::query()->createFromCart($cart, $payload);

        OrderPlaced::dispatch($order);

        return $order;
    }
}
```

Same service from a command (the reason Laravel mentions services):

```php
public function handle(PlaceOrderService $placeOrder): int
{
    $placeOrder->handle(
        User::query()->findOrFail($this->argument('user')),
        ['source' => 'cli'],
    );

    return self::SUCCESS;
}
```

### Naming

| Prefer | Avoid |
| --- | --- |
| `PlaceOrderService` — one use case | `OrderService` that stores, refunds, and exports |
| `handle()`, `place()`, `export()` | `process()`, `execute()`, `doOrder()` |
| Inject the concrete service | `OrderServiceInterface` with one implementation |

Constructor-promote collaborators (`protected InvoiceGateway $invoices`). Do not `app(PlaceOrderService::class)` inside the class. Bind an interface in a provider only when a second implementation exists now.

### Pure decisions inside the service

If `handle()` grows `if`/`else` policy, extract a **pure function or class next to the service** (`DecideOrder.php`) that takes values and returns a decision. The service stays the imperative shell: load → decide → save → dispatch. Do not create `Domain/Actions` for that unless you have escalated the slice.

## Wiring (composition root)

- Feature routes: `require` the feature `routes.php` from `routes/web.php` or `routes/api.php`, or register the path in `bootstrap/app.php` `withRouting()`. Keep route files free of application logic.
- Event / command discovery for feature folders (same mechanism the docs show for `app/Domain/...` in [events](https://laravel.com/framework/docs/13.x/events.md) and [artisan](https://laravel.com/framework/docs/13.x/artisan.md)):

```php
->withEvents(discover: [
    __DIR__.'/../app/Features/*/Listeners',
])
->withCommands([
    __DIR__.'/../app/Features/*/Console',
])
```

- Providers: default `AppServiceProvider`. Add `CheckoutServiceProvider` only when this feature has several bindings. `register()` is for container bindings only; `boot()` is everything else ([providers](https://laravel.com/framework/docs/13.x/providers.md)).
- Concrete services need **no** binding. The container auto-resolves them ([container](https://laravel.com/framework/docs/13.x/container.md)).

## Tests

| What | How |
| --- | --- |
| HTTP shape, 422, authz, status | Feature / HTTP test through the route |
| Orchestration and policy in the service | Unit test the service with the database or an in-memory SQLite connection |
| Pure `Decide*` | Unit test, no Laravel HTTP, no container |
| Job / listener | Queue / event fake, or a small isolated test |

Do not boot HTTP to prove a total or a limit rule.

## Escalation (one slice, not the app)

Climb toward Clean Architecture **inside this feature only** when several are already true:

- Rules are the product (pricing, ledger, compliance) and keep growing.
- HTTP, CLI, and jobs must share those exact rules.
- More than one team owns the same rules.
- A second real implementation exists now (not “we might swap the database”).

Then: ports in the inner circle, Eloquent only in adapters, actions that do not type-hint `Request`. Until then, the tree in this file is enough.

De-escalate if every port has one implementation and the action only forwards `save()`.

## Do not

- Do not start with `Domain/Entities` + `Domain/Repositories` + `Data/Mappers` on a CRUD screen.
- Do not keep a global `app/Http/Controllers` **and** `app/Features/*/Http/Controllers` for the same app without a migration plan. Pick features as the home for new HTTP classes.
- Do not put application logic in `routes/*.php`.
- Do not read `env()` in a service; use `config()` ([configuration](https://laravel.com/framework/docs/13.x/configuration.md)).
- Do not wrap Eloquent in a repository “for architecture.”
- Do not replace Policies, Jobs, or Events with methods on a god service.
- Do not fight Blade, Eloquent, or Form Requests at the HTTP/persistence edge. Use them fully there.

## Placement gate

Where does this new class go? Stop at the first match.

```
- [ ] 1. Global middleware, auth User, provider, migration?     -> default Laravel tree
- [ ] 2. HTTP adapter (controller, FormRequest, resource)?      -> Features/{Slice}/Http/...
- [ ] 3. Orchestrates a use case / would fatten a controller?   -> Features/{Slice}/Services/
- [ ] 4. Official Laravel type (Job, Event, Policy, Mail, …)?   -> matching folder in the slice
- [ ] 5. Eloquent model owned by this slice?                    -> Features/{Slice}/Models/
- [ ] 6. Pure decision extracted from a service?                -> file beside the service
- [ ] 7. Needed by three slices for the same reason?            -> shared module with an owner
- [ ] 8. None of the above?                                     -> leave it in the slice that uses it
```

## Self-check before delivery

1. Top-level `app/Features` names: would a product person recognize them?
2. New HTTP code: Form Request for validation? Policy for model authz? Controller only maps HTTP ↔ service?
3. New service: more than a one-line Eloquent forward? No `Request` / `redirect()` inside?
4. Side effects: Job or Event+Listener, not a 40-line controller method?
5. Folders: created only for types that have files? No empty `Domain/` tree?
6. Same work from CLI: command injects the service?
7. This slice: still feature-first, or did you escalate without evidence?

If a check fails, fix placement before adding more types.
