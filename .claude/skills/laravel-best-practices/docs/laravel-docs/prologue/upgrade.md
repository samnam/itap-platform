# Upgrade Guide

Source: https://laravel.com/docs/master/upgrade

Raw: https://raw.githubusercontent.com/laravel/docs/master/upgrade.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

Master’s upgrade page is **11.x → 12.0** only (estimated **5 minutes**). Not every historical major.

## When to use

- Moving an app from Laravel 11 to 12.
- Updating the global installer / Herd / `php.new` toolchain for 12 starter kits.
- Checking whether a 12 behavior change hits your code (UUIDs, `local` disk, `image` rule, container defaults).

Optional paid helper: [Laravel Shift](https://laravelshift.com/). Also diff skeleton files: [laravel/laravel 11.x...12.x](https://github.com/laravel/laravel/compare/11.x...12.x).

## Core API / commands

### High impact

| Change | What to do |
| --- | --- |
| Composer deps | `laravel/framework` `^12.0`; `phpunit/phpunit` `^11.0`; `pestphp/pest` `^3.0` |
| Installer | `composer global update laravel/installer` — or re-run `php.new` / update Herd |

### Medium impact

| Change | What to do |
| --- | --- |
| `HasUuids` | Now **UUIDv7** (ordered). Keep old ordered UUIDv4 via `HasVersion4Uuids`. `HasVersion7Uuids` **removed** — use `HasUuids`. |

### Low / very low impact (all APIs on the page)

| Area | API / command / config | 12.x behavior |
| --- | --- | --- |
| Dates | Carbon | Carbon **3.x required**; Carbon 2 dropped |
| Auth | `DatabaseTokenRepository` ctor `$expires` | **Seconds**, not minutes |
| Concurrency | `Concurrency::run(associative array)` | Results keep the **same keys** |
| Container | `resolve(Example::class)` with promoted default | **Honors default** (`null` stays `null`; 11.x injected a value) |
| Schema | `Schema::getTables()`, `getViews()`, `getTypes()` | **All schemas** by default; filter with `schema:` string or array |
| Schema | `Schema::getTableListing()` | Schema-qualified names by default; `schemaQualified: false` to drop prefix |
| Artisan | `db:table`, `db:show` | All schemas on MySQL, MariaDB, SQLite (already true for PostgreSQL / SQL Server) |
| DB packages | `Blueprint` ctor | First arg is `Illuminate\Database\Connection` |
| DB packages | `Grammar` ctor | Requires `Connection`; `setConnection()` **removed** |
| DB packages | Prefix helpers | `Blueprint::getPrefix()` deprecated; `Connection::withTablePrefix()` **removed**; `Grammar::getTablePrefix()` / `setTablePrefix()` deprecated; use `$connection->getTablePrefix()` |
| Requests | `$request->mergeIfMissing()` | Dot keys merge **nested** arrays, not a literal top-level `"user.last_name"` key |
| Routing | Duplicate route **names** | Uncached routing matches the **first** registered name (same as cached) |
| Storage | Default `local` disk root | `storage/app/private` if `local` is **not** defined in filesystems config (was `storage/app`) |
| Validation | `image` rule | **SVGs rejected** unless `image:allow_svg` or `File::image(allowSvg: true)` |

## Usage (compressed)

1. Edit `composer.json` (framework + PHPUnit/Pest as above). Carbon 3 comes in with the framework; drop Carbon 2 assumptions.
2. `composer update`.
3. If you create apps with the installer: update installer (Composer global, `php.new`, or Herd).
4. Apply only the behavioral deltas that match your code (table above).
5. Optionally sync comments/config from `laravel/laravel` 11.x→12.x. Not all skeleton edits are required.

Installer refresh via `php.new` (PHP 8.4 in the docs):

| OS | Command |
| --- | --- |
| macOS | `/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.4)"` |
| Linux | `/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.4)"` |
| Windows (Admin PowerShell) | Bypass execution policy, then download `https://php.new/install/windows/8.4` |

## Tips and tricks

- Most 12 upgrades need **no app code**. Start with Composer, then grep for the medium/low APIs.
- Package authors: Blueprint/Grammar ctor changes are for **custom drivers**, not typical apps.
- After UUID trait swap, new IDs are v7; existing rows stay whatever you stored. Do not mix generators on one table without a plan.
- Restore old files disk: define `disks.local` yourself with `root` → `storage_path('app')`.
- `schema:` accepts one name or a list: `schema: ['main', 'blog']`.
- Prefer `File::image(allowSvg: true)` in rule objects; string form is `image:allow_svg`.

## Pitfalls

- **Do not send this upgrade to Laravel 10 or 13.** This page is 11 → 12 only.
- Container default-value change silently returns `null` instead of a resolved `Carbon` (or other type).
- `HasUuids` is a behavior change, not a rename-only. Using it for “keep v4” is wrong in 12; use `HasVersion4Uuids`.
- `mergeIfMissing(['user.last_name' => …])` no longer creates a top-level key named `user.last_name`.
- Duplicate `->name('foo')` routes: last-wins (old uncached) is gone; **first** wins.
- `Storage::disk('local')` may point at `private/` after upgrade if you never published a `local` disk.
- `image` uploads that were SVGs will fail validation until you opt in.
- `db:show` / `db:table` output is noisier on MySQL-family DBs (all schemas).

## Short examples

```php
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids; // keep ordered v4
```

```php
$result = Concurrency::run([
    'task-1' => fn () => 1 + 1,
    'task-2' => fn () => 2 + 2,
]);
// ['task-1' => 2, 'task-2' => 4]
```

```php
class Example
{
    public function __construct(public ?Carbon $date = null) {}
}

$example = resolve(Example::class);
// 11.x: $example->date instanceof Carbon
// 12.x: $example->date === null
```

```php
Schema::getTables();                      // all schemas
Schema::getTables(schema: 'main');
Schema::getTableListing(schema: 'main', schemaQualified: false);

$grammar = new MySqlGrammar($connection); // not setConnection()
$prefix = $connection->getTablePrefix();
```

```php
use Illuminate\Validation\Rules\File;

'photo' => 'required|image:allow_svg',
'photo' => ['required', File::image(allowSvg: true)],
```
