# My Application Is All API Calls

**You're here because:** most of what you can see in the code is calls into someone else's SDK, and it isn't obvious there's any of "your" logic left to test, let alone how to test it.

## Strategy
There is almost always a computational core underneath the API soup. Write a one-paragraph description of what the code accomplishes without naming any SDK type, and the responsibilities behind that description surface on their own — parsing input, deciding what to send, transforming a result, scheduling work. Separate those responsibilities from the API-facing code, then insulate them with one of two strategies: Skin and Wrap the API, or Responsibility-Based Extraction.

## Decision path
1. Write down what the code does in plain language, one sentence per responsibility, without naming an SDK type. Each sentence is a candidate class or interface.
2. If a responsibility never touches the API (e.g., "wake up every N seconds and check") → extract it as ordinary code; it needs no wrapping at all.
3. If the API surface you actually use is small and you want the vendor dependency gone from everywhere but one file → Skin and Wrap: define your own interface mirroring just the calls you use, then write one real implementation delegating to the SDK and one fake for tests. See `references/techniques/wrap-class.md` and `references/techniques/extract-interface.md`.
4. If the API is large, awkward to mirror, or full of types you can't subclass or fake (final classes, no accessible constructors) → use Responsibility-Based Extraction instead: pull the higher-level responsibility into its own method or class, leaving the raw API calls inside it. You get a named seam for your logic even though that class still touches the SDK directly.
5. If you have a safe, automated extract-method/extract-class tool → lean toward Responsibility-Based Extraction; hand-wrapping a large API with no tests is where mistakes hide.
6. If you have neither tests nor a refactoring tool and the API is small → Skin and Wrap is the safer manual path, since each wrapper method is a small, checkable, signature-preserving copy of one real call.
7. Most real systems end up using both: a thin wrapper around the riskiest or most-called SDK pieces for testability, and responsibility-based classes above that for a cleaner application-level shape. Don't force one answer for the whole codebase.

## Key techniques
- `references/techniques/wrap-class.md` — the mechanics of Skin and Wrap.
- `references/techniques/extract-interface.md` — defining the seam a wrapper or fake implements.
- `references/playbooks/class-too-big.md` — the same responsibility-separation heuristics, applied once you treat "all API calls" as one oversized class.
- `references/playbooks/library-dependencies.md` — the general case of isolating any third-party dependency, not just one called constantly.

## Pitfalls
- Skin and Wrap only gets you to "no dependency on the API in test code" — the wrapper's delegation to the real SDK stays untested by definition, so keep it thin enough that there's nothing there to get wrong.
- Responsibility-Based Extraction can end up mixing your logic with API calls inside the same extracted method, just to get a better name — good for readability, but don't assume that method is now unit-testable in isolation; it may still need the real API to run.
- Extracting a responsibility around an SDK object shape that only exists mid-flow (a callback payload, a session object) is useless without also giving yourself a way to construct that shape in a test; extraction without a fakeable seam just moves the untestable code.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\15_chapter_15_my_application_is_all_api_calls\chapter.md
