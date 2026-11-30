# Database: Getting Started

Source: [Laravel master — Database](https://laravel.com/docs/master/database) · [raw](https://raw.githubusercontent.com/laravel/docs/master/database.md)

## When to use

Configuring connections in `config/database.php`, running raw SQL, wrapping writes in transactions, splitting read/write hosts, inspecting schema, or opening the DB CLI. Prefer the [query builder](queries.md) or Eloquent for most app queries. Use this page for the `DB` facade, connections, and ops commands.

## Core API

| Surface | Role |
| --- | --- |
| `DB::select / insert / update / delete / statement` | Raw SQL with `?` or named bindings |
| `DB::scalar` | Single scalar from a SELECT |
| `DB::selectResultSets` | Stored procedures that return multiple result sets |
| `DB::unprepared` | SQL with no bindings (injection-prone) |
| `DB::connection($name)` | Named connection from `config/database.php` |
| `DB::connection()->getPdo()` | Underlying PDO |
| `DB::transaction(fn, attempts: n)` | Auto commit / rollback; deadlock retries |
| `DB::beginTransaction / commit / rollBack` | Manual transaction control |
| `DB::listen` | Per-query `QueryExecuted` callback |
| `DB::whenQueryingForLongerThan($ms, fn)` | Cumulative query-time budget per request |
| `Schema::getTables/Views/Columns/Indexes/ForeignKeys` | Programmatic inspect |
| `php artisan db [connection]` | Database CLI |
| `php artisan db:show / db:table / db:monitor` | Inspect / alert on open connections |

First-party engines: MariaDB 10.3+, MySQL 5.7+, PostgreSQL 10.0+, SQLite 3.26.0+, SQL Server 2017+. MongoDB via `mongodb/laravel-mongodb`.

## Usage

**Config.** Connections live in `config/database.php`; most keys come from `.env`. A single `url` / `DB_URL` (`driver://username:password@host:port/database?options`) can replace split host/user/pass vars. SQLite: `DB_CONNECTION=sqlite` and absolute `DB_DATABASE` path; installer creates `database/database.sqlite` and runs default migrations. SQLite foreign keys are **on** unless `DB_FOREIGN_KEYS=false`. SQL Server needs `sqlsrv` + `pdo_sqlsrv` and the Microsoft ODBC driver.

**Read / write hosts.** Add `read` / `write` arrays (usually just `host`) on a connection. Other options merge from the parent. Multiple read hosts: one is chosen at random per request. Optional `sticky => true`: after a write in the current request, later reads use the write host so you can read your own writes.

**Multiple connections.** `DB::connection('sqlite')->select(...)`. Schema inspect: `Schema::connection('sqlite')->getColumns('users')`.

**Raw SQL.** `select` always returns an array of `stdClass`. Bind values — never interpolate user input. Named bindings: `where id = :id` with `['id' => 1]`. `update` / `delete` return affected row counts. `statement` for DDL that returns nothing.

**Transactions.** Closure form commits on success, rolls back and rethrows on exception. `attempts` retries deadlocks then throws. Manual `beginTransaction` / `commit` / `rollBack` if you need full control. These methods cover query builder **and** Eloquent.

**Inspect / monitor.** `db:show [--database=pgsql] [--counts] [--views]` (counts/views can be slow). `db:table users`. Schedule `db:monitor --databases=mysql,pgsql --max=100` every minute and listen for `DatabaseBusy` — the command alone does not send mail.

```php
Schema::getTables();
Schema::getViews();
Schema::getColumns('users');
Schema::getIndexes('users');
Schema::getForeignKeys('users');
Schema::connection('sqlite')->getColumns('users');
```

## Tips and tricks

- Parameter binding is the SQL-injection guard for `select` / `insert` / `update` / `delete`.
- `QueryExecuted` exposes `$query->sql`, `bindings`, `time`, and `toRawSql()`.
- `sticky` is request-scoped; it does not fix replica lag across requests.
- PHP 8.5+ MySQL SSL CA option is `\Pdo\Mysql::ATTR_SSL_CA`; older PHP uses `\PDO::MYSQL_ATTR_SSL_CA`.
- `php artisan db mysql` opens a non-default connection’s CLI.

## Pitfalls

- `unprepared` does not bind parameters — never put user input in it.
- `statement` / `unprepared` inside a transaction can trigger MySQL [implicit commits](https://dev.mysql.com/doc/refman/8.0/en/implicit-commit.html) (e.g. `CREATE TABLE`), so Laravel’s transaction level is wrong.
- Read replicas without `sticky` can miss rows just written in the same request.
- `db:monitor` only dispatches `DatabaseBusy`; you must listen and notify yourself.
- `--counts` / `--views` on large databases are slow.

## Short examples

```php
DB::select('select * from users where active = ?', [1]);
DB::select('select * from users where id = :id', ['id' => 1]);
$burgers = DB::scalar("select count(case when food = 'burger' then 1 end) as burgers from menu");

DB::transaction(function () {
    DB::update('update users set votes = 1');
    DB::delete('delete from posts');
}, attempts: 5);

$users = DB::connection('sqlite')->select(/* ... */);

DB::listen(function (QueryExecuted $query) {
    $query->toRawSql();
});
```

Read / write hosts (only override `host`; credentials merge from the parent `mysql` array):

```php
'mysql' => [
    'driver' => 'mysql',
    'read' => ['host' => ['192.168.1.1', '196.168.1.2']],
    'write' => ['host' => ['192.168.1.3']],
    'sticky' => true,
    'database' => env('DB_DATABASE', 'laravel'),
    // username, password, charset, … shared
],
```

```php
Event::listen(function (DatabaseBusy $event) {
    Notification::route('mail', 'dev@example.com')
        ->notify(new DatabaseApproachingMaxConnections(
            $event->connectionName,
            $event->connections
        ));
});
```

SQLite:

```ini
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite
DB_FOREIGN_KEYS=false
```
