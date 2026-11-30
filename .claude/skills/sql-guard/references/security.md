# Security

Use for any SQL built at run time, any change to roles or grants, and any table
holding credentials or personal data. Engine-specific controls (row-level
security, `SECURITY DEFINER`, definer rights) are in the engine files.

Sections: [injection](#injection) · [what a parameter cannot carry](#what-a-parameter-cannot-carry) ·
[ORM escape hatches](#orm-escape-hatches) · [mass assignment and scoping](#mass-assignment-and-scoping) ·
[roles and privileges](#roles-and-privileges) · [secrets and transport](#secrets-and-transport) ·
[passwords and tokens](#passwords-and-tokens) · [sensitive data](#sensitive-data) ·
[logs and errors](#logs-and-errors) · [review procedure](#review-procedure)

## Contents

- Injection
- What a parameter cannot carry
- ORM escape hatches
- Mass assignment and scoping
- Roles and privileges
- Secrets and transport
- Passwords and tokens
- Sensitive data
- Logs and errors
- Review procedure

## Injection

**No external content ever becomes SQL syntax.** Values are bound as parameters;
everything that is not a value comes from a fixed list in code. This rule has no
legitimate exception in application code.

```python
cur.execute("UPDATE accounts SET email = %s WHERE id = %s", [email, user_id])
```

What each other defence does **not** cover:

- **Escaping or quoting by hand** only protects values inside quoted literals. It
  does nothing for an unquoted number (`WHERE id = {id}` with `5 OR TRUE`),
  differs per dialect and server setting, and is forgotten on one variable.
- **Stored procedures** are safe only when their SQL is fixed. A procedure that
  concatenates its arguments into dynamic SQL is as injectable as the caller.
  Bind inside too (`EXECUTE ... USING` in PL/pgSQL).
- **An ORM or query builder** protects the calls that take values. Any method
  that takes a SQL string fragment does not.
- **Input validation** (a regex, a cast to integer) reduces the surface and is
  worth doing, but is not the control.

Also:

- **"External" includes your own database.** A string read back from a table and
  concatenated into another statement is second-order injection. Parameterize
  every statement, whatever the origin of the value.
- **Check that the driver sends parameters separately.** Some libraries
  interpolate client-side (emulated prepares, "replacements"). Prefer true binds.
- **A placeholder inside quotes is text**: `WHERE name LIKE '%?%'` searches for a
  literal question mark. Build the pattern in the bound value, or with
  `'%' || ? || '%'` (`CONCAT('%', ?, '%')` in MySQL).
- **Skewed-value optimisation is never a reason to interpolate input.** Where a
  literal helps the planner, it comes from a fixed set in code.

## What a parameter cannot carry

A placeholder stands for one value. It cannot stand for a table or column name, a
sort direction, a keyword, an operator or a list.

- **Identifiers and keywords: map input to a fixed list.**
  ```js
  const SORTABLE = { newest: 'created_at', title: 'title' };
  const col = SORTABLE[req.query.sort] ?? 'created_at';
  const dir = req.query.dir === 'asc' ? 'ASC' : 'DESC';
  db.query(`SELECT id, title FROM posts ORDER BY ${col} ${dir} LIMIT $1`, [limit]);
  ```
  Quoting an identifier (`format('%I')`, `??` in Knex) stops syntax injection but
  still lets the caller pick any column. The allow-list is still needed, and it
  also keeps schema names out of the API.
- **`IN` lists: one placeholder per element**, or the library's list expansion, or
  an array parameter (`= ANY($1)` in PostgreSQL). Handle the empty list (`IN ()`
  is a syntax error) and the engine's parameter limit.
- **`LIMIT` and `OFFSET`**: parse to an integer and clamp in code, then bind.
- **`LIKE` patterns**: binding stops injection, not pattern abuse. Escape `%`,
  `_` and the escape character in user text, and state the escape character:
  `WHERE name LIKE :p ESCAPE '\'`.
- **Dynamic filters**: build the `WHERE` from fixed fragments chosen by code, each
  with its own bound value.

## ORM escape hatches

Every use of these with a string that input can influence is a finding until
shown otherwise. Search for them in the diff.

| Library | Injectable with built strings | Safe form |
| --- | --- | --- |
| ActiveRecord | String conditions in `where`, `find_by`, `exists?`; `order`, `joins`, `from`, `group`, `having`, `select`, `pluck`, `update_all` with interpolation | Hash conditions, `?` or named placeholders |
| Django | `raw()`, `cursor.execute()` with formatting or quoted `%s`, `extra()`, `RawSQL` | `params=[...]`, ORM expressions |
| SQLAlchemy | `text()` built with f-strings, `literal_column()` | `text("... :name")` with bound parameters |
| Sequelize | `sequelize.query()` with concatenation, `literal()` | `bind` parameters |
| Knex | `raw`, `whereRaw`, `orderByRaw`, `havingRaw`, `joinRaw` | `?` and `??` bindings |
| Prisma | `$queryRawUnsafe`, `$executeRawUnsafe`, `Prisma.raw` | `$queryRaw` tagged template, `Prisma.sql`, `Prisma.join` |
| TypeORM | String fragments in `where()`, `orderBy()` | `:name` parameters, `:...list` |
| Drizzle | `sql.raw()` | `sql` tagged template |
| Laravel | `DB::raw`, `whereRaw`, `selectRaw`, `orderByRaw`, any user-chosen column | Bindings array, allow-listed columns |
| JPA / Hibernate | Concatenated JPQL/HQL or native queries | Named parameters, Criteria API |
| Entity Framework | `FromSqlRaw`, `ExecuteSqlRaw` with concatenation | `FromSql` / interpolated forms |
| JDBC, PDO, ADO.NET, Go `database/sql` | Concatenated or `Sprintf`-built statement text | Prepared statements with arguments |
| sqflite, Drift, Room | `rawQuery`/`execute`/`customSelect` with `$var` interpolation; `@RawQuery` built from input | `?` with an arguments list, `whereArgs`, typed queries |

Method names and safe forms change between versions: confirm against the
installed version's documentation before reporting.

## Mass assignment and scoping

- **Never pass a request body straight into a create or update.** The framework
  binds whatever keys arrive, so an extra `is_admin`, `tenant_id`, `price` or
  `owner_id` is written. Use an explicit allow-list or a DTO with only the
  user-editable fields. Block-lists rot: a column added later is writable by
  default.
- **Every query on owned data carries the ownership condition**:
  `WHERE id = :id AND tenant_id = :tenant` (or `owner_id`), including updates,
  deletes, joined tables and bulk operations. Looking a row up by id alone and
  checking ownership afterwards in code is easy to forget on one path.
- A random or opaque id is not an access check.
- Put tenant scoping in one place (a scoped repository, a default scope, a view,
  row-level security) rather than hand-written in every query.

## Roles and privileges

- **The application's database role can read and write its own tables and nothing
  more.** Not the owner, not a superuser or `root`, no DDL, no access to other
  databases. A successful injection, a bug or a confused agent can then do only
  what that role can do.
- **Migrations run under a separate role** with DDL rights, used only by the
  deploy job. Reporting and support tools get a read-only role, ideally on views
  that hide sensitive columns.
- **Separate accounts and databases per environment.** Development tooling and
  agents never hold production credentials. Ask for a narrower credential rather
  than use a broad one found in the repository.
- Audit and history tables are insert-only for the application role.
- A procedure or function that runs with its definer's rights is a privilege
  boundary: it needs fixed SQL, a fixed search path and an explicit grant list.
- SQLite has no roles: the controls are file permissions, which process opens
  the file, and never opening an untrusted database file with default settings.

## Secrets and transport

- **No credentials in source or in the repository**: no connection strings with
  passwords in code, committed config, migrations, seed files, test fixtures,
  Docker files or chat logs. Use a secrets manager or environment-specific
  configuration outside version control; rotate on exposure.
- **TLS to the database**, with the server certificate verified. The database
  port is reachable only from the hosts that need it. Clients (mobile, desktop,
  browser) never connect to the database directly.
- Encryption at rest protects stolen disks and backups, not a compromised
  application.

## Passwords and tokens

- **Passwords are hashed with a password-hashing function, never encrypted, never
  a fast hash** (MD5, SHA-1, plain SHA-256). Order of preference: Argon2id, then
  scrypt, then bcrypt for existing systems, PBKDF2 where a standard demands it.
  Baselines from the OWASP Password Storage Cheat Sheet as read on 2026-11-20
  (re-check before quoting; they rise over time):

  | Algorithm | Minimum |
  | --- | --- |
  | Argon2id | 19 MiB memory, 2 iterations, 1 thread (or 46 MiB with 1 iteration) |
  | scrypt | N = 2^17, r = 8, p = 1 |
  | bcrypt | Work factor 10 or more; input is cut at 72 bytes |
  | PBKDF2-HMAC-SHA256 | 600,000 iterations |

- **Use the library's hash-and-verify functions.** They generate a unique salt
  per password and return a self-describing string that stores algorithm,
  parameters and salt. Store that string in a text column wide enough for it (not
  `CHAR(60)`), so parameters can be raised by re-hashing at the next login.
- **The plaintext never appears in SQL.** Fetch the stored hash by account, verify
  in the application. `WHERE name = ? AND password = ?` puts passwords in
  statements, logs and the wire, and cannot tell "no such account" from "wrong
  password".
- **Reset, never recover.** A feature that can send a user their password proves
  reversible storage. A reset uses a random single-use token with a short expiry,
  stored hashed, sent only to an address already on file.
- **API keys and session tokens**: store a hash, show the value once. High-entropy
  random tokens can use a fast keyed hash; compare in constant time.

## Sensitive data

- **Know which columns hold personal or secret data**, and write it down. Without
  that, everything has to be treated as sensitive.
- **Collect and keep the minimum.** Every table of personal data has a retention
  rule and a deletion path that also covers history tables, soft-deleted rows,
  caches, search indexes, exports and (by expiry) backups.
- **Hash what you only need to verify; encrypt what you need to read back.** For
  fields that must stay secret even from someone with database access (tokens for
  third-party services, national ids, health data), use application-level
  encryption with keys held outside the database. An encrypted column cannot be
  indexed, sorted or range-queried; equality lookup needs a separate keyed hash.
  The strongest control is not storing the value.
- Sensitive columns stay out of `SELECT *`, default serializers, exports and
  analytics copies. Expose views without them to roles that do not need them.
- Development and test databases use synthetic or masked data, not a copy of
  production.

## Logs and errors

- **Log the statement with placeholders and the parameters separately**, and keep
  secrets and personal data out of the parameter log. ORM debug logging and slow
  query logs print bound values: check what they capture in production.
- **Never return a database error to the client.** Driver messages reveal table
  and column names, the engine and injection points. Return a generic error with
  a correlation id; log the detail server-side.
- No SQL, schema details or stack traces in HTML comments, API error bodies or
  client-visible debug output.

## Review procedure

For a security review of database code:

1. Find every statement built from variables: concatenation, interpolation,
   `format`, template literals, and every ORM method in the table above.
2. Trace each dynamic part to its origin: request, file, environment, another
   service, a queue, or a value read back from the database.
3. Confirm each is either bound as a value or chosen from a fixed list.
4. Check stored procedures, migrations and admin scripts the same way; dynamic
   SQL hides there.
5. For each query on owned data, find the tenant or owner condition.
6. For each create and update, find what limits the writable fields.
7. Check which role the application connects as and what it is granted.
8. Search the repository for credentials and connection strings.

A finding needs the path from an input to the SQL text. A grep hit on a raw-query
method whose argument is a constant or a properly bound template is not a finding.

Sources: Karwin, *SQL Antipatterns* 2nd ed., ch. 20-21; OWASP cheat sheets (SQL
Injection Prevention, Query Parameterization, Password Storage, Mass Assignment,
Database Security, Cryptographic Storage, Logging, Error Handling); ORM
documentation on raw queries; RFC 9562 section 8. Links in [sources.md](sources.md).
