# Definition Completion

**Purpose:** in C/C++, substitute test-only bodies for a class's out-of-line method definitions without touching its header, by supplying alternate definitions in the test source file
**Enables:** both — sensing (fake bodies record calls) and separation (fake bodies avoid the real work)
**Safety:** faith-based, not compiler-checked — nothing verifies the fake definitions behave consistently with the real ones; last-resort technique

## Use when
- the dependency is C/C++, method bodies live in a `.cpp`/`.c` file (not the header), and no object seam reaches the class
- you need a stopgap just to get initial tests in place, not a permanent structure

## Steps
1. Identify the class whose definitions you want to replace.
2. Confirm the method bodies are in a source file, not the header.
3. `#include` the class's header in the test source file.
4. Exclude the class's real source file from the test build.
5. Build, and let the linker report missing symbols.
6. Add fake definitions for each reported method in the test source file until the build links.

## Example sketch
```cpp
// DeviceDriver.h declares open()/close(); DeviceDriver.cpp defines them.
// Test build excludes DeviceDriver.cpp and instead supplies:
#include "DeviceDriver.h"
bool DeviceDriver::open(const char* path) { return true; }   // fake: always succeeds
void DeviceDriver::close() {}                                 // fake: no-op
```

## Pitfalls
- Requires a separate test executable — the fake and real definitions would clash at link time in one binary.
- Two divergent definitions of the same methods (test vs. production) is a standing maintenance liability and can confuse debuggers if the environment isn't set up carefully.
- Use only to unblock the first tests, then get the class properly under test and delete the duplicate definitions.

## Modern notes
- This entire class of problem is largely solved today: prefer dependency injection and interfaces even in C++ (with gmock or similar) over faking link-time definitions.
- Dynamic languages sidestep it completely — Python's `unittest.mock.patch`, Jest's `jest.mock()`, and Sinon stubs replace a function/module at import or call time instead of at link time.
- If you're stuck maintaining C/C++ without DI, prefer `references/techniques/link-substitution.md` (a stub library) over hand-duplicating definitions per test file — it centralizes the fakes.

## Related
`references/techniques/link-substitution.md`, `references/techniques/extract-interface.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Definition Completion")
