# How Do I Know That I'm Not Breaking Anything?

**You're here because:** you're about to edit code with no fast feedback loop, and every keystroke is a chance to introduce a fault nobody will notice for a while.

## Strategy
Treat every keystroke as either behavior-changing or not, and know which one you're making as you make it — that awareness, not raw carefulness, is what keeps an edit safe. Formatting and comments are free; a changed literal, a changed condition, a changed call is not, and the two feel identical under your fingers if you're not paying attention.

Work on exactly one intention at a time: finish the change you set out to make before chasing the next thing you noticed along the way, or you end up with several half-finished edits and no idea which one broke the build. When you must restructure code before it has tests, make the restructuring itself as mechanical and low-risk as possible: preserve signatures instead of retyping them, and let the compiler or type checker enumerate every call site instead of hunting for them by hand. None of this replaces a second set of eyes — review or a second independent pass catches the class of mistake you're structurally unable to see in your own work.

## Decision path
1. Before typing anything, classify what you're about to do → does this keystroke change behavior, or is it comments/whitespace/formatting? Knowing which is true is the whole discipline this playbook is built on.
2. If you're mid-edit and notice something else that needs changing → note it and finish the current change first; don't context-switch mid-edit.
3. If you're moving or extracting a signature by hand with no tool support → copy/paste the whole parameter list rather than retyping it at each place it must appear (new declaration, new call, then strip types to get the call's argument list); retyping is where transposed args and dropped types sneak in.
4. If you're breaking a dependency on a global, a concrete class, or a hardcoded call → change the declaration first so it fails to compile, and let the compiler/typechecker enumerate every use site, rather than grepping and hoping you found them all.
5. If you're leaning on the compiler to find call sites → double check inheritance: a method that "compiles fine" after you comment it out may just mean a base-class version with the same signature is quietly being called instead.
6. If you don't have a live pair → get the diff reviewed, by a person or a second agent pass, before it merges — especially for dependency-breaking edits done without tests.
7. If you're unsure whether a keystroke you just made changed behavior → stop and run the tests before typing further; don't stack an uncertain edit on top of another one.

## Key techniques
- `references/playbooks/monster-method.md` — where single-goal, signature-preserving extraction matters most in practice.
- `references/playbooks/urgent-change-no-tests.md` — the other place mechanical, compiler-checked edits substitute for a missing test net.
- `references/techniques/extract-method.md` — the most common place to apply preserve-signatures discipline by hand.

## Pitfalls
- "I'll clean this up while I'm in here" is how a one-line fix becomes an untested multi-file refactor — separate the two explicitly, even in the same sitting.
- A refactor that also renames variables, reshapes arguments into a new object, or reorders logic is no longer signature-preserving — save that for after tests exist.
- The compiler only complains about errors your change causes today; a base-class or interface method with a matching signature can absorb a change silently and hide a bug.
- Skipping review because "it's just a mechanical dependency-breaking edit" is backwards — those are exactly the edits with no test net, so they need the second pass most.
- Fast feedback loops (tests that run in under a second) make hyperaware editing sustainable; without one, you're maintaining all of this state by memory, which is exhausting in a way tight feedback never is.
- An IDE's format-on-save or auto-import-organizer can quietly reformat more of the file than you intended — check the diff before you commit, not just the lines you meant to touch.
- Treating hyperaware editing as a grind to push through makes it unsustainable — it works best as a focused, almost absorbing state, not white-knuckled carefulness held up by willpower.

If your build is slow enough that leaning on the compiler costs minutes per check, see `references/playbooks/changes-take-forever.md` before making this your default loop.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\23_chapter_23_how_do_i_know_that_i_m_not_breaking_anything\chapter.md
