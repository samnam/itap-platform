# Laravel Socialite

Source: https://laravel.com/docs/master/socialite

Raw: https://raw.githubusercontent.com/laravel/docs/master/socialite.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Log users in via OAuth **providers**: Facebook, X, LinkedIn, Google, GitHub, GitLab, Bitbucket, Slack.
- Socialite is an OAuth **client**. Your app is **not** the authorization server — that is [Passport](passport.md).
- After `$user = Socialite::driver('github')->user()`, use Laravel session auth (`Auth::login`). Tokens for *your* API still come from [Sanctum](sanctum.md) or Passport.
- More providers: [Socialite Providers](https://socialiteproviders.com/). Majors: read [UPGRADE.md](https://github.com/laravel/socialite/blob/master/UPGRADE.md).

## Core API / commands

| Item | Rule |
| --- | --- |
| Package | `composer require laravel/socialite` |
| Config | `config/services.php` keys: `facebook`, `x`, `linkedin-openid`, `google`, `github`, `gitlab`, `bitbucket`, `slack`, `slack-openid` |
| Redirect | `Socialite::driver('github')->redirect()` |
| Callback | `Socialite::driver('github')->user()` |
| Scopes | `scopes()` merges; `setScopes()` replaces |
| Extra query | `with(['hd' => 'example.com'])` — do not pass reserved `state` / `response_type` |
| Existing token | `userFromToken($token)` (Facebook Limited Login OIDC token OK) |
| API / no session | `stateless()->user()` |
| Slack bot | `asBotUser()` on **both** redirect and `user()` |
| Tests | `Socialite::fake('github')` / `Socialite::fake('github', (new User)->map([...]))` |

Relative `redirect` URLs are expanded to absolute.

## Usage (compressed)

```php
'github' => [
    'client_id' => env('GITHUB_CLIENT_ID'),
    'client_secret' => env('GITHUB_CLIENT_SECRET'),
    'redirect' => 'http://example.com/callback-url',
],
```

```php
Route::get('/auth/redirect', fn () => Socialite::driver('github')->redirect());

Route::get('/auth/callback', function () {
    $githubUser = Socialite::driver('github')->user();

    $user = User::updateOrCreate(
        ['github_id' => $githubUser->id],
        [
            'name' => $githubUser->name,
            'email' => $githubUser->email,
            'github_token' => $githubUser->token,
            'github_refresh_token' => $githubUser->refreshToken,
        ]
    );

    Auth::login($user);

    return redirect('/dashboard');
});
```

User object: OAuth2 `token`, `refreshToken`, `expiresIn`; OAuth1 `token`, `tokenSecret`; all: `getId()`, `getNickname()`, `getName()`, `getEmail()`, `getAvatar()`.

Slack: default `slack` driver = **user** token (`xoxp-`). Bots (`xoxb-`, notify external workspaces): `asBotUser()->setScopes([...])->redirect()` and `asBotUser()->user()` — only `token` is hydrated.

```php
Socialite::fake('github', (new \Laravel\Socialite\Two\User)->map([
    'id' => 'github-123',
    'name' => 'Jason Beggs',
    'email' => 'jason@example.com',
]));
```

Optional: `setToken`, `setRefreshToken`, `setExpiresIn`, `setApprovedScopes`. Fake redirect asserts `assertRedirect()` without hitting the provider.

## Tips and tricks

- Two routes only: redirect + callback.
- `stateless()` for token APIs without cookies.
- Store `refreshToken` if you will call the provider later.

## Pitfalls

- Using Socialite when you meant Passport (issuing tokens to third parties).
- Slack bot flow without `asBotUser()` on the callback.
- `with()` overwriting OAuth `state`.
- Not reviewing provider-specific fields before assuming `email` is present.

## Short examples

```php
return Socialite::driver('github')
    ->scopes(['read:user', 'public_repo'])
    ->redirect();

$user = Socialite::driver('google')->stateless()->user();
```
