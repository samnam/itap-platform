# MongoDB

Source: [Laravel master — MongoDB](https://laravel.com/docs/master/mongodb) · [raw](https://raw.githubusercontent.com/laravel/docs/master/mongodb.md)

## When to use

Document store instead of (or beside) SQL: high write load (analytics, IoT), replica-set HA, sharding, aggregation, text, geospatial. Records are BSON documents, not rows. Laravel’s page is the install/config on-ramp; Eloquent, query builder, cache, queues, and GridFS APIs are in the [MongoDB Laravel driver docs](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/).

Use `mongodb/laravel-mongodb` (Composer, officially maintained by MongoDB). PHP already has a native MongoDB driver; the package is the Eloquent/Laravel integration.

## Core API

| Piece | Role |
| --- | --- |
| `mongodb` PHP extension | Required to connect (`pecl install mongodb`) |
| `composer require mongodb/laravel-mongodb` | Laravel integration (fails if the extension is missing) |
| `MONGODB_URI` / `MONGODB_DATABASE` | `.env` DSN + database name |
| `config/database.php` connection `mongodb` | `driver` => `mongodb`, `dsn`, `database` |
| Eloquent on MongoDB | Collections instead of tables; extra **embedded** relations; raw driver + aggregation pipelines |
| Query builder | Complex queries against MongoDB |
| `mongodb` cache driver | TTL indexes drop expired cache keys |
| `mongodb` queue driver | Dispatch / process jobs |
| GridFS Flysystem adapter | File storage |
| Third-party packages | Most code that uses a DB connection or Eloquent can target MongoDB |

Local URI: `mongodb://localhost:27017`. Atlas: `mongodb+srv://<username>:<password>@<cluster>.mongodb.net/<dbname>?retryWrites=true&w=majority`. Add your IP to the Atlas IP Access List.

Herd / `php.new` already ship the `mongodb` extension. Otherwise PECL. Community Server: Windows, macOS, Linux, or Docker ([install guide](https://docs.mongodb.com/manual/administration/install-community/)).

## Usage

1. Install the extension (skip if Herd/`php.new`).
2. Run MongoDB locally or use Atlas.
3. Set env:

```ini
MONGODB_URI="mongodb://localhost:27017"
MONGODB_DATABASE="laravel_app"
```

4. `composer require mongodb/laravel-mongodb`
5. Register the connection:

```php
'connections' => [
    'mongodb' => [
        'driver' => 'mongodb',
        'dsn' => env('MONGODB_URI', 'mongodb://localhost:27017'),
        'database' => env('MONGODB_DATABASE', 'laravel_app'),
    ],
],
```

Then point models / cache / queue at `mongodb` as documented in the driver quick start: [MongoDB Laravel Quick Start](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/quick-start/).

Feature docs (current driver, not duplicated in Laravel’s page):

| Topic | Driver doc |
| --- | --- |
| Eloquent models, embedded relations, raw + aggregations | [Eloquent](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/eloquent-models/) |
| Query builder | [Query builder](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/query-builder/) |
| Cache (TTL indexes) | [Cache](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/cache/) |
| Queues | [Queues](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/queues/) |
| GridFS | [Filesystems](https://www.mongodb.com/docs/drivers/php/laravel-mongodb/current/filesystems/) |

## Tips and tricks

- Treat MongoDB as another named connection next to `mysql` — same `DB::connection('mongodb')` idea as [database.md](database.md).
- TTL cache entries need the MongoDB cache driver, not a generic database cache store.
- Atlas from a laptop: IP allow-list first, then the `mongodb+srv://` URI.
- Keep using Eloquent packages that only need a connection; the Laravel page says most third-party DB/Eloquent packages work.

## Pitfalls

- Composer install **fails** without the `mongodb` extension. CLI `php.ini` and the web SAPI can differ — enable the extension in **both**.
- Laravel’s own docs do **not** define schema/migrations like SQL Blueprint; collection shape is document-oriented. Use the MongoDB driver docs for models and queries.
- Native PHP MongoDB driver alone is not the Eloquent integration — you want `mongodb/laravel-mongodb`.
- Do not commit Atlas passwords in the URI; use env vars.
- SQL-only helpers (`paginate` count queries, SQL joins, FK constraints in migrations) are not 1:1 on documents — check driver docs before copying SQL patterns.

## Short examples

```shell
pecl install mongodb
composer require mongodb/laravel-mongodb
```

```ini
MONGODB_URI="mongodb+srv://<username>:<password>@<cluster>.mongodb.net/<dbname>?retryWrites=true&w=majority"
MONGODB_DATABASE="laravel_app"
```

```php
'mongodb' => [
    'driver' => 'mongodb',
    'dsn' => env('MONGODB_URI', 'mongodb://localhost:27017'),
    'database' => env('MONGODB_DATABASE', 'laravel_app'),
],
```
