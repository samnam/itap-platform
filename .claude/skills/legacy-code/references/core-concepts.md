# Legacy Code: Core Concepts

Everything else in this skill is technique and playbook lookup. This file is the model to hold in your head before touching any of it.

## Legacy code, defined

Legacy code is code with no tests. Age and ugliness are irrelevant — the only thing that matters is whether a suite exists that would catch you breaking it. Untested code you wrote yesterday is already legacy.

You touch a system for exactly four reasons: add a feature, fix a bug, improve the design (refactor), or cut resource usage (optimize). Each holds something invariant while deliberately changing something else — a feature adds new functionality without touching old functionality; a bug fix corrects a small slice of existing functionality; a refactor changes structure but not functionality; an optimization changes resource cost but not functionality or structure. In every case, the behavior you must *not* disturb vastly outweighs the behavior you're deliberately changing. Preserving that untouched behavior, not making the change itself, is the real work.

## Edit-and-pray vs. cover-and-modify

Edit-and-pray: read the code, make the change, run the app, poke around, hope. Working carefully is not a substitute for feedback — a careful surgeon with no monitors is still flying blind.

Cover-and-modify: wrap the code you're about to touch in tests first, then change it, and let a failing test tell you within seconds whether something broke. This only pays off if the tests are fast and narrow enough to point at the exact change responsible — an overnight regression run tells you *that* something broke, not *what* change did it or *who* owns the fix.

A test is not a unit test — regardless of which folder it lives in — if it hits a database, crosses a network, touches the filesystem, or needs hand-edited config or environment to run. Any of those makes it slow and non-isolated, and slow tests stop getting run. As a rule of thumb, once a test takes longer than roughly a tenth of a second, treat it as suspect and find out why.

## The Legacy Code Change Algorithm

The spine every playbook in this skill builds on is the five-step algorithm in SKILL.md ("The Legacy Code Change Algorithm").

Run this loop per change, not once per project. Each pass leaves a bit more of the codebase under test; tested areas accumulate until they join into larger tested regions.

## Sensing vs. separation

Breaking a dependency solves one of two distinct problems:

- **Separation** — you can't get the code into a test harness at all; instantiating or calling it drags in the rest of the system.
- **Sensing** — you can run the code, but you have no way to observe the effect it had on a collaborator.

**Fake object**: a stand-in for a real collaborator that implements the same interface but does nothing production-like — it just records what was done to it. It has two faces: the narrow one the production code sees (the shared interface), and a wider one only the test sees (extra accessors that expose what was recorded).

**Mock object**: a fake with expectations built in. Instead of recording state for the test to assert on afterward, you declare up front which calls you expect, then ask the mock to verify itself at the end. Mocks save boilerplate when you'd otherwise hand-write the same recording fake repeatedly; plain fakes are enough for most cases and read more plainly.

**Fakes of the app's own classes are scaffolding here, not the end state.** The general rule (`test-guard`) is to substitute only what another system can see. Legacy code is the exception: a fake of an in-app collaborator at a seam is how you get the first characterization tests around code that can't be run otherwise. Once the code is under test and restructured, redo those tests to `test-guard`'s rules and delete the fakes that stood in for the app's own classes.

For non-OO code, the same idea applies via a substitute function that records into a variable the test can inspect afterward — see `references/playbooks/not-object-oriented.md`.

## The seam model

A **seam** is a place in the code where you can substitute different behavior without editing that spot. Every seam has an **enabling point** — a different place, away from the seam itself, where you actually choose which behavior runs.

- **Object seams** (the dominant kind in OO code) exist wherever dispatch is decided outside the calling line — through a constructor argument, a method parameter, or an overridable method. Example: a `Notifier` that calls `channel.send(msg)` has a seam at that call only if `channel` arrives from outside the method — a constructor argument or parameter — so a test can pass a recording fake there. If `channel` is instantiated with `new` inside the same method, there's no seam; nothing outside that line decides which `send` runs. See `references/techniques/subclass-and-override-method.md` and `references/techniques/parameterize-constructor.md`.
- **Preprocessing seams** (C/C++ only) exploit the macro layer that runs before compilation. Example: wrap a risky global call behind a macro, and provide a header that redefines the macro to a no-op or recorder when a `TESTING` build flag is set; the enabling point is that flag. Use only when no object seam reaches the dependency — the substitution is invisible to anyone just reading the function body.
- **Link seams** (mainly C/C++, occasionally module-path tricks elsewhere) exploit the step where compiled units are resolved into a program — link test builds against a stub library, or point a module search path at a different implementation. Example: a renderer that calls a graphics library directly can be tested by linking test builds against a stub library whose draw functions just record calls instead of drawing. The enabling point lives outside the source entirely (build script, path config), so make the test/production split obvious or someone will ship the stub. See `references/techniques/link-substitution.md`.

Prefer object seams first — they're visible in the source and safe for refactoring tools to reason about. Fall back to preprocessing or link seams only for pervasive dependencies (a third-party library, a process-wide global) that no object seam can reach.

## Tooling, updated

The original tool list (JUnit, CppUnitLite, NUnit, FIT/FitNesse) is dated; the underlying advice isn't:

- Prefer IDE- or compiler-verified refactorings over hand edits when covering code before it has tests — but confirm the tool actually checks safety first; some "safe" refactorings (e.g., inlining a variable that has a side effect on extraction) silently change behavior.
- Treat the compiler/type checker as free scaffolding: strict typing catches a class of accidental behavior changes before a test even runs.
- Pick one fast xUnit-style runner per stack and keep it fast enough to run on every save — Jest or Vitest for JS/TS, pytest for Python, JUnit 5 for Java, xUnit.net for .NET, GoogleTest for C++.
- Tabular/acceptance frameworks (FIT/FitNesse's modern descendants, e.g. Cucumber) still earn their keep for cross-team spec-as-test, but they complement the fast unit layer, they don't replace it.

## Deep dive

- ch. 1, reasons to change software: D:\Code\pdf_work\output\working_effectively_with_legacy_code\01_chapter_1_changing_software\chapter.md
- ch. 2, feedback and the change algorithm: D:\Code\pdf_work\output\working_effectively_with_legacy_code\02_chapter_2_working_with_feedback\chapter.md
- ch. 3, sensing and separation: D:\Code\pdf_work\output\working_effectively_with_legacy_code\03_chapter_3_sensing_and_separation\chapter.md
- ch. 4, the seam model: D:\Code\pdf_work\output\working_effectively_with_legacy_code\04_chapter_4_the_seam_model\chapter.md
- ch. 5, tools: D:\Code\pdf_work\output\working_effectively_with_legacy_code\05_chapter_5_tools\chapter.md
