---
name: refactoring
description: >-
  Apply Martin Fowler's refactoring catalog safely — smell diagnosis, small
  mechanical steps, test after each change. Use when the user asks to refactor,
  clean up structure, extract/inline/move code, fix code smells, reorganize
  without changing behavior, or mentions Fowler refactorings (Extract Function,
  Replace Conditional with Polymorphism, etc.). If the code has no tests, prefer
  the legacy-code skill first (cover, then modify). After structural changes,
  clean-code-guard may review the result.
disable-model-invocation: true
---

# Refactoring (Fowler catalog)

Behavior-preserving structural improvement. Prefer **cover and modify** when
untested — hand off to `legacy-code` first. Once covered, use this skill.

## Doctrine

1. **Refactoring ≠ feature work.** Wear one hat at a time (Two Hats).
2. **Small steps + test after each step.** If green → red, undo the last step.
3. **Name the smell, then open one catalog card.** Do not bulk-load the catalog.
4. **Read the sketch image** on a catalog card before applying mechanics when present.
5. **One refactoring at a time.** Compose a sequence; do not combine moves in one edit.
6. Prefer IDE/automated refactorings when they match the named move.

## Workflow

```
Task Progress:
- [ ] 1. Confirm tests (or characterization) cover the change point
- [ ] 2. Identify smell(s) from the router below
- [ ] 3. Open only the linked catalog file(s) — and Read any sketch image
- [ ] 4. Follow Mechanics checklist; test after each step
- [ ] 5. Stop when the smell is gone or the next change needs a different card
```

## Smell → refactoring router

Match the situation, then read only those catalog files (and their images).

| Smell | First moves |
|---|---|
| Mysterious Name | [change-function-declaration](references/catalog/change-function-declaration.md), [rename-variable](references/catalog/rename-variable.md), [rename-field](references/catalog/rename-field.md) |
| Duplicated Code | [extract-function](references/catalog/extract-function.md), [slide-statements](references/catalog/slide-statements.md), [pull-up-method](references/catalog/pull-up-method.md) |
| Long Function | [extract-function](references/catalog/extract-function.md), [replace-temp-with-query](references/catalog/replace-temp-with-query.md), [introduce-parameter-object](references/catalog/introduce-parameter-object.md), [decompose-conditional](references/catalog/decompose-conditional.md), [replace-conditional-with-polymorphism](references/catalog/replace-conditional-with-polymorphism.md), [split-loop](references/catalog/split-loop.md), [replace-function-with-command](references/catalog/replace-function-with-command.md) |
| Long Parameter List | [introduce-parameter-object](references/catalog/introduce-parameter-object.md), [preserve-whole-object](references/catalog/preserve-whole-object.md), [replace-parameter-with-query](references/catalog/replace-parameter-with-query.md) |
| Global Data | [encapsulate-variable](references/catalog/encapsulate-variable.md) |
| Mutable Data | [encapsulate-variable](references/catalog/encapsulate-variable.md), [split-variable](references/catalog/split-variable.md), [replace-derived-variable-with-query](references/catalog/replace-derived-variable-with-query.md), [change-reference-to-value](references/catalog/change-reference-to-value.md), [combine-functions-into-transform](references/catalog/combine-functions-into-transform.md) |
| Divergent Change | [split-phase](references/catalog/split-phase.md), [move-function](references/catalog/move-function.md), [extract-function](references/catalog/extract-function.md), [extract-class](references/catalog/extract-class.md) |
| Shotgun Surgery | [move-function](references/catalog/move-function.md), [move-field](references/catalog/move-field.md), [combine-functions-into-class](references/catalog/combine-functions-into-class.md), [inline-function](references/catalog/inline-function.md) / [inline-class](references/catalog/inline-class.md) when over-split |
| Feature Envy | [move-function](references/catalog/move-function.md), [extract-function](references/catalog/extract-function.md) then move |
| Data Clumps | [extract-class](references/catalog/extract-class.md), [introduce-parameter-object](references/catalog/introduce-parameter-object.md), [preserve-whole-object](references/catalog/preserve-whole-object.md) |
| Primitive Obsession | [replace-primitive-with-object](references/catalog/replace-primitive-with-object.md), [replace-type-code-with-subclasses](references/catalog/replace-type-code-with-subclasses.md), [introduce-parameter-object](references/catalog/introduce-parameter-object.md) |
| Repeated Switches | [replace-conditional-with-polymorphism](references/catalog/replace-conditional-with-polymorphism.md) |
| Loops | [extract-function](references/catalog/extract-function.md), [replace-loop-with-pipeline](references/catalog/replace-loop-with-pipeline.md) |
| Lazy Element | [inline-function](references/catalog/inline-function.md), [inline-class](references/catalog/inline-class.md), [collapse-hierarchy](references/catalog/collapse-hierarchy.md) |
| Speculative Generality | [collapse-hierarchy](references/catalog/collapse-hierarchy.md), [inline-function](references/catalog/inline-function.md), [remove-dead-code](references/catalog/remove-dead-code.md) |
| Temporary Field | [extract-class](references/catalog/extract-class.md), [introduce-special-case](references/catalog/introduce-special-case.md), [move-function](references/catalog/move-function.md) |
| Message Chains | [hide-delegate](references/catalog/hide-delegate.md), [extract-function](references/catalog/extract-function.md) + [move-function](references/catalog/move-function.md) |
| Middle Man | [remove-middle-man](references/catalog/remove-middle-man.md), [inline-function](references/catalog/inline-function.md), [replace-superclass-with-delegate](references/catalog/replace-superclass-with-delegate.md) |
| Insider Trading | [move-function](references/catalog/move-function.md), [hide-delegate](references/catalog/hide-delegate.md), [replace-subclass-with-delegate](references/catalog/replace-subclass-with-delegate.md) |
| Large Class | [extract-class](references/catalog/extract-class.md), [extract-superclass](references/catalog/extract-superclass.md), [replace-type-code-with-subclasses](references/catalog/replace-type-code-with-subclasses.md) |
| Alternative Classes, Different Interfaces | [change-function-declaration](references/catalog/change-function-declaration.md), [move-function](references/catalog/move-function.md), [extract-superclass](references/catalog/extract-superclass.md) |
| Data Class | [encapsulate-record](references/catalog/encapsulate-record.md), [move-function](references/catalog/move-function.md) / [extract-function](references/catalog/extract-function.md) onto the data, [remove-setting-method](references/catalog/remove-setting-method.md) |
| Refused Bequest | [push-down-method](references/catalog/push-down-method.md), [push-down-field](references/catalog/push-down-field.md), [replace-subclass-with-delegate](references/catalog/replace-subclass-with-delegate.md) |
| Comments (as smell) | [extract-function](references/catalog/extract-function.md), [introduce-assertion](references/catalog/introduce-assertion.md) — keep comments that explain why |

Full smell notes: [references/smells.md](references/smells.md)

## Catalog index (open only what you need)

**A first set of refactorings** — [references/catalog/](references/catalog/) files from ch6–7  
**Moving features** — move/slide/split/pipeline (ch8)  
**Organizing data** — split/rename/reference↔value (ch9)  
**Simplifying conditionals** — decompose/guard/polymorphism/special case (ch10)  
**API refactoring** — query/modifier, flags, whole object, command (ch11)  
**Inheritance** — pull up/push down, subclasses, delegate (ch12)

Principles & process: [references/principles.md](references/principles.md)  
Testing while refactoring: [references/testing.md](references/testing.md)  
Card format / how to read a catalog entry: [references/catalog-format.md](references/catalog-format.md)  
Worked first example (process overview): [references/first-example.md](references/first-example.md)

## Working rules for the agent

- Never change observable behavior while refactoring. Surface suspected bugs; do not "fix" them mid-refactor unless the user asks.
- When a catalog card lists a **Sketch** image path, **Read that image file** before editing.
- Keep each mechanical step compilable/runnable; run the project's existing tests after each step.
- Prefer the project's language idioms; catalog examples are often JS but the mechanics are language-agnostic.
