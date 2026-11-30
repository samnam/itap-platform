# Link Substitution

**Purpose:** break dependencies in procedural code (or across compiled units generally) by swapping which compiled definition a call resolves to, when there's no object seam to override
**Enables:** both
**Safety:** the swap itself is mechanical, but the seam is invisible in the source — nothing about the call site tells a reader it might resolve elsewhere

## Use when
- The language has no interfaces/inheritance to exploit (plain C) so `Subclass and Override Method` and `Encapsulate Global References` aren't options.
- The dependency is an external library that's mostly a data sink — you call it and don't need its return values (graphics, telemetry, hardware I/O).
- In Java, a bad-dependency class can be shadowed by putting a same-named, same-shaped fake class earlier on the classpath.

## Steps
1. Identify the functions or classes you want to fake.
2. Produce alternative definitions with identical signatures. For sensing, have them record calls (arguments, order) into something a test can query — a global list, a file, whatever's convenient under test.
3. Adjust the build (link line, library order, or classpath) so the alternative definitions are linked in instead of the production ones.

## Example sketch
```c
// fake_telemetry.c, linked instead of telemetry.o in test builds
static struct Call calls[MAX_CALLS];
static int call_count;

void telemetry_record(int code) {
    calls[call_count++] = (struct Call){ .code = code };
}
```
Test build links `fake_telemetry.o`; production build links `telemetry.o`. Same signature, different body, chosen at link time.

## Pitfalls
- The enabling point lives outside the source entirely (build script), so it's easy for someone to not notice a stub is in play.
- Nothing checks that the fake's *behavior* matches the real thing — only the signature is enforced, and only if your build catches signature drift at all.
- C++ name mangling makes this impractical for classes; it's really a C (and Java classpath) technique.

## Modern notes
- Jest/Vitest module mocks (`jest.mock`, `vi.mock`) are Link Substitution for JS/TS module resolution instead of the linker.
- Python's `unittest.mock.patch` rebinds the imported name, the same trick at the import-table level.
- Go build tags or `-ldflags -X` swap implementations at build time for the same reason.
- Prefer DI or an object seam first; reach for this only when the dependency truly has no object-oriented entry point.

## Related
`references/techniques/replace-function-with-function-pointer.md`, `references/techniques/text-redefinition.md`, `references/techniques/encapsulate-global-references.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Link Substitution")
