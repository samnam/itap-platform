# Database: Migrations

Source: [Laravel master — Migrations](https://laravel.com/docs/master/migrations) · [raw](https://raw.githubusercontent.com/laravel/docs/master/migrations.md)

## When to use

Versioning schema with the team: create/alter tables, columns, indexes, and foreign keys in `database/migrations`. Use `Schema` / `Blueprint` for engine-agnostic DDL. Squash with `schema:dump` when the folder is huge (MariaDB, MySQL, PostgreSQL, SQLite + CLI client).

## Core API

Anonymous class (generated stub):

```php
return new class extends Migration
{
    public function up(): void { /* apply */ }
    public function down(): void { /* reverse */ }
};
```

Optional: `protected $connection = 'pgsql';` · `shouldRun(): bool` (skip if `false`).

| Command | Role |
| --- | --- |
| `make:migration create_flights_table` | Timestamped file; name guesses table + create |
| `migrate` / `migrate:status` | Run pending / list |
| `migrate --step` | One migration per batch (rollback one at a time) |
| `migrate --pretend` / `--force` / `--isolated` | Dry-run SQL; skip prod prompt; cache lock across servers |
| `migrate:rollback [--step=N] [--batch=N]` | Last batch, N files, or a batch id |
| `migrate:reset` | Roll back all |
| `migrate:refresh [--seed] [--step=N]` | Rollback all (or N) then migrate |
| `migrate:fresh [--seed] [--database=admin]` | **Drop all tables** then migrate |
| `schema:dump [--prune] [--database=testing]` | SQL snapshot in `database/schema`; prune old migrations |

`--isolated` needs a shared cache: memcached, redis, dynamodb, database, file, or array.

### Column types (Blueprint)

| Group | Methods |
| --- | --- |
| IDs | `id()`, `increments`, `bigIncrements`, `*Increments` |
| Integers | `integer`, `bigInteger`, `tiny/small/mediumInteger`, `unsigned*` |
| Decimal | `decimal($c, total: 8, places: 2)`, `float`, `double` |
| String | `string($c, length: 100)`, `char`, `text`, `tiny/medium/longText` |
| Boolean | `boolean` |
| Date | `date`, `dateTime`, `dateTimeTz`, `time`, `timeTz`, `timestamp`, `timestamps`, `timestampsTz`, `softDeletes`, `softDeletesTz`, `year` |
| JSON | `json`, `jsonb` (SQLite → TEXT) |
| UUID/ULID | `uuid`, `ulid`, `uuidMorphs`, `ulidMorphs`, `nullable*Morphs` |
| Relations | `foreignId`, `foreignIdFor(Model::class)`, `foreignUuid`, `foreignUlid`, `morphs`, `nullableMorphs` |
| Spatial | `geography` / `geometry` (`subtype`, `srid`; PG needs PostGIS) |
| Other | `binary`, `enum` / `enum(..., Enum::cases())`, `set`, `ipAddress`, `macAddress`, `rememberToken`, `vector('embedding', dimensions: 100)` |

PG vector: `Schema::ensureVectorExtensionExists()` first.

**Modifiers:** `nullable`, `default($v)` (or `Expression` for JSON defaults), `unsigned`, `after` / `first` (MariaDB/MySQL), `comment`, `charset` / `collation`, `useCurrent` / `useCurrentOnUpdate`, `virtualAs` / `storedAs`, `invisible`, `instant` (MySQL, append-only), `lock($mode)` (MySQL: none/shared/exclusive/default), `from`, `generatedAs` / `always` (PG identity).

**Change / rename / drop:** `$table->string('name', 50)->change()` — re-state every modifier you want to keep; indexes are not copied (`unique(false)` to drop). `renameColumn`, `dropColumn` (string or array). Aliases: `dropMorphs`, `dropRememberToken`, `dropSoftDeletes`, `dropTimestamps`.

### Indexes

| Create | Drop |
| --- | --- |
| `primary` / `unique` / `index` / `fullText` / `spatialIndex` | `dropPrimary` / `dropUnique` / `dropIndex` / `dropFullText` / `dropSpatialIndex` |
| Compound: `index(['account_id', 'created_at'])` | Pass column array to generate conventional name |
| Optional name: `unique('email', 'unique_email')` | `renameIndex('from', 'to')` |
| `->online()` on PG/SQL Server | Concurrent / online index build |

### Foreign keys

```php
$table->unsignedBigInteger('user_id');
$table->foreign('user_id')->references('id')->on('users');

$table->foreignId('user_id')->constrained(); // users.id by convention
$table->foreignId('user_id')->constrained(table: 'users', indexName: 'posts_user_id');
$table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
```

Call modifiers **before** `constrained()`. Actions: `cascadeOnUpdate/Delete`, `restrictOn*`, `nullOn*`, `noActionOn*`. Drop: `dropForeign('posts_user_id_foreign')` or `dropForeign(['user_id'])`. Toggle: `Schema::enable/disableForeignKeyConstraints()` or `withoutForeignKeyConstraints(fn)`.

## Usage

`Schema::create` / `Schema::table` / `Schema::dropIfExists` / `Schema::rename`. Other connection: `Schema::connection('sqlite')->create(...)`. Existence: `hasTable`, `hasColumn`, `hasIndex`. Table extras: `engine('InnoDB')`, `charset` / `collation`, `temporary()`, `comment()` (MariaDB/MySQL/PG).

Events (extend `MigrationEvent`): `MigrationsStarted/Ended`, `MigrationStarted/Ended`, `NoPendingMigrations`, `SchemaDumped`, `SchemaLoaded`.

## Tips and tricks

- Name migrations `create_*_table` so the stub is prefilled.
- Commit schema dumps so new clones skip hundreds of files.
- Dump a **testing** connection too if tests use another DB.
- `foreignIdFor(User::class)` picks BIGINT / CHAR(36) / CHAR(26) from the model key type.

## Pitfalls

- `migrate:fresh` drops **all** tables on that connection, ignoring prefix — dangerous on shared DBs.
- Production commands prompt unless `--force`.
- `--isolated` is a no-op (exit 0) if another server holds the lock — migrations may not have run.
- Rename tables only after giving FKs **explicit** names; convention names still point at the old table.
- SQLite FKs are off unless enabled in database config.
- `change()` drops attributes you forget to repeat.
- `instant()` cannot combine with `after` / `first`.

## Short examples

```php
Schema::create('flights', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->timestamps();
});
```
