# Sprout Method

**Purpose:** Add new behavior as a new, separately-tested method instead of editing an untested method inline.
**Enables:** neither sensing nor separation of the old code — sidesteps its dependency problem instead of solving it.
**Safety:** Safe: the old method changes by exactly one line (the new call), so the risk of regression is minimal even without tests on the surrounding code.

## Use when
- The change is a self-contained chunk of logic you can express as its own method.
- You can't yet get the surrounding class under test, or doing so would take longer than you have right now.
- The new logic needs its own local variables and produces a clear return value.

## Steps
1. Find the exact spot in the existing method where the new behavior belongs.
2. Sketch the call to a not-yet-written method at that spot so you can see it in context (comment it out until step 6).
3. List which local variables from the source method the new method needs; make them parameters.
4. Decide what the new method must hand back to the caller; make that its return value.
5. Develop the new method with TDD, fully covered, with no reference to the old method's internals.
6. Uncomment/wire the call into the source method.

## Example sketch
```
// before: duplicate-skip logic buried inline in a shipping loop
// after:
List<Order> shippable = pickShippableOrders(orders);
for (Order o : shippable) { o.markShipped(); }
...
List<Order> pickShippableOrders(List<Order> orders) { ... } // TDD, fully tested
```

## Pitfalls
- Leaves the source method exactly as untested as it was — it's a wedge, not a fix.
- Several sprouts accumulating in one method make it harder to read even though each sprout was individually small.
- If the class can't be instantiated at all, a sprouted instance method won't compile — fall back to a static sprout, or to `references/techniques/sprout-class.md`.

## Modern notes
- In TS/JS and Python, a sprouted method is often better placed as a standalone exported function — no class dependency to fight at all.
- Check the new function's coverage report to confirm the sprout is actually exercised by a real test, not just present in the file.

## Related
`references/techniques/sprout-class.md`, `references/techniques/wrap-method.md`, `references/playbooks/urgent-change-no-tests.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\06_chapter_6_i_don_t_have_much_time_and_i_have_to_change_it\chapter.md (section "Sprout Method")
