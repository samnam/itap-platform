# Wrap Method

**Purpose:** Add behavior that must run strictly before and/or after an existing method's behavior, without interleaving it into the existing logic.
**Enables:** neither sensing nor separation directly — gives the new behavior its own tested unit while leaving the old body untouched.
**Safety:** Safe if signature-preserving: callers of the original name keep working unchanged; the edit is a rename plus one new thin method.

## Use when
- The new behavior has to fire every time the existing method is called (temporal coupling), not conditionally inside its logic.
- The new work is genuinely separable from the old work — before, after, but not interleaved.

## Steps (same name — behavior added for every existing caller)
1. Rename the existing method to a new, honest name for what it currently does.
2. Create a new method with the original name and signature.
3. Have the new method call the renamed old method plus the new behavior, in the right order.
4. Develop the added behavior test-first.

## Steps (new name — behavior is opt-in)
1. Leave the existing method as is.
2. Develop the new behavior test-first as its own method.
3. Add another method that calls both, for callers who want the combined behavior.

## Example sketch
```
// same-name form
void submitOrder() { auditSubmission(); dispatchOrder(); } // was named submitOrder()
private void dispatchOrder() { /* original body, renamed */ }
private void auditSubmission() { /* new, tested in isolation */ }
```

## Pitfalls
- The new behavior can only go before/after, never mixed into the middle — if it must be interleaved, use a different technique.
- Renaming the old body is often awkward (`dispatchOrder` doing more than dispatching) — a sign an Extract Method is waiting once tests exist.

## Modern notes
- TS/JS: a decorator or higher-order function wrapping the original often reads more naturally than a renamed method.
- Python: a `@audited`-style decorator is the idiomatic fit for the same-name form.
- C#/Java: check whether an interceptor/AOP mechanism your framework already provides replaces the manual wrap.

## Related
`references/techniques/wrap-class.md`, `references/techniques/sprout-method.md`, `references/techniques/extract-method.md`, `references/playbooks/urgent-change-no-tests.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\06_chapter_6_i_don_t_have_much_time_and_i_have_to_change_it\chapter.md (section "Wrap Method")
