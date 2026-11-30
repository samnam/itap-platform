# Laravel Fortify

Source: https://laravel.com/docs/master/fortify

Raw: https://raw.githubusercontent.com/laravel/docs/master/fortify.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Headless auth **backend**: login, register, password reset, email verification, 2FA, password confirmation. You bring the UI.
- **Starter kits already include Fortify** — do not install it again.
- Fortify is optional. You may call Laravel’s auth / password / verification APIs yourself.
- **Not a rival of [Sanctum](sanctum.md).** Sanctum = tokens and SPA cookies for an existing user. Fortify = register/login/reset/2FA routes. SPA/API backends often use **both** (Fortify + Sanctum `web` guard).
- New to Laravel? Prefer starter kits (they use Fortify internally with a UI).

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/fortify` then `php artisan fortify:install` |
| Published | `app/Actions`, `FortifyServiceProvider`, `config/fortify.php`, migrations |
| Features | `config/fortify.php` `features` array |
| Views | `views => false` for SPAs (still define named `password.reset` if you reset passwords) |
| Guard | Must be `StatefulGuard`; SPA → default `web` + Sanctum |
| Views API | `Fortify::loginView`, `registerView`, `requestPasswordResetLinkView`, `resetPasswordView`, `verifyEmailView`, `confirmPasswordView`, `twoFactorChallengeView` |
| Auth hook | `Fortify::authenticateUsing`, `authenticateThrough` |
| Redirects | `home` in config; or bind `LoginResponse` / `LogoutResponse` |
| 2FA | `TwoFactorAuthenticatable` on User; password confirmation required by default |

## Usage (compressed)

```shell
composer require laravel/fortify
php artisan fortify:install
php artisan migrate
php artisan route:list
```

Enable only what you need:

```php
'features' => [
    Features::registration(),
    Features::resetPasswords(),
    Features::emailVerification(),
],
```

Register view callbacks in `FortifyServiceProvider::boot`.

### Login / register / reset

`POST /login`: username field matches `fortify.username`, plus `password`, optional `remember`. Success: redirect to `home`, or **200** on XHR. Failure: redirect + `$errors`, or **422**.

`POST /register`: `name`, username/email, `password`, `password_confirmation`. Success **201** on XHR. Customize `App\Actions\Fortify\CreateNewUser`.

Forgot: `POST /forgot-password` (`email`). Reset: `POST /reset-password` (`email`, `password`, `password_confirmation`, `token`). Customize `App\Actions\ResetUserPassword`. Status strings come from the `passwords` lang file (`lang:publish`).

```php
Fortify::authenticateUsing(function (Request $request) {
    $user = User::where('email', $request->email)->first();

    if ($user && Hash::check($request->password, $user->password)) {
        return $user;
    }
});
```

Default pipeline: throttle (`EnsureLoginIsNotThrottled` unless `fortify.limiters.login`), optional `CanonicalizeUsername`, optional `RedirectIfTwoFactorAuthenticatable`, `AttemptToAuthenticate`, `PrepareAuthenticatedSession`. Custom: `Fortify::authenticateThrough(...)`.

### 2FA, verification, password confirm

User uses `Laravel\Fortify\TwoFactorAuthenticatable`. Enable: `POST /user/two-factor-authentication` then **confirm** with `POST /user/confirmed-two-factor-authentication`. QR: `twoFactorQrCodeSvg()` or `GET /user/two-factor-qr-code`. Recovery: `recoveryCodes()` or `GET/POST /user/two-factor-recovery-codes`. Challenge: `POST /two-factor-challenge` with `code` or `recovery_code` (**204** XHR). Disable: `DELETE /user/two-factor-authentication` (password confirmed). XHR login JSON includes `two_factor`.

Email verification: enable feature + `MustVerifyEmail`. View on `/email/verify`. Resend: `POST /email/verification-notification` (**202** XHR). Protect with `verified`.

Password confirm: `POST /user/confirm-password`; protect sensitive routes with `password.confirm`.

## Tips and tricks

- `route:list` after install to see registered routes.
- XHR vs Blade: 200/201/204 vs redirects; 422 + errors on failure.
- Mix throttle + 2FA + WAF for login defense.
- Bind response contracts in `register()` for logout/login redirects.

## Pitfalls

- Installing Fortify on top of a starter kit duplicates auth.
- SPA with `views => false` still needs a named `password.reset` route (ResetPassword notification).
- 2FA enable is not done until confirmation + recovery codes shown.
- Fortify guard cannot be a stateless API guard.
- Confusing Fortify with Sanctum: Fortify does not issue API tokens.

## Short examples

```php
Fortify::loginView(fn () => view('auth.login'));

$this->app->instance(LogoutResponse::class, new class implements LogoutResponse {
    public function toResponse($request)
    {
        return redirect('/');
    }
});
```

```php
Route::get('/dashboard', fn () => /* … */)->middleware(['verified']);
```
