# Decompose Conditional

**Aliases:** none
**Inverse:** none (a specialization of Extract Function)
**Source:** chapter 10, book images: picture_001

## When
- A conditional's condition and/or branches are long or obscure *why* a branch runs, not just *what* it does.
- Especially valuable when the condition check and each leg's logic are non-trivial enough to deserve their own name.

## Mechanics
1. Apply Extract Function on the condition and on each leg of the conditional.

## Sketch
![Sketch](../images/decompose-conditional-sketch.png)

**Image read notes:** An `if (condition) { } else { }` skeleton with three pink arrows pulling out the condition, the then-leg, and the else-leg into three separately named functions `p()`, `f()`, `g()` — showing each conditional part promoted to its own named function call.

## Example
Before:

```javascript
if (!aDate.isBefore(plan.summerStart) && !aDate.isAfter(plan.summerEnd))
  charge = quantity * plan.summerRate;
else
  charge = quantity * plan.regularRate + plan.regularServiceCharge;
```

After:

```javascript
charge = summer() ? summerCharge() : regularCharge();

function summer() {
  return !aDate.isBefore(plan.summerStart) && !aDate.isAfter(plan.summerEnd);
}
function summerCharge() { return quantity * plan.summerRate; }
function regularCharge() { return quantity * plan.regularRate + plan.regularServiceCharge; }
```

## Pitfalls
- Extract the condition and each leg as separate steps, testing between each — don't do it all in one big edit.
- Reformatting to a ternary afterward is optional polish, not part of the core mechanic; only do it when it actually improves readability.
