# I Need to Make Many Changes in One Area

**You're here because:** a single feature forces you to touch several collaborating classes at once, and breaking every one of them into a test harness individually feels like too much work before you've written a line of the actual feature.

## Strategy
Don't break dependencies class by class. Trace the effect sketches (`references/playbooks/which-methods-to-test.md`) of all your change points and look for the spot downstream where they converge — an interception point close to the change, or better, a pinch point: a single narrow place where a handful of methods can sense every effect of a whole cluster of classes changing underneath them. Get that one place under test first, make your changes behind that net, and only break down the individual classes afterward if you keep coming back to that area.

## Decision path
1. List every change point across the classes involved, then sketch effects forward from each one, the same way you would for a single change.
2. If the sketches converge on one method before reaching any client → that method is your interception point; write tests there instead of at each class.
3. If several change points converge on two or three sibling methods instead of one → that set is still a pinch point, just a wider one; cover all of them together.
4. If the sketch stays wide no matter how far you follow it — a large tangled tree with no narrowing — stop trying to cover the whole area at once. Split the work into one or two change points, look for a pinch point for just those, and test the rest close to their own change points.
5. Prefer the interception point closest to your actual change points. Every extra hop between change and test is another link in a chain you're trusting without a test to confirm it, and it usually costs more setup work too.
6. Once the pinch point is covered, treat it as a beachhead: refactor and add narrower unit tests underneath it, class by class. When each class has its own tests, the broad pinch-point tests have done their job — delete them, or keep them only as a coarse regression check if they stay cheap to run.

## Key techniques
- `references/playbooks/which-methods-to-test.md` — effect sketches and forward/backward reasoning that pinch points are built on.
- `references/techniques/extract-method.md` — pulling a named cluster of behavior out from under a pinch point once it looks like it deserves its own class.
- `references/playbooks/dont-know-what-tests-to-write.md` — writing the actual characterization tests once you know where to put them.

## Pitfalls
- A pinch point is defined by your current change points, not by the class design in general — add a new kind of change later and the same class can lose its narrow pinch point entirely.
- Don't let pinch-point tests calcify into permanent integration tests. They're scaffolding for getting a foothold, not a replacement for per-class unit tests — leaving only broad tests in place means slow feedback and vague failures later.
- A pinch point often reveals a natural class boundary you hadn't noticed — the narrow set of methods hides exactly the state that changes together. Worth a moment's thought about extracting that cluster, even if you don't do it immediately.
- If two clients call a method identically, you may get away with testing through only one of them — but confirm that assumption with a teammate first; it breaks the moment the clients use the method differently.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\12_chapter_12_i_need_to_make_many_changes_in_one_area\chapter.md
