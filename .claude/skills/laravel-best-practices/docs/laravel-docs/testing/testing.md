# Testing: Getting Started

Source: https://laravel.com/docs/master/testing

Raw: https://raw.githubusercontent.com/laravel/docs/master/testing.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Add or run application tests (Pest or PHPUnit).
- Decide Feature vs Unit layout.
- Configure the `testing` environment, parallel runs, coverage, or config caching.

## Core API

| Item | What it does |
| --- | --- |
| `php artisan make:test UserTest` | Feature test in `tests/Feature` |
| `php artisan make:test UserTest --unit` | Unit test in `tests/Unit` |
| `./vendor/bin/pest` / `./vendor/bin/phpunit` | Run the suite |
| `php artisan test` | Same, with verbose Artisan reports; forwards Pest/PHPUnit args |
| `php artisan test --parallel` | Multi-process via `brianium/paratest` |
| `php artisan test --coverage` / `--min=80.3` | Coverage (needs Xdebug or PCOV) |
| `php artisan test --profile` | Ten slowest tests |
| `WithCachedConfig` | Build config once per run |

Pest vs PHPUnit (as the docs tab them):

| | Pest | PHPUnit |
| --- | --- | --- |
| Case | `test('basic', function () { ... })` | Class method `test_basic_test(): void` |
| Unit base | (Pest file) | `PHPUnit\Framework\TestCase` in `tests/Unit` |
| Traits | `pest()->use(Trait::class)` | `use Trait` on the class |

## Usage (compressed)

Laravel ships Pest and PHPUnit support plus a `phpunit.xml`. **Most tests should be Feature tests** — they cover real interactions (including a JSON HTTP request). Unit tests in `tests/Unit` **do not boot Laravel**, so they cannot use the database or other framework services.

Tests set the environment to `testing` from `phpunit.xml`. Session and cache use the `array` driver so nothing persists. Extra vars go in `phpunit.xml` or a root `.env.testing` file (also used for Artisan `--env=testing`). Clear config cache with `config:clear` after changing `phpunit.xml`.

```php
// Pest
test('basic', function () {
    expect(true)->toBeTrue();
});
```

```php
// PHPUnit (Unit)
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_basic_test(): void
    {
        $this->assertTrue(true);
    }
}
```

Run:

```shell
php artisan test
php artisan test --testsuite=Feature --stop-on-failure
```

Parallel: `composer require brianium/paratest --dev` then `php artisan test --parallel` (optional `--processes=4`). Laravel creates per-process DBs (`your_db_test_1`, `your_db_test_2`) when a primary connection is configured. DBs persist across runs; `--recreate-databases` rebuilds them. Hooks: `ParallelTesting::setUpProcess`, `setUpTestCase`, `setUpTestDatabase`, `tearDownTestCase`, `tearDownProcess`. Token: `ParallelTesting::token()`.

`WithCachedConfig` — Pest `pest()->use(WithCachedConfig::class)`; PHPUnit `use WithCachedConfig` on the test class.

## Tips and tricks

- Prefer Feature tests; they give the most confidence the system works.
- `php artisan test` accepts any Pest/PHPUnit argument.
- Seed parallel DBs in `ParallelTesting::setUpTestDatabase` with `Artisan::call('db:seed')`.
- Customize generated tests via [stub publishing](https://laravel.com/docs/master/artisan#stub-customization).
- Database reset per test: [database-testing.md](database-testing.md) (`RefreshDatabase`).

## Pitfalls

- **Unit directory does not boot the app.** No DB, container, or facades there.
- Custom `setUp` / `tearDown` **must** call `parent::setUp()` first and `parent::tearDown()` last.
- Change `phpunit.xml` then forget `config:clear` → stale testing config.
- Parallel drops some Pest/PHPUnit flags (docs call out `--do-not-cache-result`).
- Coverage needs Xdebug or PCOV; `--min` fails the suite if coverage is under the threshold.

## Short examples

```shell
php artisan make:test UserTest
php artisan make:test UserTest --unit
php artisan test --parallel --processes=4
php artisan test --coverage --min=80.3
php artisan test --profile
```

```php
use Illuminate\Foundation\Testing\WithCachedConfig;

pest()->use(WithCachedConfig::class);
```
