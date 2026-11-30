# Replace Nested Conditional with Guard Clauses

**Aliases:** none
**Inverse:** none
**Source:** chapter 10, book images: picture_003

## When
- One leg of a conditional is normal processing and the other represents an unusual/edge condition that should just check-and-exit (a guard clause), rather than being treated as equally weighted with an `if`/`else`.
- `if`/`else` communicates "both legs are equally likely and important"; a guard clause communicates "this isn't the core of the function — handle it and get out."
- Not a mandate for "one exit point" style — use one exit point only if it genuinely makes the method clearer.

## Mechanics
1. Select the outermost condition that needs replacing, and turn it into a guard clause (early return).
2. Test.
3. Repeat as needed for the next nested condition.
4. If all the guard clauses return the same result, apply Consolidate Conditional Expression.

## Sketch
![Sketch](../images/replace-nested-conditional-with-guard-clauses-sketch.png)

**Image read notes:** A nested `if / else` staircase is shown being unwound: pink arrows pull each `else` branch out to the top level as an early return (guard clause), flattening the staircase into a sequence of guard checks followed by the main logic.

## Example
Before:

```javascript
function payAmount(employee) {
  let result;
  if (employee.isSeparated) {
    result = {amount: 0, reasonCode: "SEP"};
  } else {
    if (employee.isRetired) {
      result = {amount: 0, reasonCode: "RET"};
    } else {
      result = someFinalComputation();
    }
  }
  return result;
}
```

After:

```javascript
function payAmount(employee) {
  if (employee.isSeparated) return {amount: 0, reasonCode: "SEP"};
  if (employee.isRetired)   return {amount: 0, reasonCode: "RET"};
  return someFinalComputation();
}
```

Variant — reversing conditions while converting: `if (anInstrument.capital > 0) { ... }` becomes `if (anInstrument.capital <= 0) return result;` followed by the rest unindented, one step at a time (add a `!`, then simplify the negation away).

## Pitfalls
- Convert one condition at a time, testing after each, especially when also reversing the condition's polarity — do the negation as an explicit intermediate step if it's non-trivial, then simplify.
- Removing the now-unnecessary `result` variable at the end is a nice bonus but is a separate cleanup step (Inline Variable-ish), not the core mechanic.
