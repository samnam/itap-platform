# Sources and maintenance

Read this when checking a claim, citing a finding or updating the skill. The
other references name their sources at the end; this file holds the links.

Baseline: **2026-11-20**. Version facts were read on that date: PostgreSQL 15 to
19 supported (19.0 released 2026-11-19), MySQL 8.4 LTS and 9.7 LTS supported
(8.0 ended April 2026), SQLite 3.54.1 current. A live URL may describe a newer
version than the project runs. Before reporting a default, a deprecation or a
version gate, check the documentation for the installed version.

Sections: [books](#books) · [resolve sources by question](#resolve-sources-by-question) ·
[generated SQL and agents](#generated-sql-and-agents) · [defaults, not rules](#defaults-not-rules) ·
[not verified](#not-verified) · [how to weigh a source](#how-to-weigh-a-source)

## Contents

- Books
- Resolve sources by question
- Generated SQL and agents
- Defaults, not rules
- Not verified
- How to weigh a source

## Books

| Book | Used for |
| --- | --- |
| Bill Karwin, *SQL Antipatterns, Volume 1*, 2nd ed., Pragmatic Bookshelf, 2022 | [Schema design](schema-design.md), [types](types-and-modeling.md), [queries](queries.md), [security](security.md), parts of [data access](data-access.md) |
| Markus Winand, *SQL Performance Explained*, 2012; web edition at [use-the-index-luke.com](https://use-the-index-luke.com/) | [Indexing and performance](indexing-and-performance.md), pagination ([no offset](https://use-the-index-luke.com/no-offset)) |
| Martin Kleppmann, *Designing Data-Intensive Applications*, 1st ed., O'Reilly, 2017 | [Transactions](transactions-and-concurrency.md), [distributed data](distributed-data.md), encoding and schema evolution in [migrations](migrations.md) |

The books predate current engine versions. Where a book and current engine
documentation disagree on behavior, the documentation wins and the engine file
says so. The books' design reasoning does not age the same way.

## Resolve sources by question

| Question | Primary sources |
| --- | --- |
| PostgreSQL behavior, locks, types | [Manual](https://www.postgresql.org/docs/current/): [ALTER TABLE](https://www.postgresql.org/docs/current/sql-altertable.html), [explicit locking](https://www.postgresql.org/docs/current/explicit-locking.html), [constraints](https://www.postgresql.org/docs/current/ddl-constraints.html), [CREATE INDEX](https://www.postgresql.org/docs/current/sql-createindex.html), [isolation](https://www.postgresql.org/docs/current/transaction-iso.html), [vacuuming](https://www.postgresql.org/docs/current/routine-vacuuming.html), [EXPLAIN](https://www.postgresql.org/docs/current/using-explain.html); [release notes](https://www.postgresql.org/docs/release/19.0/); [versioning policy](https://www.postgresql.org/support/versioning/); wiki [Don't Do This](https://wiki.postgresql.org/wiki/Don%27t_Do_This) |
| MySQL behavior, DDL algorithms, versions | Reference manuals [8.4](https://dev.mysql.com/doc/refman/8.4/en/) and [9.7](https://dev.mysql.com/doc/refman/9.7/en/); [release notes](https://dev.mysql.com/doc/relnotes/mysql/); [end-of-life dates](https://endoflife.date/mysql); [Jepsen on MySQL 8.0.34](https://jepsen.io/analyses/mysql-8.0.34) |
| MySQL online schema change | [gh-ost limits](https://github.com/github/gh-ost/blob/master/doc/requirements-and-limitations.md), [pt-online-schema-change](https://docs.percona.com/percona-toolkit/pt-online-schema-change.html), [Spirit](https://github.com/block/spirit), [Vitess DDL strategies](https://vitess.io/docs/user-guides/schema-changes/ddl-strategies/), [Skeema options](https://www.skeema.io/docs/options/) |
| SQLite behavior | [Datatypes](https://sqlite.org/datatype3.html), [quirks](https://sqlite.org/quirks.html), [STRICT](https://sqlite.org/stricttables.html), [ALTER TABLE](https://sqlite.org/lang_altertable.html), [foreign keys](https://sqlite.org/foreignkeys.html), [WAL](https://sqlite.org/wal.html), [transactions](https://sqlite.org/lang_transaction.html), [isolation](https://sqlite.org/isolation.html), [pragmas](https://sqlite.org/pragma.html), [planner](https://sqlite.org/optoverview.html), [EXPLAIN QUERY PLAN](https://sqlite.org/eqp.html), [UPSERT](https://sqlite.org/lang_upsert.html), [conflict clauses](https://sqlite.org/lang_conflict.html), [how to corrupt](https://sqlite.org/howtocorrupt.html), [over a network](https://sqlite.org/useovernet.html), [when to use](https://sqlite.org/whentouse.html), [security](https://sqlite.org/security.html), [release log](https://sqlite.org/changes.html) |
| SQLite on devices and in frameworks | [Android bundled versions](https://developer.android.com/reference/android/database/sqlite/package-summary), [Android SQLite performance](https://developer.android.com/topic/performance/sqlite-performance-best-practices), [Room migrations](https://developer.android.com/training/data-storage/room/migrating-db-versions), [Android SQL injection](https://developer.android.com/privacy-and-security/risks/sql-injection), [Drift migrations](https://drift.simonbinder.eu/migrations/), [sqflite docs](https://github.com/tekartik/sqflite/blob/master/sqflite/doc/opening_db.md), [GRDB](https://github.com/groue/GRDB.swift/blob/master/README.md), [iOS versions (community)](https://github.com/yapstudios/YapDatabase/wiki/SQLite-version-(bundled-with-OS)) |
| Hosted and replicated SQLite | [Cloudflare D1 limits](https://developers.cloudflare.com/d1/platform/limits/), [Litestream tips](https://litestream.io/tips/), [LiteFS](https://fly.io/docs/litefs/how-it-works/), [Turso concurrent writes](https://docs.turso.tech/tursodb/concurrent-writes), [libSQL extensions](https://github.com/tursodatabase/libsql/blob/main/libsql-sqlite3/doc/libsql_extensions.md) |
| Zero-downtime migrations | [GitLab migration style guide](https://docs.gitlab.com/development/migration_style_guide/), [GitLab avoiding downtime](https://docs.gitlab.com/development/database/avoiding_downtime_in_migrations/), [GitLab batched migrations](https://docs.gitlab.com/development/database/batched_background_migrations/), [strong_migrations](https://github.com/ankane/strong_migrations), [Stripe online migrations](https://stripe.com/blog/online-migrations), [Fowler and Sadalage, evolutionary database design](https://martinfowler.com/articles/evodb.html), [parallel change](https://martinfowler.com/bliki/ParallelChange.html), [Prisma expand and contract](https://www.prisma.io/dataguide/types/relational/expand-and-contract-pattern), [PlanetScale renames](https://planetscale.com/docs/learn/handling-table-and-column-renames) |
| Migration and SQL linters | [squawk rules](https://squawkhq.com/docs/rules), [Atlas analyzers](https://atlasgo.io/lint/analyzers), [Skeema options](https://www.skeema.io/docs/options/), [sqlfluff rules](https://docs.sqlfluff.com/en/stable/reference/rules.html), [pgroll](https://github.com/xataio/pgroll) |
| Injection and data protection | OWASP cheat sheets: [SQL injection prevention](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html), [query parameterization](https://cheatsheetseries.owasp.org/cheatsheets/Query_Parameterization_Cheat_Sheet.html), [password storage](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html), [mass assignment](https://cheatsheetseries.owasp.org/cheatsheets/Mass_Assignment_Cheat_Sheet.html), [database security](https://cheatsheetseries.owasp.org/cheatsheets/Database_Security_Cheat_Sheet.html), [cryptographic storage](https://cheatsheetseries.owasp.org/cheatsheets/Cryptographic_Storage_Cheat_Sheet.html), [logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html), [error handling](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html) |
| ORM raw-query methods | [Rails](https://rails-sqli.org/), [Django](https://docs.djangoproject.com/en/5.2/topics/db/sql/), [SQLAlchemy](https://docs.sqlalchemy.org/en/20/core/sqlelement.html), [Sequelize](https://sequelize.org/docs/v6/core-concepts/raw-queries/), [Knex](https://knexjs.org/guide/raw.html), [Prisma](https://www.prisma.io/docs/orm/prisma-client/using-raw-sql/raw-queries), [TypeORM](https://typeorm.io/docs/query-builder/select-query-builder/), [Laravel](https://laravel.com/docs/12.x/queries) |
| Identifiers | [RFC 9562 (UUID)](https://www.rfc-editor.org/rfc/rfc9562.html), [ULID spec](https://github.com/ulid/spec), [PlanetScale on UUID keys](https://planetscale.com/blog/the-problem-with-using-a-uuid-primary-key-in-mysql), [Buildkite on UUIDv7](https://buildkite.engineering/goodbye-integers-hello-uuids/) |
| Time and money | [Skeet, storing UTC is not a silver bullet](https://codeblog.jonskeet.uk/2019/03/27/storing-utc-is-not-a-silver-bullet/), [Stripe currencies](https://docs.stripe.com/currencies) |
| Idempotency and two systems | [Stripe idempotency](https://stripe.com/blog/idempotency), [Brandur, idempotency keys](https://brandur.org/idempotency-keys), [transactional outbox](https://microservices.io/patterns/data/transactional-outbox.html), [saga](https://microservices.io/patterns/data/saga.html), [optimistic offline lock](https://martinfowler.com/eaaCatalog/optimisticOfflineLock.html) |
| Multi-tenancy | [Microsoft multitenant storage](https://learn.microsoft.com/en-us/azure/architecture/guide/multitenant/approaches/storage-data), [Citus multi-tenant](https://docs.citusdata.com/en/stable/use_cases/multi_tenant.html) |
| Query count, pools, pagination | [GitLab pagination guidelines](https://docs.gitlab.com/development/database/pagination_guidelines/), [GitLab transaction guidelines](https://docs.gitlab.com/development/database/transaction_guidelines/), [HikariCP pool sizing](https://github.com/brettwooldridge/HikariCP/wiki/About-Pool-Sizing), [PgBouncer features](https://www.pgbouncer.org/features.html), [Bullet](https://github.com/flyerhzm/bullet), [Prosopite](https://github.com/charkost/prosopite) |
| ORM schema tools in production | [Prisma development and production](https://www.prisma.io/docs/orm/prisma-migrate/workflows/development-and-production), [Spring Boot database initialization](https://docs.spring.io/spring-boot/how-to/data-initialization.html), [TypeORM data source options](https://typeorm.io/docs/data-source/data-source-options/) |
| Style | [sqlstyle.guide](https://sqlstyle.guide/), [GitLab SQL guidelines](https://docs.gitlab.com/development/sql/), [sqlfluff rules](https://docs.sqlfluff.com/en/stable/reference/rules.html) |

## Generated SQL and agents

Studies and write-ups behind [ai-failure-modes.md](ai-failure-modes.md):

- Text-to-SQL error studies: [arXiv 2501.09310](https://arxiv.org/html/2501.09310v1),
  [Spider 2.0, arXiv 2411.07763](https://arxiv.org/html/2411.07763),
  [BIRD, arXiv 2305.03111](https://arxiv.org/abs/2305.03111),
  [arXiv 2503.11984](https://arxiv.org/abs/2503.11984).
- Security of assisted code: [Perry et al., arXiv 2211.03622](https://arxiv.org/html/2211.03622v3),
  [Pearce et al., arXiv 2108.09293](https://arxiv.org/abs/2108.09293),
  [Veracode, spring 2026](https://veracode.com/blog/spring-2026-genai-code-security).
- Practice reports: [Lincoln Loop on agent-written index migrations](https://lincolnloop.com/blog/claude-pitfalls-database-indexes/),
  [Yugabyte agent benchmark](https://www.yugabyte.com/blog/benchmarking-ai-coding-agents-for-distributed-sql-lessons/),
  [Red Gate on generated database code](https://www.red-gate.com/simple-talk/ai/vibe-coding-and-databases-the-hidden-risks-of-ai-generated-database-code/),
  [Omni on text-to-SQL](https://omni.co/blog/why-text-to-sql-fails).
- Incidents: [The Register, July 2025](https://www.theregister.com/2025/07/21/replit_saastr_vibe_coding_incident),
  [a first-hand account, February 2026](https://aishippingblog.com/p/how-i-dropped-our-production-database),
  [Computing, 2026](https://www.computing.co.uk/news/2026/ai/ai-coding-agent-goes-rogue).

Weigh them accordingly. The studies measure text-to-SQL benchmarks and older
models, not current agents in a real codebase. The vendor figures come from
the vendors' own task sets. The incidents are known from news reports and the
affected users' accounts. They justify where to look, not a failure rate.

## Defaults, not rules

Practitioners with real systems disagree on these. The skill states a default;
a project that chose otherwise is not wrong for that reason. In a review,
present the cost of the choice, not a verdict.

| Topic | Positions | Default here |
| --- | --- | --- |
| Down migrations | GitLab requires a tested `down`; Fowler and Sadalage rely on roll-forward and code that works with both versions | Follow the project's tool. Never call a `down` that loses data a rollback |
| Soft delete | [Brandur](https://brandur.org/soft-deletion): avoid `deleted_at`, move rows to another table; ORM plugins keep it for undo and audit | Needs a stated reason and its checks ([types](types-and-modeling.md#deleting-rows)) |
| UUID or integer keys | PlanetScale: random UUIDs hurt clustered indexes; Buildkite: UUIDv7 as the only key | Integer or time-ordered id; never a random UUID as a clustered key ([types](types-and-modeling.md#identifiers)) |
| Creation time visible in UUIDv7 / ULID | The RFC calls the exposure small; some teams keep a separate public id | Separate public id only when creation time is private |
| Table and column naming | Singular or plural, `id` or `<table>_id`, keyword case | The project's convention |
| `BETWEEN` | sqlstyle.guide prefers it; the PostgreSQL wiki says not for timestamps | Half-open ranges for time |
| `varchar(n)` or `text` (PostgreSQL) | Wiki: `text` plus a `CHECK` for real limits; GitLab: every text column limited | `text`, with a limit where the rule is real |
| Enumerations | Native enum, `CHECK`, lookup table, integer mapped in code | By how often the list changes ([types](types-and-modeling.md#enumerations)) |
| Polymorphic associations, single-table inheritance | GitLab forbids both; Rails, Django and Laravel ship them | Avoid polymorphic references; judge inheritance mapping by the subtype differences |
| Row-level security for tenants | Cloud guidance recommends it for shared tables; many teams find identity propagation and testing too costly | One enforced place for tenant scope; RLS is one option |
| CTEs | sqlfluff prefers them; GitLab treats them as a possible optimisation fence | Readability first, then check the plan |
| Foreign keys on very large MySQL estates | Some operators forbid them for online schema change tooling | Declare them unless the tooling in use cannot work with them |
| bcrypt | OWASP lists it for existing systems only; many frameworks default to it | Argon2id for new systems; keep a sound bcrypt setup |
| Pool size formula | HikariCP's formula is unvalidated for current storage | A starting point for load tests |
| SQLite `synchronous` in WAL | sqlite.org recommends `NORMAL` for most; `FULL` is the default and the durable one | `NORMAL`, `FULL` where a commit is acknowledged elsewhere |
| SQLite `AUTOINCREMENT` | sqlite.org: avoid unless needed; sync designs want ids never reused | Off, on when ids leave the database and rows are deleted |
| SQLite `STRICT` | Many enable it everywhere; old runtimes cannot open the file | On when the runtime floor allows |
| SQLite `WITHOUT ROWID`, `mmap_size`, `temp_store` | Measured wins in some workloads, losses or risk in others | Measure first |
| N+1 on in-process SQLite | sqlite.org: not a problem; Android guidance: still iterate in SQL | Fine in process, not over a network or a slow binding |
| Does guidance help agents? | One benchmark saw guidance raise scores overall and raise index counts | Advice phrased as a test: which query, which plan, which rule |

## Not verified

Facts the research could not confirm on a primary page. Check before quoting:

- SQLite bundled with iOS 17 and later; the exact minor version on Android API
  21 to 23; which optional modules (FTS5, JSON before 3.38, math functions) each
  platform compiles in.
- The exact syntax and limits of SQLite 3.53's `ALTER TABLE` forms for `CHECK`
  constraints.
- OWASP PBKDF2 iteration counts for hashes other than HMAC-SHA256.
- The exact injectable-code percentages in the assisted-coding study (the paper
  presents them inconsistently).
- Method-level details in the ORM escape-hatch table for some libraries
  (ActiveRecord `order` and `pluck`, TypeORM `orderBy`, Drizzle, Entity
  Framework, Go): from general knowledge. Confirm against the installed version.
- Row-value comparison as an index range per engine; MySQL's per-statement
  placeholder limit.

## How to weigh a source

- **Engine documentation for the installed version** settles what a statement
  does. A blog post, this skill and a book do not.
- **Books and engineering blogs** explain design choices. They do not make a
  choice mandatory for a project of a different size or shape.
- **OWASP guidance** identifies threats and controls. Report an actual exposure
  with its path, not a deviation from a cheat sheet.
- **A company's style guide** (GitLab, Stripe, PlanetScale) documents what works
  at that company's scale and tooling. Use it as an option when the project is
  silent.
- **Linter rules** encode someone's defaults. A lint warning is a place to
  look; the table size and the lock decide whether it is a finding.
- If a source cannot be read, use the installed engine, its documentation or a
  test, and say what remains unverified. Never invent a URL, a version number or
  a citation.
