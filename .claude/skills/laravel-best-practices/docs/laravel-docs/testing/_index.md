# Testing

Source: [Laravel master docs — Testing](https://laravel.com/docs/master)

Master is the upcoming-release documentation branch. APIs can still change. These files compress the official testing pages for coding agents — not a full copy.

Pest and PHPUnit are both first-class. Official pages show Pest (`test()`, `pest()->use()`) and PHPUnit (`Tests\TestCase`, `use Trait`) as parallel tabs.

| File | Official page | Use when |
| --- | --- | --- |
| [testing.md](testing.md) | [Testing: Getting Started](https://laravel.com/docs/master/testing) | Pest vs PHPUnit, Feature vs Unit, `php artisan test`, parallel, coverage |
| [http-tests.md](http-tests.md) | [HTTP Tests](https://laravel.com/docs/master/http-tests) | `get` / `getJson`, `assertStatus`, `actingAs`, JSON, uploads |
| [console-tests.md](console-tests.md) | [Console Tests](https://laravel.com/docs/master/console-tests) | `$this->artisan()`, exit codes, questions, output, tables |
| [dusk.md](dusk.md) | [Laravel Dusk](https://laravel.com/docs/master/dusk) | Real browser tests, `dusk` selectors (`@login-button`), `loginAs` |
| [database-testing.md](database-testing.md) | [Database Testing](https://laravel.com/docs/master/database-testing) | `RefreshDatabase`, factories, seeders, `assertDatabaseHas` |
| [mocking.md](mocking.md) | [Mocking](https://laravel.com/docs/master/mocking) | Mockery, facade spies, time travel; plus Event/Mail/Bus/Http fakes |

Raw sources: [testing.md](https://raw.githubusercontent.com/laravel/docs/master/testing.md), [http-tests.md](https://raw.githubusercontent.com/laravel/docs/master/http-tests.md), [console-tests.md](https://raw.githubusercontent.com/laravel/docs/master/console-tests.md), [dusk.md](https://raw.githubusercontent.com/laravel/docs/master/dusk.md), [database-testing.md](https://raw.githubusercontent.com/laravel/docs/master/database-testing.md), [mocking.md](https://raw.githubusercontent.com/laravel/docs/master/mocking.md).

Facade fakes (`Event::fake`, `Mail::fake`, `Bus::fake`, `Http::fake`) are documented on [events](https://laravel.com/docs/master/events), [mail](https://laravel.com/docs/master/mail), [queues](https://laravel.com/docs/master/queues), and [HTTP client](https://laravel.com/docs/master/http-client); summarized in [mocking.md](mocking.md).
