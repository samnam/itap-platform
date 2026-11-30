# Replace Function with Function Pointer

**Purpose:** in procedural languages, turn a hardcoded function call into a call through a function pointer, creating a seam without the build-system churn of Link Substitution
**Enables:** both
**Safety:** the substitution itself is compile-time and low risk; the residual risk is runtime — an uninitialized or corrupted pointer calls through garbage

## Use when
- You're in C (or similarly procedural code) where `Subclass and Override Method` and `Encapsulate Global References` don't exist as options.
- `references/techniques/link-substitution.md` or `references/techniques/definition-completion.md` would require more build surgery than this one call is worth.

## Steps
1. Find the declaration of the function you want to replace.
2. Declare a function pointer with the function's original name and signature.
3. Rename the original declaration and definition (commonly by suffixing `_production`).
4. In a startup routine, initialize the pointer to the renamed function's address.
5. Rebuild; tests can now assign a fake function to the pointer before exercising the code.

## Example sketch
```c
// telemetry.h
void (*telemetry_send)(int code, int value);
void telemetry_send_production(int code, int value);

// startup.c
void init_environment(void) { telemetry_send = telemetry_send_production; }

// test.c
void fake_send(int code, int value) { last_code = code; }
telemetry_send = fake_send;   // seam, set before the call under test
```

## Pitfalls
- Some teams treat raw function pointers as inherently unsafe (silent corruption calls into random memory) — know your team's stance before introducing more of them.
- This is best viewed as a bridge: if the codebase can compile as C++, migrating file-by-file unlocks richer object seams instead.

## Modern notes
- This is manual dependency injection via a first-class function — the same idea as passing a `Func<T>`/delegate in C#, a callable in Python, or a higher-order function in JS.
- Go achieves the same effect with a function-typed struct field.

## Related
`references/techniques/link-substitution.md`, `references/techniques/definition-completion.md`, `references/techniques/encapsulate-global-references.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Replace Function with Function Pointer")
