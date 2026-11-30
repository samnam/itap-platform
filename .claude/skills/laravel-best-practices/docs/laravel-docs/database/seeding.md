# Database: Seeding

Source: [Laravel master — Seeding](https://laravel.com/docs/master/seeding) · [raw](https://raw.githubusercontent.com/laravel/docs/master/seeding.md)

## When to use

Loading demo or baseline rows after migrations. Seeders live in `database/seeders`. Default entry is `DatabaseSeeder`; `call()` runs others in order. Prefer [model factories](https://laravel.com/docs/master/eloquent-factories) for volume. Use query-builder `insert` only for tiny fixed rows.

## Core API

| Surface | Role |
| --- | --- |
| `php artisan make:seeder UserSeeder` | Class in `database/seeders` with `run()` |
| `Seeder::run()` | Insert via query builder or factories; type-hint deps (container) |
| `$this->call([UserSeeder::class, ...])` | Ordered child seeders from `DatabaseSeeder` |
| `WithoutModelEvents` | Trait: mute model events, including seeders invoked via `call` |
| `php artisan db:seed` | Runs `Database\Seeders\DatabaseSeeder` |
| `php artisan db:seed --class=UserSeeder` | One class |
| `php artisan migrate:fresh --seed` | Drop all tables, migrate, then seed |
| `migrate:fresh --seed --seeder=UserSeeder` | Fresh + a specific seeder |
| `db:seed --force` | Skip production confirmation |

Mass assignment protection is **disabled** for the duration of seeding.

## Usage

Generate a seeder, fill `run()`, then either seed that class or register it in `DatabaseSeeder`.

**Query builder** (manual attributes):

```php
DB::table('users')->insert([
    'name' => Str::random(10),
    'email' => Str::random(10).'@example.com',
    'password' => Hash::make('password'),
]);
```

**Factories** (preferred for graphs):

```php
User::factory()->count(50)->hasPosts(1)->create();
```

**Orchestration:**

```php
public function run(): void
{
    $this->call([
        UserSeeder::class,
        PostSeeder::class,
        CommentSeeder::class,
    ]);
}
```

**Mute events** (observers, mail, jobs on `created`, etc.):

```php
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([UserSeeder::class]);
    }
}
```

`run()` may type-hint services; Laravel resolves them from the container.

Rebuild from scratch in development:

```shell
php artisan migrate:fresh --seed
php artisan migrate:fresh --seed --seeder=UserSeeder
```

## Tips and tricks

- Keep `DatabaseSeeder` as a thin `call()` list so order stays obvious.
- Factories + relationship methods (`hasPosts`) beat nested loops of `insert`.
- `WithoutModelEvents` on the parent still covers child seeders run through `call`.
- Pair with `migrate:refresh --seed` when you want rollback-then-migrate instead of drop-all (`fresh`).

## Pitfalls

- Production `db:seed` prompts because seeders can destroy or overwrite data. `--force` skips that guard — do not use blindly.
- `migrate:fresh` drops **every** table on the connection (see [migrations.md](migrations.md)); `--seed` then fills an empty schema.
- Mass assignment is off: `$fillable` / `$guarded` will not stop a seeder from writing unexpected columns.
- Without `WithoutModelEvents`, factory `create()` fires model events (listeners, mail, observers).
- `db:seed` with no `--class` always starts at `DatabaseSeeder` — a seeder not `call()`ed never runs.

## Short examples

```shell
php artisan make:seeder UserSeeder
php artisan db:seed
php artisan db:seed --class=UserSeeder
php artisan db:seed --force
```

```php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->count(50)->hasPosts(1)->create();
        $this->call([UserSeeder::class]);
    }
}
```
