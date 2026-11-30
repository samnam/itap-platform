# Email Verification

Source: [Email Verification](https://laravel.com/docs/master/verification) · [raw](https://raw.githubusercontent.com/laravel/docs/master/verification.md)

## When to use

Require a confirmed email before the user can use the app. Laravel sends a signed link, marks `email_verified_at`, and guards routes with `verified`. Starter kits scaffold this; otherwise implement the three named routes below.

## Core API

| Piece | Role |
| --- | --- |
| `Illuminate\Contracts\Auth\MustVerifyEmail` | Implement on `User` to enable auto-send on register |
| `email_verified_at` | Timestamp column (default users migration) |
| `Illuminate\Auth\Events\Registered` | Must be dispatched after manual registration |
| `SendEmailVerificationNotification` | Listener Laravel registers for `Registered` |
| Named route `verification.notice` | Notice view; `verified` middleware redirects here |
| Named route `verification.verify` | Clicked link: `{id}/{hash}`, `auth` + `signed` |
| Named route `verification.send` | Resend; `auth` + `throttle:6,1` |
| `EmailVerificationRequest` | Form request that validates `id` and `hash` |
| `$request->fulfill()` | `markEmailAsVerified()` + `Verified` event |
| `verified` middleware | Alias for `EnsureEmailIsVerified` |
| `VerifyEmail::toMailUsing` | Customize the mail message |

`markEmailAsVerified` lives on `Illuminate\Foundation\Auth\User`. Resend via `$request->user()->sendEmailVerificationNotification()`.

## Usage

1. `User implements MustVerifyEmail` (and `Notifiable`).
2. Ensure `users.email_verified_at` exists.
3. After custom registration: `event(new Registered($user))` so the verification mail is sent.
4. Define three routes with the **exact** names Laravel expects.
5. Put `['auth', 'verified']` on routes that require a confirmed address.

`EmailVerificationRequest` is not a normal `Request`: it checks the signed URL’s `id`/`hash`. `fulfill()` marks the authenticated user verified and fires `Illuminate\Auth\Events\Verified`. Redirect wherever you want after that.

Unverified users hitting `verified` are redirected to `verification.notice`. That notice view is yours if you are not using a starter kit.

## Tips and tricks

- Pair `verified` with `auth`; verification assumes a logged-in user.
- Throttle resend (`throttle:6,1` in the docs) to limit mail abuse.
- Customize copy with `VerifyEmail::toMailUsing` in `AppServiceProvider::boot`. The closure receives the notifiable and the signed URL and must return a `MailMessage`.
- Starter kits dispatch `Verified` for you. If you verify manually, dispatch it yourself after success.
- `signed` middleware is required on `verification.verify` so the link cannot be forged.

## Pitfalls

- Forgetting `MustVerifyEmail` means no automatic verification email.
- Manual registration without `Registered` also skips the email.
- `verification.notice` / `verification.verify` / `verification.send` names are required, not optional.
- The verify route must use `EmailVerificationRequest` + `fulfill()`, not a homemade hash check.
- Missing `email_verified_at` will break marking verified.
- Do not drop `signed` from the verify route.

## Short examples

```php
class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;
}

event(new Registered($user)); // after manual registration
```

```php
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect('/home');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('message', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::get('/profile', function () {
    // verified users only
})->middleware(['auth', 'verified']);
```

```php
VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
    return (new MailMessage)
        ->subject('Verify Email Address')
        ->line('Click the button below to verify your email address.')
        ->action('Verify Email Address', $url);
});
```
