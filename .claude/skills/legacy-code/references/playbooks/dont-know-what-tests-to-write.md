# I Need to Make a Change, but I Don't Know What Tests to Write

**You're here because:** you have no spec, no reliable memory of intent, and no tests — and you still need tests before touching the code.

## Strategy
Stop asking "what should this do" and start asking "what does this do." A characterization test records the code's actual current behavior; it exists to catch you if that behavior changes by accident, not to certify the behavior is correct. Write an assertion you expect to fail, run it, read the real value out of the failure message, and encode that value as the expected result. Repeat until you're confident the suite would catch the change you're about to make.

## Decision path
1. Put the code in a harness and call the simplest thing it does — construct it, call one method, assert something you're fairly sure is wrong (empty string, zero, null). Run it and let the failure message hand you the real value.
2. Encode that value as the new expected result. That passing test is now a fact about the system, not a guess about intent.
3. Vary the inputs and repeat: feed in the data you're curious about, let each failure teach you the actual output, then lock it in.
4. Before deciding you're done, look at the specific lines you're about to change, move, or extract and check whether a test actually drives execution through them — a test written for a different reason may never touch the branch you care about. If you can't tell from the outside whether it ran, add a temporary counter or flag inside the branch, run the test, and check it, then remove the scaffolding.
5. If you're about to extract or relocate logic, write tests that check both that the behavior still exists and that it's wired to the right inputs and outputs, and pick inputs that would expose a narrowing type conversion (a value that only differs from its truncated form when it has a fractional or overflow part) — an all-"sunny day" input can pass whether or not that conversion is silently losing data.
6. If characterizing turns up behavior that looks wrong → do not silently fix it. Write the test against current behavior, mark it as suspicious, and find out whether anything depends on it before changing it.

## Key techniques
- `references/playbooks/which-methods-to-test.md` — for deciding which methods to target when the class is more tangled than "call one method and assert."
- `references/playbooks/am-i-breaking-anything.md` — making one change at a time once characterization tests exist to catch you.

## Pitfalls
- Don't write these tests from a requirements doc or your memory of intent — that drifts back into bug-hunting against what you think it should do, instead of pinning down what it does. Bug hunting matters, but it's a different step.
- A characterization test that never fails again isn't wasted effort: it's documentation-by-example for the next reader, so order and name tests for a reader, not just for coverage.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\13_chapter_13_i_need_to_make_a_change_but_i_don_t_know_what_tes\chapter.md
