# Consolidate Conditional Expression

**Aliases:** none
**Inverse:** none
**Source:** chapter 10, book images: picture_002

## When
- A series of separate conditional checks all produce the same result, and you consider them to really be one combined check rather than independent checks that happen to sit next to each other.
- Sets up nicely for a follow-up Extract Function on the combined condition.
- Skip this if the checks are genuinely independent and shouldn't be thought of as a single check.

## Mechanics
1. Ensure none of the conditionals have side effects; if any do, apply Separate Query from Modifier first.
2. Take two of the conditional statements and combine their conditions with a logical operator (sequential `if`s combine with `or`; nested `if`s combine with `and`).
3. Test.
4. Repeat combining until all conditions are a single expression.
5. Consider applying Extract Function on the resulting condition.

## Sketch
![Sketch](../images/consolidate-conditional-expression-sketch.png)

**Image read notes:** Three separate `if` conditions (marked with different shape glyphs), each with its own small circle outcome, are merged by a pink arrow into a single `if (p())` line with one outcome circle — showing multiple checks with the same result folding into one combined, named condition.

## Example
Before (sequence, combine with `or`):

```javascript
function disabilityAmount(anEmployee) {
  if (anEmployee.seniority < 2) return 0;
  if (anEmployee.monthsDisabled > 12) return 0;
  if (anEmployee.isPartTime) return 0;
  // compute the disability amount
}
```

After combining and extracting:

```javascript
function disabilityAmount(anEmployee) {
  if (isNotEligableForDisability()) return 0;
  // compute the disability amount
  function isNotEligableForDisability() {
    return anEmployee.seniority < 2
        || anEmployee.monthsDisabled > 12
        || anEmployee.isPartTime;
  }
}
```

Nested `if`s combine with `and`:

```javascript
if (anEmployee.onVacation && anEmployee.seniority > 10) return 1;
return 0.5;
```

## Pitfalls
- Side-effecting conditions must be purified with Separate Query from Modifier first, or combining them changes behavior.
- If checks are a mix of `and`/`or` semantics, expect it to get messy — lean on Extract Function liberally to keep it understandable.
