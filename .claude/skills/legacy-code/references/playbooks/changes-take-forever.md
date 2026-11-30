# Changes take forever

**You're here because:** the actual edit takes minutes, but figuring out where to make it, or waiting out a build/test cycle to confirm it worked, eats hours.

## Strategy
Two distinct causes, two distinct fixes. If the problem is understanding — you can't tell where a change needs to go or how far it ripples — the fix is architectural clarity: smaller, well-named, well-organized units you can reason about locally instead of holding the whole system in your head. If the problem is lag time — the gap between making a change and finding out whether it worked — the fix is dependency-breaking: get the class you're changing to compile and run in its own test harness, isolated from the rest of the system, so feedback comes back in seconds instead of after a full rebuild. Long feedback loops don't just cost time directly; they also change how you work — you start batching changes to avoid paying the build tax repeatedly, which makes each failure harder to trace back to its cause.

## Decision path
1. The hold-up is figuring out *what* to change and how far it ripples → `references/playbooks/dont-understand-the-code.md` and `references/playbooks/no-structure.md`.
2. The hold-up is build/test turnaround once you know what to change → keep reading here.
3. Can't get the target class into a harness at all → `references/playbooks/cant-instantiate-in-test-harness.md`.
4. Class instantiates but pulls in a long chain of concrete dependencies at compile time → depend on an interface instead of the concrete class at the boundary: `references/techniques/extract-interface.md` (or `references/techniques/extract-implementer.md` in C++).
5. Once a cluster of classes builds and tests independently, move it into its own package/module/library so changes to its internals stop forcing recompilation of everything downstream.
6. Compilation is fine but execution is slow because tests exercise a monster method or a calculation-heavy path → `references/playbooks/monster-method.md`.

## Key techniques
- `references/techniques/extract-interface.md` — depend on the interface, not the concrete class, at any boundary you want insulated from recompilation.
- `references/techniques/extract-implementer.md` — the C++ equivalent when a separate interface construct isn't available or convenient.

## Pitfalls
- Breaking dependencies purely for build speed adds files and indirection — worth it for code under active change, not for code no one is touching.
- An extracted interface only pays off if it changes less often than the concrete class behind it; one that mirrors every concrete change gains nothing.
- Fixing the average build time for one cluster of classes is a one-time cost — it doesn't automatically extend to the rest of the system.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\07_chapter_7_it_takes_forever_to_make_a_change\chapter.md
