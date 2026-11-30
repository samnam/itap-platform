# Adapt Parameter

**Purpose:** break a dependency on a parameter's type when you can't modify that type or extracting an interface from it is impractical (framework types, wide SDK interfaces)
**Enables:** both — separation from the parameter's real type, and sensing what the method does with it
**Safety:** not compiler-verified end to end — you don't Preserve Signatures, so behavior equivalence between old and new parameter shape is on you

## Use when
- Extract Interface doesn't apply: the parameter's class is external (framework/SDK type) or too low-level to touch
- the parameter's real interface is wide (dozens of methods) but the method only needs one or two things from it
- you're willing to trade "same signature" for a narrower, more honest abstraction

## Steps
1. Design a minimal interface expressing only what the method actually needs from the parameter.
2. Write a production adapter class implementing the new interface, wrapping the real parameter type, delegating.
3. Write a fake implementer of the new interface for tests.
4. Change the method's parameter type to the new interface.
5. Update callers to construct/pass the adapter instead of the raw type.
6. Write a test passing the fake; run it to confirm the seam works.

## Example sketch
```ts
// Before: method depends on a wide, framework-owned type
function readPage(req: express.Request) { const id = req.query.id as string; ... }

// After: narrow interface + adapter
interface PageIdSource { getId(): string | null; }
class ExpressPageIdSource implements PageIdSource {
  constructor(private req: express.Request) {}
  getId() { return (this.req.query.id as string) ?? null; }
}
function readPage(source: PageIdSource) { const id = source.getId(); ... }
```

## Pitfalls
- Because signatures aren't preserved, subtle semantic drift (e.g. how nulls/empties are represented) can slip through unnoticed — check the adapter against every real call path, not just the one test you have in mind.
- Don't let the new interface leak implementation details of the type you're adapting away from — name it by responsibility, not by what it wraps.

## Modern notes
- TS/Go: structural typing often lets you declare the narrow interface and pass the existing object directly — no adapter class needed unless the shapes really differ.
- Python: define a `Protocol` for the minimal surface; wrap framework request/response objects only when their attribute access needs translating.
- Still the right call for web framework request objects, ORM row objects, and cloud SDK response types — anywhere the "real" type has 20+ members you don't use.

## Related
`references/techniques/extract-interface.md`, `references/techniques/primitivize-parameter.md`, `references/techniques/parameterize-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Adapt Parameter")
