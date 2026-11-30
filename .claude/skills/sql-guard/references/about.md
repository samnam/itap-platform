# About sql-guard

Background a guard pass does not need. Kept out of SKILL.md so a guard pass reads only the rules.

## When the user pushes back

Point to the reference and its source. Many rules here are defaults with real
exceptions (foreign keys under an online schema-change tool, a surrogate `id`
everywhere, offset pagination on small lists): accept a stated reason, note what
is no longer enforced and what compensates, and follow the project. Do not accept
"it works on my machine" for a concurrency or migration-safety claim.

## What this skill does not do

- Administer a server: backups, replication setup, memory tuning, upgrades.
- Replace the engine's tools: `EXPLAIN`, the migration linter, the slow query log.
- Cover NoSQL stores, warehouses or stream processors beyond where they meet the
  relational database.
- Decide product questions (what must be unique, what may be deleted). It asks.

---

Distilled from *SQL Antipatterns, Volume 1* (Bill Karwin, 2nd ed.), *SQL
Performance Explained* (Markus Winand) and *Designing Data-Intensive Applications*
(Martin Kleppmann), extended with current engine documentation and engineering
practice listed in [references/sources.md](sources.md).
