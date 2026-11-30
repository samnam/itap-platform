# Laravel Cashier (Paddle)

Source: https://laravel.com/docs/master/cashier-paddle

Raw: https://raw.githubusercontent.com/laravel/docs/master/cashier-paddle.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Paddle **Billing** subscriptions and overlay/inline checkout (Cashier Paddle **2.x**).
- **Pick Paddle** when you sell through Paddle’s checkout widget, need pause, or already have a Paddle vendor account (domain must be approved before production).
- **Pick [Cashier Stripe](billing.md)** for Stripe Checkout, Billing Portal, Setup Intents, SCA `IncompletePayment`, Stripe Tax.
- Still on **Paddle Classic** → Cashier Paddle **1.x**, not this page.

Review Paddle concept guides plus the [Cashier upgrade guide](https://github.com/laravel/cashier-paddle/blob/master/UPGRADE.md).

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/cashier-paddle` |
| Trait | `Laravel\Paddle\Billable` (User **or** Team, etc.) |
| Migrations | `--tag="cashier-migrations"` → `customers`, `subscriptions`, `subscription_items`, `transactions` |
| Env | `PADDLE_CLIENT_SIDE_TOKEN`, `PADDLE_API_KEY`, `PADDLE_WEBHOOK_SECRET`, `PADDLE_SANDBOX` |
| Optional | `PADDLE_RETAIN_KEY` (Paddle Retain only) |
| JS | `@paddleJS` in layout; `<x-paddle-button :checkout="$checkout">` |
| Currency display | `CASHIER_CURRENCY_LOCALE` (`ext-intl` if not `en`) |
| Webhook | `/paddle/webhook`; exclude CSRF `paddle/*` |
| Models | `Laravel\Paddle\Cashier::useSubscriptionModel` / `useTransactionModel` |

## Usage (compressed)

```shell
composer require laravel/cashier-paddle
php artisan vendor:publish --tag="cashier-migrations"
php artisan migrate
```

Local/staging: Paddle Sandbox + `PADDLE_SANDBOX=true` + Paddle test cards. Production: live vendor, `PADDLE_SANDBOX=false`, approved domain. Set Paddle’s **default payment link**. Load `@paddleJS` before `</head>`.

```php
use Laravel\Paddle\Billable;

class User extends Authenticatable
{
    use Billable;
}
```

```php
$middleware->preventRequestForgery(except: ['paddle/*']);
```

### Checkout

Define products/prices in Paddle (`pri_…`). `checkout()` creates a Paddle customer if needed.

```php
$checkout = $request->user()->checkout('pri_deluxe_album')
    ->returnTo(route('dashboard'));

$checkout = $request->user()->subscribe('pri_monthly')
    ->returnTo(route('home'));
```

```blade
<x-paddle-button :checkout="$checkout" class="px-8 py-4">
    Buy Product
</x-paddle-button>
```

Overlay is the default widget. Inline checkout is documented separately. Guest checkouts are supported. Custom data on checkout maps to your own Order/Cart IDs (not provided by Cashier). Price previews and discounts live on the checkout/preview APIs.

### Subscriptions

Webhooks keep local rows in sync (dashboard cancel included).

```php
$user->subscription()->swap('pri_456');
$user->subscription()->swapAndInvoice('pri_456');
$user->subscription()->noProrate()->swap('pri_456');
$user->subscription()->doNotBill()->swap('pri_456');
$user->subscription()->incrementQuantity();
$user->subscription()->updateQuantity(10);
$user->subscription()->charge('pri_123');          // next interval
$user->subscription()->chargeAndInvoice('pri_123'); // now
$user->subscription()->redirectToUpdatePaymentMethod();
$user->subscription()->pauseUntil(now()->plus(months: 1));
$user->subscription()->resume();
$user->subscription()->cancel();     // grace until period end
$user->subscription()->cancelNow();
$user->subscription()->stopCancelation();
```

Status: `subscribed()`, `recurring()`, `canceled()`, `onGracePeriod()`, `pastDue()`, `onTrial()`, `onPausedGracePeriod()`. Scopes: `valid`, `active`, `paused`, `pastDue`, …. `Cashier::keepPastDueSubscriptionsActive()` in `register()`. Past-due: cannot `swap` / `updateQuantity` until PM is updated.

Trials: set trial on the Paddle price (PM up front) or `createAsCustomer(['trial_ends_at' => …])` for a generic trial. `extendTrial()`, `activate()`.

**Canceled Paddle subscriptions cannot be resumed** — customer must subscribe again.

### Customers, money, webhooks

`createAsCustomer()`, customer defaults, `Cashier::findBillable`. Refunds: `$transaction->refund('reason')` or per-price amounts — **Paddle must approve**. Credits only for **manually-collected** transactions. `transactions` lists completed payments; invoice download via `Transaction`.

Webhook URL in Paddle: Customer Updated, Transaction Completed/Updated, Subscription Created/Updated/Paused/Canceled. Events: `Laravel\Paddle\Events\WebhookReceived` / `WebhookHandled` (`payload['event_type']`). Verify signatures (`PADDLE_WEBHOOK_SECRET`). Local: Ngrok, Expose, or Sail site sharing.

## Tips and tricks

- Overlay vs Stripe redirect: keep checkout on-page with `@paddleJS` + paddle-button.
- `returnTo()` after overlay; do not assume the DB is updated until the webhook.
- Multiple billable models are first-class (User and Team).
- Tests: manual billing-flow tests; CI may fake HTTP to Paddle (does not assert real Paddle responses).

## Pitfalls

- Wrong major: 2.x is Billing, 1.x is Classic.
- Forgetting `PADDLE_SANDBOX` or CSRF `paddle/*`.
- Production domain not approved by Paddle.
- Modifying a **paused** subscription (resume first).
- `lastPayment()` is `null` until webhooks sync.
- `ext-intl` missing for non-`en` locales.
- Stripe Cashier trait/namespace (`Laravel\Cashier\Billable`) will not work here.

## Short examples

```php
Route::get('/buy', function (Request $request) {
    $checkout = $request->user()->checkout('pri_deluxe_album')
        ->returnTo(route('dashboard'));

    return view('buy', ['checkout' => $checkout]);
});
```

```blade
Next payment: {{ $nextPayment->amount() }} due on {{ $nextPayment->date()->format('d/m/Y') }}
```
