# Database

Source: [Laravel master docs — Database](https://laravel.com/docs/master)

Master is the upcoming-release documentation branch. APIs can still change. These files compress the official Database TOC for coding agents — not a full copy.

First-party SQL engines: MariaDB 10.3+, MySQL 5.7+, PostgreSQL 10.0+, SQLite 3.26.0+, SQL Server 2017+. MongoDB is first-party via `mongodb/laravel-mongodb`.

| File | Official page | Use when |
| --- | --- | --- |
| [database.md](database.md) | [Getting Started](https://laravel.com/docs/master/database) | Connections, raw SQL, transactions, read/write hosts, `db:*` inspect/monitor |
| [queries.md](queries.md) | [Query Builder](https://laravel.com/docs/master/queries) | Fluent `DB::table()` select/where/join/aggregate/chunk/upsert |
| [pagination.md](pagination.md) | [Pagination](https://laravel.com/docs/master/pagination) | `paginate` / `simplePaginate` / `cursorPaginate`, Blade links, JSON |
| [migrations.md](migrations.md) | [Migrations](https://laravel.com/docs/master/migrations) | Schema versioning, column types, foreign keys, anonymous classes |
| [seeding.md](seeding.md) | [Seeding](https://laravel.com/docs/master/seeding) | `database/seeders`, factories, `db:seed`, `migrate:fresh --seed` |
| [redis.md](redis.md) | [Redis](https://laravel.com/docs/master/redis) | PhpRedis/Predis, `Redis` facade, pipeline, pub/sub |
| [mongodb.md](mongodb.md) | [MongoDB](https://laravel.com/docs/master/mongodb) | `mongodb/laravel-mongodb` install, DSN, Eloquent/cache/queue/GridFS |

Raw sources: [database.md](https://raw.githubusercontent.com/laravel/docs/master/database.md), [queries.md](https://raw.githubusercontent.com/laravel/docs/master/queries.md), [pagination.md](https://raw.githubusercontent.com/laravel/docs/master/pagination.md), [migrations.md](https://raw.githubusercontent.com/laravel/docs/master/migrations.md), [seeding.md](https://raw.githubusercontent.com/laravel/docs/master/seeding.md), [redis.md](https://raw.githubusercontent.com/laravel/docs/master/redis.md), [mongodb.md](https://raw.githubusercontent.com/laravel/docs/master/mongodb.md).

Related (other folders): Eloquent models/relations/factories live under `eloquent/`. Cache Redis store is Cache, not this Redis page.
