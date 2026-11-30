# I Need to Make a Change. What Methods Should I Test?

**You're here because:** you're about to edit an untested class and need to know which methods deserve tests before you touch anything, so a side effect three calls away doesn't slip past you.

## Strategy
Draw an effect sketch: a small graph of what a change can touch, and what those touched things can touch in turn. Start at the code you're about to edit and follow every path outward — through return values, through objects handed in as parameters, through static/global state — until each path dead-ends at a method a caller can observe or a boundary you don't own. Test at those dead ends, not at every private helper you pass through on the way. The fewer and narrower the dead ends, the less code you have to cover.

## Decision path
1. If you know the change point (a field, a branch, a formula) → reason forward: list what reads that value directly, then what calls the readers, repeating until you reach a public method or system boundary. Each hop is a bubble in the sketch; draw an arrow from what changed to everything whose value can now differ.
2. If you're debugging a wrong result and need its origin instead → reason backward: same kind of graph, opposite direction, starting from the bad output and asking what could have produced it.
3. If a value is handed to a method as a mutable object rather than a primitive → assume the method can change it, and that the change is visible to whoever holds the object afterward. This path is easy to miss because nothing in the method's signature announces it.
4. If a method reads or writes static or class-level state → treat that as a propagation path too, even though it's further from the signature than a return value; find the field's other read/write sites before calling the sketch finished.
5. If the sketch fans out to many endpoints for one change → look for a place where the paths reconverge before reaching a client, and test there instead of at every endpoint — see `references/playbooks/many-changes-in-one-area.md` for finding that narrowing point.
6. If the class has a superclass, subclasses, or any field wider than private → widen the search; code outside the class you're reading might reach in directly and your sketch would miss it.
7. Once you've picked test points, write characterization tests, not spec tests — see `references/playbooks/dont-know-what-tests-to-write.md`.

## Key techniques
- `references/techniques/encapsulate-global-references.md` — once you've found a hidden static/global propagation path, this makes it visible and fakeable instead of leaving it buried.
- `references/techniques/extract-method.md` — when sibling methods duplicate a call to a third one, routing one through the other collapses two sketch endpoints into one, shrinking what you need to cover.

## Pitfalls
- Return values are the propagation path everyone notices first; mutated parameters and static/global writes are the ones that get missed — check for them explicitly, every time.
- A keyword that promises immutability (`final`, `const`, `readonly`) doesn't always deliver it — some languages let a class opt back into mutability underneath a method that otherwise looks locked down. Verify, don't take the keyword's word for it.
- Narrowing a sketch (removing internal duplication so two paths merge into one) is a design improvement, not just a testing convenience — a narrow effect sketch is usually a sign of well-structured code.
- Encapsulation and test coverage sometimes pull in opposite directions — a private field you'd have to expose to get a seam. When they conflict, favor coverage; a good test suite documents behavior at least as well as encapsulation hid it, and access can be tightened again later.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\11_chapter_11_i_need_to_make_a_change_what_methods_should_i_tes\chapter.md
