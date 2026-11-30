# Database Testing

Source: https://laravel.com/docs/master/database-testing

Raw: https://raw.githubusercontent.com/laravel/docs/master/database-testing.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Isolate Feature tests that write to the database.
- Create rows with model factories, run seeders, assert table/model state.

## Core API

| Item | Role |
| --- | --- |
| `RefreshDatabase` | Preferred reset: migrate if needed, then wrap each test in a transaction |
| `DatabaseMigrations` / `DatabaseTruncation` | Full reset; **much slower** than `RefreshDatabase` |
| `Model::factory()->create()` | Insert via [Eloquent factories](https://laravel.com/docs/master/eloquent-factories) |
| `$this->seed()` / `seed(Seeder::class)` / `seed([...])` | Run seeders in a Feature test |
| `#[Seed]` / `#[Seeder(SomeSeeder::class)]` | Auto-seed with `RefreshDatabase` |
| `assertDatabaseHas` / `assertDatabaseMissing` | Row by column constraints |
| `assertSoftDeleted` / `assertNotSoftDeleted` | Soft deletes |
| `assertModelExists` / `assertModelMissing` | Eloquent model (or collection) in DB |

Pest: `pest()->use(RefreshDatabase::class)`. PHPUnit: `use RefreshDatabase` on the Feature class.

## Usage (compressed)

```php
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('basic example', function () {
    $response = $this->get('/');
});
```

```php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_basic_example(): void
    {
        $response = $this->get('/');
    }
}
```

`RefreshDatabase` **does not remigrate** when the schema is already current; it runs the test in a transaction. Rows inserted by tests **without** this trait can still be sitting in the DB.

Factories:

```php
$user = User::factory()->create();
```

Seeders:

```php
$this->seed();
$this->seed(OrderStatusSeeder::class);
$this->seed([OrderStatusSeeder::class, TransactionStatusSeeder::class]);
```

Auto-seed: `#[Seed]` on the base `Tests\TestCase` runs `DatabaseSeeder` before each `RefreshDatabase` test. Override per class with `#[Seeder(OrderStatusSeeder::class)]`.

Assertions:

```php
$this->assertDatabaseCount('users', 5);
$this->assertDatabaseEmpty('users');
$this->assertDatabaseHas('users', ['email' => 'sally@example.com']);
$this->assertDatabaseMissing('users', ['email' => 'sally@example.com']);
$this->assertSoftDeleted($user);
$this->assertNotSoftDeleted($user);
$this->assertModelExists($user);
$this->assertModelMissing($user);

$this->expectsDatabaseQueryCount(5); // exact query count for the rest of the test
```

## Tips and tricks

- Default to `RefreshDatabase`; only switch to migrations/truncation when you need a total wipe.
- Use factories for per-test data; seeders for shared lookup tables.
- `#[Seed]` on the base TestCase avoids calling `$this->seed()` in every method.
- Combine with HTTP `actingAs(User::factory()->create())` ([http-tests.md](http-tests.md)).

## Pitfalls

- **Dusk must not use `RefreshDatabase`.** Browser requests are another process; transactions are invisible there. Use `DatabaseMigrations` or `DatabaseTruncation` ([dusk.md](dusk.md)).
- Tests that skip `RefreshDatabase` can leak rows into later tests.
- `DatabaseMigrations` and `DatabaseTruncation` are significantly slower.
- `expectsDatabaseQueryCount` fails unless the count is **exact**.
- Unit tests in `tests/Unit` do not boot Laravel — no DB assertions there ([testing.md](testing.md)).
- Parallel runs create per-process databases ([testing.md](testing.md)).

## Short examples

```php
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

test('user is stored', function () {
    $user = User::factory()->create(['email' => 'sally@example.com']);

    $this->assertDatabaseHas('users', ['email' => 'sally@example.com']);
    $this->assertModelExists($user);
});
```

```php
use Illuminate\Foundation\Testing\Attributes\Seed;

#[Seed]
abstract class TestCase extends BaseTestCase {}
```
