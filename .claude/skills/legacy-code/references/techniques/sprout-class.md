# Sprout Class

**Purpose:** Move new behavior into a brand-new class when the host class can't be instantiated in a test harness at all — so even Sprout Method won't compile.
**Enables:** neither sensing nor separation of the host class — creates an escape hatch around it instead.
**Safety:** Safe: the host gains one field/local and one call; the new class is developed and tested in complete isolation from the host.

## Use when
- Construction dependencies or hidden dependencies make the host too expensive to get into a harness right now.
- The change is a self-contained calculation or piece of output that doesn't need the host's internals.
- The alternative is editing the host inline with zero test coverage.

## Steps
1. Find the exact spot in the host where the new behavior belongs.
2. Name a class for the new responsibility; sketch creating an instance and calling it at that spot (comment out until step 6).
3. Make the local variables the new class needs into its constructor arguments.
4. Give the new class a method that returns whatever the host needs back.
5. Develop the new class test-first, with no dependency on the host.
6. Uncomment the instantiation and call in the host.

## Example sketch
```
// host ReportRenderer can't be constructed in a test (DB in its ctor)
class TableHeaderBuilder {              // new, trivially testable
    String build() { return "<tr><th>Region</th><th>Total</th></tr>"; }
}
...
html += new TableHeaderBuilder().build(); // one new line in the host
```

## Pitfalls
- Feels like ceremony for a tiny bit of logic — that's the price of the host's untestability, not a flaw in the new class.
- A sprouted class can look arbitrary at first; revisit its name and boundaries once the domain concept it's carving out becomes clearer.
- Doesn't fix the host — the host stays untested and just as hard to construct as before.

## Modern notes
- In DI-friendly stacks (Spring, ASP.NET Core, NestJS), register the sprouted class as a proper service from the start — it's often the seed of a larger extraction.
- In Python/JS, a module of plain functions is frequently enough; skip the class ceremony unless the new responsibility genuinely needs state.

## Related
`references/techniques/sprout-method.md`, `references/techniques/wrap-class.md`, `references/techniques/extract-interface.md`, `references/playbooks/urgent-change-no-tests.md`, `references/playbooks/cant-instantiate-in-test-harness.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\06_chapter_6_i_don_t_have_much_time_and_i_have_to_change_it\chapter.md (section "Sprout Class")
