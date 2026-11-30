# Packages (app)

Source: [Laravel master docs — Packages](https://laravel.com/docs/master)

Master is the upcoming-release documentation branch. APIs can still change. These files compress first-party **application** packages (billing, auth backends, search, realtime) — not a full copy.

| File | Official page | Use when |
| --- | --- | --- |
| [billing.md](billing.md) | [Cashier Stripe](https://laravel.com/docs/master/billing) | Stripe subscriptions, Checkout, invoices, SCA |
| [cashier-paddle.md](cashier-paddle.md) | [Cashier Paddle](https://laravel.com/docs/master/cashier-paddle) | Paddle Billing overlay checkout, pause, MoR-style Paddle |
| [fortify.md](fortify.md) | [Fortify](https://laravel.com/docs/master/fortify) | Headless login / register / 2FA / password reset routes |
| [folio.md](folio.md) | [Folio](https://laravel.com/docs/master/folio) | Page-based Blade routing from `resources/views/pages` |
| [passport.md](passport.md) | [Passport](https://laravel.com/docs/master/passport) | Full OAuth2 server (third-party clients, grants, scopes) |
| [pennant.md](pennant.md) | [Pennant](https://laravel.com/docs/master/pennant) | Feature flags with stored, scoped values |
| [precognition.md](precognition.md) | [Precognition](https://laravel.com/docs/master/precognition) | Live frontend validation without duplicating rules |
| [prompts.md](prompts.md) | [Prompts](https://laravel.com/docs/master/prompts) | Interactive CLI forms in Artisan commands |
| [sanctum.md](sanctum.md) | [Sanctum](https://laravel.com/docs/master/sanctum) | SPA cookies, mobile/API personal access tokens |
| [scout.md](scout.md) | [Scout](https://laravel.com/docs/master/scout) | Full-text search on Eloquent models |
| [socialite.md](socialite.md) | [Socialite](https://laravel.com/docs/master/socialite) | OAuth *client* login (GitHub, Google, …) |
| [reverb.md](reverb.md) | [Reverb](https://laravel.com/docs/master/reverb) | First-party WebSocket server for broadcasting |

Sibling picks (official docs):

- **Sanctum vs Passport:** SPA, mobile, or API tokens → Sanctum. You *must* speak OAuth2 to third-party apps → Passport.
- **Fortify vs Sanctum:** Not competitors. Fortify = registration / login / reset / 2FA routes. Sanctum = session cookies and tokens for an *existing* user.
- **Stripe vs Paddle:** `laravel/cashier` (Stripe Checkout, Billing Portal, SCA). `laravel/cashier-paddle` (Paddle Billing overlay, pause; not Paddle Classic).
- **Socialite vs Passport:** Socialite *consumes* OAuth providers. Passport *is* an OAuth2 server.
- **Scout drivers:** `database` is enough for most apps; Algolia / Meilisearch / Typesense for typo-tolerance, facets, geo at scale.

Raw sources: [billing.md](https://raw.githubusercontent.com/laravel/docs/master/billing.md), [cashier-paddle.md](https://raw.githubusercontent.com/laravel/docs/master/cashier-paddle.md), [fortify.md](https://raw.githubusercontent.com/laravel/docs/master/fortify.md), [folio.md](https://raw.githubusercontent.com/laravel/docs/master/folio.md), [passport.md](https://raw.githubusercontent.com/laravel/docs/master/passport.md), [pennant.md](https://raw.githubusercontent.com/laravel/docs/master/pennant.md), [precognition.md](https://raw.githubusercontent.com/laravel/docs/master/precognition.md), [prompts.md](https://raw.githubusercontent.com/laravel/docs/master/prompts.md), [sanctum.md](https://raw.githubusercontent.com/laravel/docs/master/sanctum.md), [scout.md](https://raw.githubusercontent.com/laravel/docs/master/scout.md), [socialite.md](https://raw.githubusercontent.com/laravel/docs/master/socialite.md), [reverb.md](https://raw.githubusercontent.com/laravel/docs/master/reverb.md).
