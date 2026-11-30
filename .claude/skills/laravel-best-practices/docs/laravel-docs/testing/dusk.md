# Laravel Dusk

Source: https://laravel.com/docs/master/dusk

Raw: https://raw.githubusercontent.com/laravel/docs/master/dusk.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Drive a real browser (ChromeDriver by default; no local JDK/Selenium required).
- Click, type, wait, and assert on the rendered UI — including JS.

Master docs **recommend Pest 4 browser testing for new projects**; Dusk remains the first-party ChromeDriver API.

## Core API

| Item | Role |
| --- | --- |
| `composer require laravel/dusk --dev` then `php artisan dusk:install` | Package, `tests/Browser`, example test, ChromeDriver |
| `php artisan dusk:make LoginTest` | Generate a browser test |
| `php artisan dusk` / `dusk:fails` | Run all / last failures |
| `$this->browse(function (Browser $browser) { … })` | Session |
| `dusk="login-button"` + `$browser->click('@login-button')` | Dusk selector |
| `loginAs($user)` | Skip the login form (session kept for the rest of the **file**) |
| `DatabaseMigrations` / `DatabaseTruncation` | Reset DB — **not** `RefreshDatabase` |

Pest: `pest()->use(DatabaseMigrations::class)` + `test()`. PHPUnit: `Tests\DuskTestCase` + `use DatabaseMigrations`.

## Usage (compressed)

Set `APP_URL` in `.env` to the URL you open in a browser. Never register Dusk’s provider in production (auth bypass risk).

```php
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;

pest()->use(DatabaseMigrations::class);

test('basic example', function () {
    $user = User::factory()->create(['email' => 'taylor@laravel.com']);

    $this->browse(function (Browser $browser) use ($user) {
        $browser->visit('/login')
            ->type('email', $user->email)
            ->type('password', 'password')
            ->press('Login')
            ->assertPathIs('/home');
    });
});
```

Dusk selectors (preferred over brittle CSS):

```html
<button dusk="login-button">Login</button>
```

```php
$browser->click('@login-button');
```

Override the attribute: `Dusk::selectorHtmlAttribute('data-dusk')` in a service provider `boot`. Page classes add `@email` shortcuts via `elements()`; `Page::siteElements()` is global.

Auth: `$browser->loginAs(User::find(1))->visit('/home')`. Multiple browsers: extra `Browser` args on the `browse` closure.

Navigation: `visit`, `visitRoute`, `back`, `forward`, `refresh`. Forms: `type` / `append` / `clear` (name attribute if no selector), `select`, `check`, `press`, `clickLink`. Wait (default 5s): `waitFor('.selector')`, `waitForTextIn`, `waitUntilMissing`, `waitForText`. Screenshots: `screenshot('filename')` → `tests/Browser/screenshots`.

Env: `.env.dusk.{environment}` (e.g. `.env.dusk.local`); Dusk swaps `.env` for the run and restores it.

## Tips and tricks

- Use `dusk="…"` + `@name` so CSS refactors do not break tests.
- `type('email', $value)` finds `name="email"` when you omit a CSS selector.
- `dusk:fails` reruns the previous failures first.
- Pages (`dusk:page`) wrap URL + `assert` + shorthand selectors; `->on(new CreatePlaylist)` after a click/redirect.
- ChromeDriver: `dusk:chrome-driver --detect` to match installed Chrome. Binaries must be executable.

## Pitfalls

- **Never `RefreshDatabase` in Dusk.** Transactions do not wrap the browser’s HTTP process. Use `DatabaseMigrations` or `DatabaseTruncation`.
- **No SQLite `:memory:`** — the browser is another process.
- `loginAs` **persists for every later test in that file**.
- Do not register Dusk’s provider in production.
- Pest browser tests (Pest 4) are what master recommends for **new** apps; Dusk is the ChromeDriver stack on this page.

## Short examples

```php
$browser->loginAs(User::find(1))
    ->visit('/home')
    ->click('@login-button')
    ->waitFor('.selector')
    ->assertSee('Dashboard')
    ->screenshot('home');
```

```shell
php artisan dusk
php artisan dusk --group=foo
php artisan dusk:chrome-driver --detect
```
