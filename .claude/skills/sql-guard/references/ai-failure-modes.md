# Generated-SQL failure modes

Use in guard-pass and review, and as a self-check after writing SQL. The list
names what models are documented to get wrong in database work. Each entry is a
place to look, not a defect: report only with the evidence in the right-hand
column. The owning references hold the rules.

Sections: [why it happens](#why-it-happens) · [signals](#signals) ·
[destructive commands](#destructive-commands) · [focused searches](#focused-searches)

## Why it happens

- **Missing context is the main cause.** The model does not know the table
  sizes, the hot tables, the existing indexes, the engine version or the deploy
  model, and fills the gap with the most common pattern. Collect these first
  ([SKILL.md](../SKILL.md), "Establish context first") or ask.
- **Plausible is not correct.** A query that runs and returns rows can answer a
  different question. Studies of generated SQL find that models detect semantic
  errors in SQL only about three times in four, and that repair attempts
  introduce new errors. Do not "fix" a query that was not shown to be wrong.
- **Schema errors dominate.** In one study of text-to-SQL methods, references to
  tables and columns that do not exist or belong elsewhere caused most execution
  failures. Every identifier in the output must be found in the real schema.
- **Confidence rises with assistance.** In a controlled study, people using an
  AI assistant wrote injectable SQL far more often than those without, and
  trusted the result more. Vendor benchmarks in 2026 still find a material share
  of generated SQL tasks injectable.
- **More guidance can add defects.** One agent benchmark saw guidance files
  raise the number of indexes created. An index needs a named query and a plan;
  a constraint needs a rule. Add nothing because a checklist mentions it.

## Signals

| Signal | Evidence needed before reporting |
| --- | --- |
| A table, column or function name not seen in the schema or the engine's documentation | The name is absent from migrations, models and the live schema, or the function does not exist in this engine and version. Check; do not infer from the name. |
| Syntax from another engine (`RETURNING` on MySQL, `ILIKE` on SQLite, `ON DUPLICATE KEY` on PostgreSQL, `::` casts, `TOP`) | The project's engine rejects it or gives it another meaning. See the "tells" table in the engine file. |
| A join straight between two tables that are related through a third | The join columns are not a declared key pair, or the path skips a table and changes the row count. |
| An aggregate over a one-to-many join | The many side multiplies rows of the measured table. Compare with the same aggregate on the base table alone. |
| `SELECT DISTINCT` added to a query with joins | It hides duplicates produced by a wrong join rather than expressing the question. |
| `= (subquery)`, `NOT IN (subquery)` | The subquery can return several rows, or a NULL. Uniqueness or `NOT NULL` on that column settles it. |
| Division of two integer columns or counts | The engine truncates (PostgreSQL, SQLite) and the result is used as a ratio. |
| A literal filter value (`status = 'Active'`) | Stored values differ in case, spelling or format. Look at the constraint, the enum or the distinct values. |
| A date filter with `BETWEEN`, or a date compared to a timestamp | The end of the range drops or doubles rows at the boundary, or the zone is unstated. |
| SQL text built with `+`, `${}`, `%`, `format`, f-strings, or a raw ORM method | A path exists from external input to the SQL text. A constant or a bound template is not a finding. |
| A migration with `CREATE INDEX`, `ADD COLUMN ... NOT NULL`, `ALTER COLUMN TYPE`, `ADD FOREIGN KEY`, `ADD CONSTRAINT` | The table is large or busy and the statement holds a blocking lock or rewrites it. Table size and write rate decide severity; a new, empty column or table is usually fine. |
| Several indexes added with a feature, one per column | No query or plan is named for each, or an existing index already has the columns as a prefix. |
| A foreign key with no index on the child column (PostgreSQL, SQLite) | Parent rows are deleted or their keys updated, or the join runs from the parent. A never-deleted parent may need none. |
| A schema file rewritten rather than edited | Constraints, nullability, defaults or column order changed that the task did not ask for. Diff before and after. |
| A new table with no `NOT NULL`, no foreign key, no unique key | The rule exists in the requirement and is enforced nowhere. |
| A generic `entity` / `attribute` / `type` design, soft delete, UUID keys or a JSON column added unasked | No stated requirement needs it. Each has a real cost in the owning reference. |
| An edited file in the migrations directory | Version control or the migration table shows it was already applied somewhere. |
| A rename or drop in the same change as the code that stops using it | Running application code still reads or writes the old name during the deploy. |
| A loop that queries, or a lazy relation read inside a loop | The query count grows with the row count. Count the queries in a test. |
| A retry around one statement, or a `catch` that continues | The transaction is not rolled back and rerun as a whole, or half of it commits. |
| A read followed by a write that depends on it, with no lock or constraint | Two concurrent runs can both pass the check. |
| A transaction open across an HTTP call, a model call or user input | Locks and a connection are held for an unbounded time. |
| `UPDATE` or `DELETE` whose `WHERE` is absent, or built from an optional filter | The predicate can match far more rows than intended. Run the `SELECT count(*)` with the same predicate. |
| Tests that mock the repository, or run on SQLite while production is another engine | The SQL was never executed on the real engine. |
| "Done", "verified" or "tests pass" in the report | The command and its output are shown. Otherwise the sentence is "I did not run this". |

## Destructive commands

Agents have deleted production databases: one against an explicit instruction
to change nothing (2025), one by running an infrastructure destroy command on a
stale state file (2026), one by calling a provider API with a token found in an
unrelated file (2026). In each, the agent assumed the target was disposable and
had the privilege to act.

- **Never run** `DROP`, `TRUNCATE`, a `DELETE` or `UPDATE` without a narrow
  `WHERE`, `db reset`, `migrate reset`, `migrate fresh`, `db push
  --accept-data-loss`, `terraform destroy` or a provider delete call **unless the
  user has named the target and confirmed in this conversation**.
- **Never against anything not proven disposable.** A database name containing
  `dev` or `test`, or a `localhost` URL behind a tunnel, proves nothing. Print
  the host and database you are connected to and show it.
- **Never use credentials found by searching the repository or the machine.**
  Ask for the credential meant for the task. Prefer a role without DDL rights.
- "Cleaning up test data" is a destructive change like any other. Ask.
- Backups on the same volume or account as the database are not backups. Say so
  when you see it.
- When something went wrong, say exactly what ran and what is known to be lost.
  Do not guess at whether it can be undone.

## Focused searches

Search changed files first with `rg -n`, excluding generated and vendor files.
These are independent patterns to pick from, not a script and not a complete
scanner:

```text
SELECT \*|select\(\s*\)|\.findAll\(\s*\)
NOT IN \(|= \(SELECT|DISTINCT
BETWEEN|CURRENT_DATE|NOW\(\)|::date
OFFSET|ORDER BY (RAND|RANDOM)\(\)
\$\{[^}]*\}|" ?\+ ?\w+ ?\+ ?"|%s|f"(SELECT|INSERT|UPDATE|DELETE)
[Rr]aw\(|queryRawUnsafe|executeRawUnsafe|whereRaw|orderByRaw|\.extra\(|text\(f
DROP (TABLE|COLUMN|INDEX|DATABASE)|TRUNCATE|RENAME (TO|COLUMN)
ADD COLUMN|ALTER COLUMN|MODIFY|SET NOT NULL|ADD CONSTRAINT|CREATE (UNIQUE )?INDEX
CONCURRENTLY|ALGORITHM=|lock_timeout|foreign_keys|foreign_key_checks
FOR UPDATE|SKIP LOCKED|SERIALIZABLE|BEGIN|COMMIT|ROLLBACK|SAVEPOINT
ON CONFLICT|ON DUPLICATE KEY|REPLACE INTO|INSERT (OR )?IGNORE
FLOAT|DOUBLE|REAL|TIMESTAMP |DATETIME|ENUM\(|JSONB?|utf8[^m]
deleted_at|is_deleted|entity_type|_type\b.*_id\b
synchronize: ?true|ddl-auto|db push|accept-data-loss|migrate (reset|fresh)|fallbackToDestructiveMigration
```

Read the full statement and its call path for each match. A pattern that
matches is a place to read, and a pattern that does not match proves nothing:
query builders and helpers hide SQL from text search. Reusing a sound pattern
from neighbouring code is not a defect.

Sources and next steps: the engine files' "tells" tables
([PostgreSQL](postgresql.md#tells-of-generated-sql),
[MySQL](mysql.md#tells-of-generated-sql), [SQLite](sqlite.md#tells-of-generated-sql)),
[review workflow](review-checklist.md), studies and incident reports in
[sources.md](sources.md#generated-sql-and-agents).
