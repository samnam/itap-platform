# Starter Kits

Source: https://laravel.com/docs/master/starter-kits

## When to use

Scaffold auth (login, register, password reset, email verify, 2FA) with React, Svelte, Vue, or Livewire. Optional WorkOS AuthKit. Not required; a plain `laravel new` app is valid.

## Core API / commands / config

| Command | Purpose |
| --- | --- |
| `composer global require laravel/installer` | Installer CLI |
| `laravel new my-app` | Create app; prompt for kit (or WorkOS variant) |
| `laravel new my-app --using=example/starter-kit` | Community kit from Packagist |
| `npm install && npm run build` | Frontend deps + production build |
| `composer run dev` | Dev server |
| `npm run build:ssr` | Inertia SSR bundle (React/Svelte/Vue) |
| `composer dev:ssr` | App + Inertia SSR locally |
| `php artisan route:list` | List Fortify and other routes |
| `php artisan vendor:publish --tag=laravel-mail` | Mail HTML/CSS views |

Auth is [Laravel Fortify](https://laravel.com/docs/master/fortify). Features in `config/fortify.php`. Actions in `app/Actions/Fortify/`. Rate limits in `FortifyServiceProvider` via `RateLimiter::for('login', ...)`.

| Fortify route | Methods |
| --- | --- |
| `/login` | GET form, POST auth |
| `/logout` | POST |
| `/register` | GET form, POST create |
| `/forgot-password` | GET form, POST link |
| `/reset-password/{token}` | GET form |
| `/reset-password` | POST update |
| `/email/verify` | GET notice |
| `/email/verify/{id}/{hash}` | GET verify |
| `/email/verification-notification` | POST resend |
| `/user/confirm-password` | GET/POST |
| `/two-factor-challenge` | GET/POST |

`Features::registration()`, `resetPasswords()`, `emailVerification()`, `twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])`.

**Actions:** `CreateNewUser.php`, `ResetUserPassword.php`, `PasswordValidationRules.php`.

**WorkOS `.env`:** `WORKOS_CLIENT_ID`, `WORKOS_API_KEY`, `WORKOS_REDIRECT_URL="${APP_URL}/authenticate"`. Also set homepage URL in the WorkOS dashboard (post-logout). Account required; free up to 1 million MAU.

**Kits**

| Kit | Stack | UI | Frontend root |
| --- | --- | --- | --- |
| React | Inertia 2, React 19, TS, Tailwind 4 | shadcn/ui | `resources/js` |
| Svelte | Inertia 2, Svelte 5, TS, Tailwind | shadcn-svelte | `resources/js` |
| Vue | Inertia 2, Vue 3 Composition, TS, Tailwind | shadcn-vue | `resources/js` |
| Livewire | Livewire 4, Tailwind | Flux UI | `resources/views` |

Layouts: app sidebar (default) or header; sidebar `variant`: `sidebar` / `inset` / `floating`; auth: `simple` / `card` / `split`.

Add shadcn: `npx shadcn@latest add switch` (React → `resources/js/components/ui/switch.tsx`); `npx shadcn-svelte@latest add switch`; `npx shadcn-vue@latest add switch`.

## Usage (compressed)

Pick a kit in `laravel new`. All kit code lives in your app; customize freely. There is no kit “upgrade” channel.

**Inertia JS trees:** `components/`, `layouts/`, `lib/`, `pages/`, `types/` (React also `hooks/`; Vue `composables/`; Svelte runes in `lib/`). Switch app layout in `app-layout.tsx` / `AppLayout.svelte` / `AppLayout.vue`. Auth layout in `auth-layout.tsx` / `AuthLayout.svelte` / `AuthLayout.vue`. Sidebar variant on `app-sidebar` / `AppSidebar`.

**Livewire tree:** `resources/views/components`, `flux`, `layouts`, `pages`, `partials`, plus `dashboard.blade.php` and `welcome.blade.php`. Header layout: `x-layouts::app.header` and `flux:main container`. Auth: `x-layouts::auth.split` in `layouts/auth.blade.php`.

Disable a Fortify feature by removing it from `features`. On React/Svelte/Vue also delete Wayfinder route imports for that feature or the JS build fails.

Email verification: `User` implements `MustVerifyEmail`; protect routes with `auth` + `verified`. Not used on WorkOS kits. WorkOS: prefer social / passkeys / Magic Auth / SSO; disable Email+Password in AuthKit; match session idle timeout to Laravel (often two hours).

Community kits: publish on Packagist; list env keys in `.env.example`; post-create scripts in `composer.json` `post-create-project-cmd`.

## Tips and tricks

- Use WorkOS when you need social, passkeys, magic links, or SSO without storing passwords.
- `composer dev:ssr` is the local Inertia SSR check.
- Publish mail views before branding reset/verify emails.
- `route:list` is the source of truth for Fortify URLs.

## Pitfalls

- Removing a Fortify feature without removing Wayfinder imports breaks Inertia builds.
- WorkOS kits skip Laravel email verification; do not add `MustVerifyEmail` there.
- Kits are a starting snapshot. Do not expect upstream kit diffs to merge cleanly.
- WorkOS needs dashboard redirect + homepage URLs, not only `.env`.
- `confirm` / `confirmPassword` on 2FA change the enable/disable flow; leaving them on is the default.

## Short examples

```php
'features' => [
    Features::registration(),
    Features::resetPasswords(),
    Features::emailVerification(),
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]),
],
```

```ini
WORKOS_CLIENT_ID=your-client-id
WORKOS_API_KEY=your-api-key
WORKOS_REDIRECT_URL="${APP_URL}/authenticate"
```

```php
class User extends Authenticatable implements MustVerifyEmail { /* ... */ }

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => Inertia::render('dashboard'))->name('dashboard');
});
```

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('login', function ($request) {
    return Limit::perMinute(5)->by($request->email.$request->ip());
});
```

```js
import AppLayoutTemplate from '@/layouts/app/app-header-layout';
```
