# Schema design

Use when creating or changing tables, keys, relationships or constraints, and when
reviewing a schema. Types and recurring modeling choices (money, time, IDs, soft
delete, tenancy) are in [types-and-modeling.md](types-and-modeling.md). Engine
syntax and limits are in [postgresql.md](postgresql.md), [mysql.md](mysql.md) and
[sqlite.md](sqlite.md).

Sections: [first questions](#first-questions) · [keys](#keys) ·
[foreign keys](#foreign-keys) · [multi-valued data](#multi-valued-data) ·
[variable attributes and subtypes](#variable-attributes-and-subtypes) ·
[references to several parents](#references-to-several-parents) ·
[hierarchies](#hierarchies) · [normalization](#normalization) ·
[duplicated and derived data](#duplicated-and-derived-data) ·
[NULL and constraints](#null-and-constraints) · [schema as code](#schema-as-code)

Every rule below has legitimate exceptions, listed as **Unless**. An exception
needs a reason the project can state; "it is more flexible" is not one.

## Contents

- First questions
- Keys
- Foreign keys
- Multi-valued data
- Variable attributes and subtypes
- References to several parents
- Hierarchies
- Normalization
- Duplicated and derived data
- NULL and constraints
- Schema as code

## First questions

Answer these before proposing tables. A schema is a set of bets about them.

1. **What are the entities and how do they relate?** One-to-many trees loaded
   whole suit an embedded document; many-to-one and many-to-many suit tables and
   joins. Data grows more connected over time: today's string (employer name)
   becomes an entity with its own page, and today's tree grows cross-links.
2. **Which queries and writes will run, and how often?** Name the read paths, the
   write rate, the largest table and its growth per month. Indexes, keys and
   denormalization follow from this list, not from the table shapes.
3. **What must never be wrong?** Uniqueness, balances, stock, overlapping bookings,
   state transitions. Each one becomes a constraint or a documented concurrency
   design ([transactions-and-concurrency.md](transactions-and-concurrency.md)).
4. **Who else writes?** Other services, scripts, admins with a SQL console, old app
   versions during a deploy. Rules that live only in one application's code do not
   bind them.

Do not shape the schema for a hypothetical future load. Start normalized, measure,
then change with evidence.

## Keys

- **Every table has a primary key.** It prevents duplicate rows, lets a statement
  address one row, gives foreign keys a target and is what row-based replication
  uses to find a row. "I don't need a primary key" usually means "I don't need a
  surrogate key".
- **A surrogate `id` does not protect the real identity.** If the business says
  `(article_id, tag_id)` or `email` or `(tenant_id, slug)` is unique, declare that
  `UNIQUE` (or make it the primary key). A join table keyed only by `id` accepts
  the same pair three times, and counts go wrong.
- **Intersection tables: key on the pair.** `PRIMARY KEY (a_id, b_id)`, plus an
  index starting with `b_id` for the reverse lookup. Add a surrogate only when
  something must reference a single association row.
- **Natural or surrogate?** Use a natural key when the attribute is guaranteed
  unique, never null and never changes (ISO country code, a code you issue). Use a
  surrogate when candidates can change or repeat, are long, or come from outside
  your control. Most real-world "natural keys" (email, national ID, phone) fail one
  of those tests. Then: surrogate primary key **and** a unique constraint on the
  natural identity.
- **Key name.** Follow the project. Where there is no convention: `id` in the
  owning table and `<entity>_id` in referencing tables, or `<entity>_id` in both;
  either is fine if used everywhere. A foreign key may be named for its role
  (`reported_by`).
- **Generate keys with the engine** (identity, sequence, auto-increment, or a UUID
  function), never with `SELECT MAX(id) + 1` or `COUNT(*) + 1`: two sessions read
  the same number. Read the generated value with `RETURNING` or the session-scoped
  last-insert function.
- **Size integer keys for the insert rate.** A signed 32-bit key lasts about 149
  days at 10,000 rows a minute. Use 64-bit for anything that grows: events, logs,
  messages, and every table that references them.
- **Gaps are normal; never renumber or reuse a key.** Rollbacks and deletes leave
  holes. Reusing an id attaches the old row's history (links, emails, caches,
  other systems) to a new row. Need consecutive numbers for display? Compute them:
  `ROW_NUMBER() OVER (ORDER BY ...)`.
- **No stored counter that restarts per group** ("invoice 1, 2, 3 per customer")
  unless the business truly requires it; it serializes inserts for the group.
  Number at query time with `ROW_NUMBER() OVER (PARTITION BY ...)`. When legally
  required (gapless invoice numbers), allocate from a locked counter row inside
  the same transaction and accept the contention.

## Foreign keys

**Declare a foreign key for every reference.** It binds every writer, including
forgotten code and ad hoc SQL; it rejects bad data at write time; and it removes
the check-then-write race that application-level checks have.

```sql
CREATE TABLE bugs (
  bug_id      BIGINT PRIMARY KEY,
  reported_by BIGINT NOT NULL,
  FOREIGN KEY (reported_by) REFERENCES accounts (account_id)
    ON DELETE RESTRICT
);
```

- **Choose `ON DELETE` on purpose.** `RESTRICT`/`NO ACTION` when the child is a
  record in its own right (orders of a customer). `CASCADE` when the child is part
  of the parent (lines of an order). `SET NULL` when the link is optional. A
  cascade on a large child table is one big, locking delete: check its size.
- **Index the referencing column(s)** unless the engine does it for you. Without
  it, every parent delete or key update scans the child table, and joins from the
  parent side are slow. Who creates that index differs per engine: see the engine
  files.
- **Checklist when declaring one**
  - The constraint sits on the child ("many") table and points at the parent.
  - It references a complete `PRIMARY KEY` or `UNIQUE` key, all columns, same order.
  - Column types match exactly, including signedness, character set and collation.
  - `SET NULL` only on nullable columns.
  - Constraint names are unique in the schema and follow a pattern you can find
    again when you need to drop one.
  - Tables in a reference cycle: create them first, add the constraints after.
  - Adding to a populated table: count orphans first (`LEFT JOIN parent ... WHERE
    parent.key IS NULL AND child.fk IS NOT NULL`) and fix the data, or the `ALTER`
    fails. On a large live table use the engine's online recipe
    ([migrations.md](migrations.md)).
- **Unless.** Real reasons teams run without foreign keys: an online schema-change
  tool or sharding layer that cannot handle them, measured lock contention on the
  parent row, a data cleanup in progress. Then the project needs a compensating
  check (a scheduled orphan query per relationship) and should say so. "Foreign
  keys are slow" with no measurement is not a reason. A design in which foreign
  keys *cannot* be declared (EAV, polymorphic `type` + `id`) is a design problem.

## Multi-valued data

**Data lives in rows; names live in the schema.** Never store a table or column
name as a value, and never put a data value into a table or column name. Four
common schemas break this rule:

| Shape | Looks like | Replace with |
| --- | --- | --- |
| Delimited list in a column | `account_ids = '12,34,56'` | Intersection table, one row per pair |
| Numbered columns | `tag1, tag2, tag3`, `phone_2` | Dependent table, one row per value |
| Cloned tables or columns per value | `orders_2024`, `revenue_2024` | One table with the value as a column; engine partitioning if size demands |
| Name stored as data | `attr_name`, `parent_type` | Real columns, real foreign keys (next two sections) |

Why they fail: searching needs pattern matching or `OR` chains that no index
serves; counting and joining need string tricks; nothing validates an element;
uniqueness cannot be declared; capacity is an arbitrary limit; a new value needs a
schema change; queries across clones are a `UNION` that must be edited forever.

**Unless.**
- The list is opaque to SQL: the application reads and writes it whole and no
  query filters, joins or counts its items. An array or JSON column then states
  the element type better than a delimited string.
- A fixed set of slots with different meanings (`reported_by`, `assigned_to`,
  `verified_by`) is three attributes, not a repeating group. Keep the columns.
- Archiving: moving old rows to a same-shaped table that is not queried together
  with the live one.
- Tenant-per-database at a scale where moving or restoring one tenant matters.

## Variable attributes and subtypes

**No entity-attribute-value table** (`entity_id, attr_name, attr_value`). It
cannot require an attribute, type a value, reference another table or keep names
consistent, and reading one entity back needs a join or pivot per attribute. It
rebuilds the database's catalog inside the database, with fewer features.

Choose by how the data is queried:

| Design | Shape | Fits when | Cost |
| --- | --- | --- | --- |
| Single-table inheritance | One table, a type column, union of all columns | Few subtypes, few subtype-only columns, queried together | Nullable columns; schema cannot say which column belongs to which subtype (add `CHECK`s) |
| Class-table inheritance | Base table with shared columns; one table per subtype whose primary key is also a foreign key to the base | Often queried across subtypes on shared columns; subtypes have many own columns | A join per read; "exactly one subtype row" needs extra enforcement |
| Concrete-table inheritance | One complete table per subtype | Subtypes rarely queried together | Shared columns repeated; no cross-table uniqueness; `UNION ALL` for "all" |
| Semi-structured column | Normal columns for shared attributes, one JSON column for the rest | Attributes are open-ended or user-defined | No types, `NOT NULL` or foreign keys inside the document; see [types-and-modeling.md](types-and-modeling.md#json-columns) |

To enforce "exactly one subtype" in class-table inheritance, carry the type in a
compound key: `UNIQUE (id, kind)` on the base, and in each subtype table a
`kind` column fixed by `CHECK` plus `FOREIGN KEY (id, kind)` to the base.

**Unless.** Inherited EAV you cannot change (a third-party product): do not pivot
in SQL; fetch the attribute rows and assemble the object in code.

## References to several parents

**A foreign key references exactly one table.** A `(parent_type, parent_id)` pair
(Rails `polymorphic: true`, Django `GenericForeignKey`, Laravel `morphTo`) cannot
be declared as a constraint, so nothing stops an id that does not exist or a type
string that names no table, and every query needs one outer join per possible
parent.

Three replacements:

1. **One link table per parent** (`bug_comments`, `feature_comments`), each with
   two real foreign keys. `UNIQUE (comment_id)` in each keeps a comment under one
   parent of that kind.
2. **A shared supertype table** (`issues`) that both parents reference with their
   primary key; children reference `issues`. This is class-table inheritance.
3. **One nullable foreign key per parent plus a check** that exactly one is set.
   Simple when the set of parents is small and stable.
   ```sql
   bug_id     BIGINT,
   feature_id BIGINT,
   FOREIGN KEY (bug_id)     REFERENCES bugs (bug_id),
   FOREIGN KEY (feature_id) REFERENCES features (feature_id),
   CHECK ((bug_id IS NULL) <> (feature_id IS NULL))
   ```

**Unless.** The ORM dictates the polymorphic form and the project has accepted it.
Then say what is unenforced and add the orphan check the database cannot run.

## Hierarchies

Store the parent reference (`parent_id` with a foreign key) and read with a
recursive common table expression. It is normalized, enforces integrity and is
supported by every current PostgreSQL, MySQL (8.0+) and SQLite (3.8.3+).

```sql
WITH RECURSIVE subtree AS (
  SELECT id, parent_id, 0 AS depth FROM categories WHERE id = :root
  UNION ALL
  SELECT c.id, c.parent_id, s.depth + 1
  FROM categories c JOIN subtree s ON c.parent_id = s.id
)
SELECT * FROM subtree;
```

Never read a tree with a fixed chain of self-joins (it caps the depth) or by
loading the whole table to build it in memory. Guard recursion against cycles
(a depth limit, or the engine's cycle detection) when the data is not guaranteed
acyclic.

Move to another design only for a measured need:

| Design | Subtree read | Insert/move | Integrity | Use when |
| --- | --- | --- | --- | --- |
| Adjacency list + recursive CTE | Good | One statement | Enforced | Default |
| Closure table (row per ancestor-descendant pair, with depth) | Best: plain indexed lookup | Several statements, more rows | Enforced | Subtree reads dominate and are hot; a node may sit in several trees |
| Path enumeration (`'1/4/6/'`) | Prefix `LIKE` | Easy insert, rewrite on move | None | Breadcrumbs, sort by hierarchy; treat as a derived column |
| Nested sets (`left`, `right`) | Range scan | Renumbers many rows | None | Rare writes, legacy schemas |

General graphs (anything links to anything): a `nodes` table and an `edges` table
with an index on **each** endpoint, traversed with the same recursive CTE.

## Normalization

Ask these of every new or changed table. Each "yes" is a fact stored in the wrong
place, which lets two copies disagree.

| Form | Question | Fix |
| --- | --- | --- |
| Relation | Can two rows be identical? Does any column mean different things on different rows? | Add a key; split the overloaded column |
| 1NF | Does a column hold several values, or do several columns hold the same kind of value? | One row per value in a dependent table |
| 2NF | With a compound key, does a non-key column depend on only part of it? | Move it to the table keyed by that part |
| 3NF | Does a non-key column describe another non-key column (`assignee_email` beside `assignee_id`)? | Keep it only in the table it describes |
| BCNF | With several candidate keys, does any column depend on less than a whole key? | Split by the determining column |
| 4NF | Does one intersection table carry two independent many-to-many relationships? | One table per relationship |
| 5NF | Does a compound-key table combine facts that could be recorded independently? | Separate tables per fact |

Normalization is not "move text into lookup tables with surrogate ids" and not
"split attributes as far as possible" (that is EAV). Its goal is that each fact is
stored once. Performance is not one of its goals and not automatically its cost.

## Duplicated and derived data

- **A point-in-time fact is not a duplicate.** The price on an order line, the tax
  rate applied, the shipping address used: copy them onto the row that records the
  event. Deriving history from current values rewrites the past.
- **Every other copy is derived data that needs an owner.** Cached counts, totals,
  denormalized names, summary tables, materialized views. Before adding one, say:
  which source is authoritative, what updates the copy (same transaction, trigger,
  job, change stream), how stale it may be, and how it is rebuilt from the source
  when wrong. A copy with no stated update path will drift.
- **Denormalize after measuring**, for a named query. It usually makes one query
  faster and several others harder. Try the index, the covering index and the
  engine's own generated column or materialized view first.
- **Keep heavy analytics off the transactional tables.** Reports that scan most of
  a large table belong on a replica or a warehouse copy, modeled for scans (one
  fact row per event, dimension tables around it), not paid for with extra indexes
  and denormalized columns on write-hot tables.

## NULL and constraints

- **`NOT NULL` wherever a row makes no sense without the value**; nullable for
  "unknown" or "not applicable". Decide per column; neither "everything nullable"
  nor "no NULLs anywhere".
- **No sentinel values** (`-1`, `0` in a foreign key, `'N/A'`, `1900-01-01`, a
  fake "Unassigned" parent row). They poison aggregates and force every query to
  special-case them. If several kinds of "missing" must be told apart, model the
  state explicitly.
- **A default only where a real default exists.** A `NOT NULL` column with no
  default is valid and often right.
- **State invariants as constraints**: `UNIQUE` for identity, `CHECK` for ranges
  and relations between columns (`ends_at > starts_at`, `quantity > 0`), foreign
  keys for references. Constraints document the rule and hold for every writer.
  Confirm the engine enforces what you declare (engine files: MySQL before 8.0.16
  ignored `CHECK`; SQLite ignores foreign keys unless enabled per connection).
- **Know how `UNIQUE` treats NULL** on your engine before relying on it for
  optional values or soft-deleted rows ([queries.md](queries.md#engine-differences-that-change-results)).
- **Avoid reserved words as identifiers** (`order`, `user`, `group`, `key`,
  `rank`, `desc`): they need quoting forever, and a version upgrade can reserve a
  word you already use.

## Schema as code

- Every schema object comes from a migration in the application's repository.
  Nothing is changed by hand on a server. See [migrations.md](migrations.md).
- Develop and test on the same engine, major version and settings as production
  (SQL mode, collation, isolation level, extensions). Features, defaults and even
  silent behaviors differ between versions; SQLite standing in for PostgreSQL in
  tests proves little about PostgreSQL.
- Document what the schema cannot say: units, valid states and transitions, why a
  column is nullable, relationships that have no constraint, which columns hold
  personal data.

Sources: Karwin, *SQL Antipatterns* 2nd ed., ch. 2-9, 14, 22, 24, 26-27 and
appendix; Kleppmann, *Designing Data-Intensive Applications*, ch. 1-3.
