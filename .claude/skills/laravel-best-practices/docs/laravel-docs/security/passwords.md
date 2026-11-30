# Resetting Passwords

Source: [Resetting Passwords](https://laravel.com/docs/master/passwords) · [raw](https://raw.githubusercontent.com/laravel/docs/master/passwords.md)

## When to use

Let users reset a forgotten password via email. The **password broker** (`Password` facade) looks up the user through the auth provider, stores a reset token, mails a link, then validates token + email and runs your update closure. Starter kits include this; otherwise define four named guest routes.

## Core API

| Piece | Role |
| --- | --- |
| `config/auth.php` `passwords` | Broker: driver, provider, expire, throttle |
| `database` driver | Tokens in a table (default users migration) |
| `cache` driver | Tokens in cache, keyed by email; optional `store` |
| `Notifiable` + `CanResetPassword` | Required on `User` (default model already has both) |
| `Password::sendResetLink(['email' => …])` | Broker sends the notification |
| `Password::ResetLinkSent` | Success status slug from `sendResetLink` |
| `Password::reset($creds, $callback)` | Validate token/email/password; invoke callback |
| `Password::PasswordReset` | Success status slug from `reset` |
| `auth:clear-resets` | Delete expired **database** tokens |
| `ResetPassword::createUrlUsing` | Customize the link URL |

Named routes: `password.request` (GET form), `password.email` (POST send), `password.reset` (GET `{token}` form), `password.update` (POST reset). Status slugs translate via `lang/{lang}/passwords.php` (`php artisan lang:publish`).

The broker’s user provider is the `provider` key on that `passwords` entry — same providers as [authentication.md](authentication.md).

## Usage

**Request link.** Guest GET `password.request` shows an email form. POST `password.email` validates email and calls `Password::sendResetLink`. Compare the return value to `Password::ResetLinkSent`; otherwise `back()->withErrors`. The broker loads the user and sends Laravel’s reset notification.

**Perform reset.** Guest GET `password.reset` receives `{token}` and shows email, password, password_confirmation, plus hidden token. POST `password.update` validates those fields and calls `Password::reset`. If token/email/password are valid, the closure runs with `(User $user, string $password)` — `Hash::make` the new password, rotate `remember_token`, save, `event(new PasswordReset($user))`. Success is `Password::PasswordReset`.

**Drivers.** Default `database` needs the reset-token table. `cache` needs no table; do not reuse email addresses as other cache keys. Set `store` so `cache:clear` does not wipe reset tokens.

**Trust hosts.** Reset emails contain absolute URLs from the `Host` header. Restrict hosts (`trustHosts` in `bootstrap/app.php` or at the web server). This matters especially for password reset.

## Tips and tricks

- All four routes use `guest` middleware.
- `__($status)` for user-facing copy from language files.
- Override `User::sendPasswordResetNotification($token)` to swap the notification class.
- `ResetPassword::createUrlUsing` in `AppServiceProvider` for SPA / custom front-end URLs.
- Schedule `Schedule::command('auth:clear-resets')->everyFifteenMinutes()` for the database driver.
- Hash inside the `reset` closure; the broker hands you the **plain** password.

## Pitfalls

- Broker user lookup uses `config/auth.php` `passwords.{broker}.provider`, not a hard-coded model.
- Cache driver: email as key can collide; `cache:clear` drops tokens unless you use a dedicated `store`.
- Expired database tokens remain until `auth:clear-resets`.
- Open `Host` headers can mint reset links for the wrong domain — configure trusted hosts.
- Skeleton apps have no `lang/` until `lang:publish`.
- Do not skip rotating `remember_token` on reset.

## Short examples

```php
Route::get('/forgot-password', fn () => view('auth.forgot-password'))
    ->middleware('guest')->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);
    $status = Password::sendResetLink($request->only('email'));

    return $status === Password::ResetLinkSent
        ? back()->with(['status' => __($status)])
        : back()->withErrors(['email' => __($status)]);
})->middleware('guest')->name('password.email');
```

```php
$status = Password::reset(
    $request->only('email', 'password', 'password_confirmation', 'token'),
    function (User $user, string $password) {
        $user->forceFill([
            'password' => Hash::make($password),
        ])->setRememberToken(Str::random(60));
        $user->save();
        event(new PasswordReset($user));
    }
);
```

```php
ResetPassword::createUrlUsing(function (User $user, string $token) {
    return 'https://example.com/reset-password?token='.$token;
});
```
