# Authentication

Source: [Authentication](https://laravel.com/docs/master/authentication) · [raw](https://raw.githubusercontent.com/laravel/docs/master/authentication.md)

## When to use

Identify who is making the request: browser cookie sessions, API tokens, HTTP Basic, or a custom guard. Configure `config/auth.php`. Guards are not roles — see [authorization.md](authorization.md) for permissions.

## Core API

| Piece | Role |
| --- | --- |
| Guard | How a request is authenticated (`session` stores state in cookies) |
| Provider | How users are loaded (`eloquent` or `database`) |
| `Auth::attempt($credentials, $remember)` | Find user by credentials, verify password, start session |
| `Auth::user()` / `id()` / `check()` | Current user, id, or boolean logged-in |
| `Auth::guard('admin')` | Named guard from `config/auth.php` |
| `Auth::login($user)` / `loginUsingId($id)` | Authenticate an existing instance or primary key |
| `Auth::once($credentials)` | One request; no session, cookie, or `Login` event |
| `Auth::logout()` | Clear auth from the session |
| `auth` / `auth:admin` / `guest` middleware | Require login, a specific guard, or guests only |
| `auth.basic` / `Auth::onceBasic()` | HTTP Basic; `onceBasic` is stateless (no session cookie) |

Contracts: providers implement `Illuminate\Contracts\Auth\UserProvider`; users implement `Authenticatable`. Default `App\Models\User` already does.

## Usage

**Session (browser).** Login form → `Auth::attempt` → session + session-id cookie. Later requests load the session and treat the user as authenticated. Regenerating the session after login prevents session fixation. `redirect()->intended('dashboard')` sends the user back to the URL the `auth` middleware intercepted.

**Token (API / SPA / mobile).** Remote clients send a token per request; there is no browser cookie. Use [Sanctum](https://laravel.com/docs/master/sanctum) (preferred) for first-party SPAs, mobile, and simple API tokens. Sanctum tries the session cookie first, then an API token. Use [Passport](https://laravel.com/docs/master/passport) only when you need full OAuth2 grants. Built-in cookie auth and token packages are not mutually exclusive.

**Stack choice.** Monolithic browser app: built-in `Auth` + session. SPA or first-party API: Sanctum (plus Fortify or manual routes). Third-party OAuth2: Passport. Fastest path: a [starter kit](https://laravel.com/docs/master/starter-kits).

**Providers.** Default Eloquent provider uses `App\Models\User`. Non-Eloquent apps can use the `database` provider. Password column must be at least 60 characters; `remember_token` is a nullable 100-character string.

## Tips and tricks

- Extra `attempt` conditions go in the credentials array (`'active' => 1`) or a query closure (`fn (Builder $query) => $query->has('activeSubscription')`).
- `Auth::attemptWhen($credentials, fn (User $user) => $user->isNotBanned())` inspects the user before login.
- Do not hash the incoming password; the framework hashes it before comparing to the stored hash.
- `auth` unauthenticated guests go to named route `login` (override with `redirectGuestsTo` in `bootstrap/app.php`). `guest` sends authenticated users to `dashboard` / `home` (`redirectUsersTo`).
- Starter kits throttle login by username/email + IP (one-minute lockout after several failures).
- `logoutOtherDevices($currentPassword)` needs `auth.session` (`AuthenticateSession`) on routes; other sessions are invalidated on every guard.
- `password.confirm` middleware + named route `password.confirm`; timeout is `password_timeout` in `config/auth.php` (default three hours). Confirm with `Hash::check` then `$request->session()->passwordConfirmed()`.
- Custom guard: `Auth::extend` returning a `Guard`, or `Auth::viaRequest('custom-token', fn (Request $r) => …)`. Custom provider: `Auth::provider` returning a `UserProvider`.
- Raising bcrypt rounds rehashes automatically on `attempt` / starter-kit login. Disable with published hashing config `rehash_on_login => false`.
- Events include `Registered`, `Attempting`, `Authenticated`, `Login`, `Failed`, `Validated`, `Verified`, `Logout`, `CurrentDeviceLogout`, `OtherDeviceLogout`, `Lockout`, `PasswordReset`, `PasswordResetLinkSent`.

## Pitfalls

- Guards/providers are not roles or permissions.
- After `attempt`, always `$request->session()->regenerate()`.
- On logout, `invalidate()` the session and `regenerateToken()` (CSRF).
- `retrieveByCredentials` on a custom provider must not validate passwords; `validateCredentials` uses `Hash::check`.
- FastCGI + Apache can drop HTTP Basic; rewrite `Authorization` into `HTTP_AUTHORIZATION` in `.htaccess`.
- `email` in `attempt` is only an example column — use your username column.

## Short examples

```php
$credentials = $request->validate([
    'email' => ['required', 'email'],
    'password' => ['required'],
]);

if (Auth::attempt($credentials, $remember)) {
    $request->session()->regenerate();
    return redirect()->intended('dashboard');
}

return back()->withErrors([
    'email' => 'The provided credentials do not match our records.',
])->onlyInput('email');
```

```php
Route::get('/flights', fn () => /* ... */)->middleware('auth');
Route::get('/flights', fn () => /* ... */)->middleware('auth:admin');

$user = Auth::user(); // or $request->user()
if (Auth::guard('admin')->attempt($credentials)) { /* ... */ }

Auth::logout();
$request->session()->invalidate();
$request->session()->regenerateToken();
```
