# Laravel Cashier (Stripe)

Source: https://laravel.com/docs/master/billing

Raw: https://raw.githubusercontent.com/laravel/docs/master/billing.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Recurring Stripe subscriptions, coupons, quantities, trials, invoice PDFs, Checkout, Customer Billing Portal.
- **Pick Stripe (this package)** when you already run Stripe, need Setup Intents / Payment Intents, SCA (`IncompletePayment`), Stripe Tax, or a hosted billing portal.
- **Pick [Cashier Paddle](cashier-paddle.md)** (`laravel/cashier-paddle`) for Paddle Billing overlay checkout and Paddle’s vendor/tax flow. Different package, trait, and tables. Paddle Classic is Cashier Paddle **1.x**, not this page.

Cashier 16 pins Stripe API `2025-06-30.basil`. Review the [upgrade guide](https://github.com/laravel/cashier-stripe/blob/16.x/UPGRADE.md) on major bumps.

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/cashier` |
| Trait | `Laravel\Cashier\Billable` on the billable model (usually `User`) |
| Config | Optional `php artisan vendor:publish --tag="cashier-config"` |
| Migrations | `--tag="cashier-migrations"` — columns on `users`, plus `subscriptions` / `subscription_items` |
| Env | `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` (required for signature checks) |
| Currency | `CASHIER_CURRENCY` (default USD), `CASHIER_CURRENCY_LOCALE` (`ext-intl` if not `en`) |
| Taxes | `Cashier::calculateTaxes()` in `AppServiceProvider::boot` (needs synced address / tax ID) |
| Webhook | `/stripe/webhook`; `php artisan cashier:webhook` |
| Logger | `CASHIER_LOGGER`; SCA emails: `CASHIER_PAYMENT_NOTIFICATION` |
| Custom models | `Cashier::useCustomerModel`, `useSubscriptionModel`, `useSubscriptionItemModel` |

## Usage (compressed)

Install, publish migrations, migrate, add `Billable`, set keys, exclude CSRF for `stripe/*`, register the Stripe webhook (or `cashier:webhook`).

```shell
composer require laravel/cashier
php artisan vendor:publish --tag="cashier-migrations"
php artisan migrate
```

```php
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use Billable;
}
```

```php
$middleware->preventRequestForgery(except: ['stripe/*']);
```

Default billable is `App\Models\User`. Other models: `Cashier::useCustomerModel(User::class)` and edit published migrations. MySQL `stripe_id` should be case-sensitive (`utf8_bin`).

### Checkout (recommended path)

Define Stripe Products/Prices first. `checkout()` creates the Stripe customer if needed.

```php
return $request->user()->checkout([$stripePriceId => $quantity], [
    'success_url' => route('checkout-success'),
    'cancel_url' => route('checkout-cancel'),
]);

return $request->user()
    ->newSubscription('default', 'price_basic_monthly')
    ->trialDays(5)
    ->allowPromotionCodes()
    ->checkout(['success_url' => route('ok'), 'cancel_url' => route('cancel')]);
```

Pass `metadata` and `{CHECKOUT_SESSION_ID}` on success, then `Cashier::stripe()->checkout->sessions->retrieve($sessionId)`. Portal: `$user->redirectToBillingPortal(route('dashboard'))` / `billingPortalUrl()`.

### Subscriptions without Checkout

First argument to `newSubscription` is an **internal type** (`default`) — no spaces, never rename. Second is a Stripe price ID.

```php
$user->newSubscription('default', 'price_monthly')->create($paymentMethod);
$user->newSubscription('default', 'price_monthly')->createAndSendInvoice();
$user->newSubscription('default', 'price_monthly')->add(); // existing default PM
$user->subscription('default')->swap('price_yearly');
$user->subscription('default')->swapAndInvoice('price_yearly');
$user->subscription('default')->cancel(); // ends_at = period end; subscribed() stays true on grace
$user->subscription('default')->cancelNow();
$user->subscription('default')->resume(); // only while onGracePeriod()
```

Status: `subscribed()`, `subscribedToProduct()`, `subscribedToPrice()`, `onTrial()`, `recurring()`, `canceled()`, `onGracePeriod()`, `hasIncompletePayment()`. Multiple products: pass a price array. Multiple subscriptions: different types (`swimming`). Quantity: `incrementQuantity` / `decrementQuantity` / `updateQuantity`. `noProrate()` before `swap` does **not** apply to `swapAndInvoice`.

Trials: `trialDays()` / `trialUntil()` with a PM up front; or set `trial_ends_at` on the user for a generic trial (no PM).

### Customers, PMs, charges

`createAsStripeCustomer()`, `createOrGetStripeCustomer()`, `asStripeCustomer()`, `updateStripeCustomer()`, `syncStripeCustomerDetails()` (hook `updated` + `hasStripeId()`). Override `stripeName` / `stripeEmail` / `stripePhone` (20 chars) / `stripeAddress`. Balances: `creditBalance` / `debitBalance`. Tax IDs: `createTaxId('eu_vat', 'BE0123456789')`.

Subscriptions need Setup Intents (`createSetupIntent` + Stripe.js `confirmCardSetup`). Single charges need a **fresh** PM via `createPaymentMethod` — Stripe forbids using the stored default PM for one-off `charge()`. Amounts are in the **smallest currency unit**. `invoicePrice`, `tabPrice` + `invoice()`, `refund()`. Incomplete SCA: catch `Laravel\Cashier\Exceptions\IncompletePayment`. Enable `invoice.payment_action_required` and `Notifiable` for off-session confirm emails.

### Webhooks

Default handler: cancel on too many failed charges, customer/subscription/PM updates. Enable: `customer.subscription.{created,updated,deleted}`, `customer.{updated,deleted}`, `payment_method.automatically_updated`, `invoice.payment_action_required`, `invoice.payment_succeeded`. Listen `WebhookReceived` / `WebhookHandled`. Set `STRIPE_WEBHOOK_SECRET`.

## Tips and tricks

- Keep DB in sync via webhooks; portal cancels are not enough without them.
- `Cashier::stripe()` for raw `StripeClient` (`prices->all()`, Checkout sessions).
- `asStripeSubscription()` / `updateStripeSubscription()` when Cashier has no wrapper.
- `cashier:webhook --url`, `--api-version`, `--disabled`.
- Tests: hit Stripe **test** API (`STRIPE_SECRET` in `phpunit.xml`); do not mock Cashier’s HTTP. Use Stripe test cards.

## Pitfalls

- Missing `STRIPE_WEBHOOK_SECRET` or CSRF exception for `stripe/*` → silent desync / 419.
- Default PM is invoice/subscription only — not `charge()`.
- Do not let subscribers delete their default PM.
- `incomplete` / `past_due` is not `subscribed()` until SCA completes (webhook activates it).
- `expires`/status live in Stripe objects; local columns can lag without webhooks.
- Locales other than `en` need `ext-intl`.
- Charge amounts: dollars → pennies.

## Short examples

```php
if ($user->subscribed('default')) { /* … */ }

$user->newSubscription('default', ['price_monthly', 'price_chat'])->create($pm);

try {
    $user->charge(1000, $paymentMethodId);
} catch (\Laravel\Cashier\Exceptions\IncompletePayment $e) {
    if ($e->payment->requiresConfirmation()) { /* redirect to Stripe confirm */ }
}
```
