# Inline Variable

**Aliases:** formerly Inline Temp
**Inverse:** [Extract Variable](extract-variable.md)
**Source:** chapter 6, book images: picture_004

## When
- The variable's name doesn't communicate anything more than the expression it holds.
- The variable is getting in the way of refactoring the neighboring code (e.g. blocking an `Extract Function` boundary).

## Mechanics
1. Check the right-hand side of the assignment is free of side effects.
2. If the variable isn't already declared immutable, make it so and test — this confirms it's assigned only once.
3. Find the first reference to the variable; replace it with the right-hand side of the assignment.
4. Test.
5. Repeat, replacing each remaining reference, until all are gone.
6. Remove the declaration and assignment.
7. Test.

## Sketch
![Sketch](../images/inline-variable-sketch.png)

**Image read notes:** A hexagon (variable name) with a grey arrow pointing at a grey bar (its declaration, being removed) while a pink arrow curves down to insert that value directly into a cyan line — the variable is deleted and its expression is pasted at each use site.

## Example
No book example is given (the refactoring is considered too trivial for one) — it's a direct application of the mechanics above, e.g.:

```javascript
// before
const basePrice = anOrder.basePrice;
return (basePrice > 1000);

// after
return (anOrder.basePrice > 1000);
```

## Pitfalls
- If the right-hand side has side effects (e.g. it's a mutating call), inlining changes *when* that side effect fires — don't do it.
- Confirming immutability (step 2) before inlining catches the case where the variable was secretly reassigned somewhere you missed.
