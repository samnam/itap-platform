# Urgent change, no time for tests

**You're here because:** you have to ship a change today and there's no realistic way to get the affected class under test first.

## Strategy
Try to get the class into a harness anyway — it's often faster than it looks (`references/playbooks/cant-instantiate-in-test-harness.md`, `references/playbooks/cant-run-method-in-test-harness.md`). Only fall back to writing the change as new code — tested itself, but added to the untested class with a single call — if covering the class genuinely costs more time than you have. This buys speed now at the cost of leaving the old code exactly as untested as it was; treat it as a wedge, not a resolution, and go back for the real fix once the deadline passes. Changes cluster: the area you touch today, you'll likely touch again soon, so the debt comes due faster than it feels like it will.

## Decision path
1. Can you get the class into a harness in the time you actually have? → do it properly, see `references/playbooks/cant-instantiate-in-test-harness.md`.
2. New behavior is a self-contained chunk of logic and the class *can* be instantiated → `references/techniques/sprout-method.md`.
3. New behavior is self-contained but the class can't be instantiated in reasonable time → `references/techniques/sprout-class.md`.
4. New behavior must run strictly before/after an existing method, not interleaved, and staying in the same class is fine → `references/techniques/wrap-method.md`.
5. New behavior must run before/after but belongs outside the class, or the class is too large to touch further → `references/techniques/wrap-class.md`.

## Pitfalls
- These techniques add tested code; they do not test the code that calls it — the calling method stays exactly as risky as before.
- Duplication between the sprout/wrap and the untested code sitting next to it can go unnoticed until much later.
- Repeated use without ever circling back leaves the codebase full of sprouts orbiting untested carcasses — schedule the follow-up deliberately.
- If the change genuinely can't be expressed as new code before/after/beside the old logic, none of these apply — you have to break into the old code, see `references/playbooks/cant-instantiate-in-test-harness.md`.

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\06_chapter_6_i_don_t_have_much_time_and_i_have_to_change_it\chapter.md
