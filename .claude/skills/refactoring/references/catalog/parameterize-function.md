# Parameterize Function

**Aliases:** formerly Parameterize Method
**Inverse:** none
**Source:** chapter 11, book images: picture_002

## When
- Two or more functions carry out very similar logic that differs only by a literal value — replace them with one function parameterized by that value.
- Increases reuse: the unified function can now be applied elsewhere with new values too.

## Mechanics
1. Select one of the similar functions.
2. Use Change Function Declaration to add parameters for the literals that need to vary.
3. For each caller of that function, pass the literal value explicitly.
4. Test.
5. Change the function body to use the new parameters instead of the literals. Test after each change.
6. For each similar function, replace its callers with a call to the newly parameterized function, testing after each. Adjust the parameterized function first if it doesn't quite fit a case before moving to the next.

## Sketch
![Sketch](../images/parameterize-function-sketch.png)

**Image read notes:** `f(▲) { }` with a pink arrow curling into the triangle placeholder inside the parentheses — a literal that used to be hardcoded inside the function is now represented as an incoming parameter.

## Example
Before (trivial case):

```javascript
function tenPercentRaise(aPerson) { aPerson.salary = aPerson.salary.multiply(1.1); }
function fivePercentRaise(aPerson) { aPerson.salary = aPerson.salary.multiply(1.05); }
```

After:

```javascript
function raise(aPerson, factor) { aPerson.salary = aPerson.salary.multiply(1 + factor); }
```

Less-trivial case — unifying banded rate functions by introducing bottom/top parameters:

```javascript
function withinBand(usage, bottom, top) {
  return usage > bottom ? Math.min(usage, top) - bottom : 0;
}
function baseCharge(usage) {
  if (usage < 0) return usd(0);
  const amount = withinBand(usage, 0, 100) * 0.03
               + withinBand(usage, 100, 200) * 0.05
               + withinBand(usage, 200, Infinity) * 0.07;
  return usd(amount);
}
```

## Pitfalls
- Start from the "middle" case when unifying range-oriented logic — it usually generalizes most cleanly to the edges (including using `Infinity` for an open-ended top band).
- Keep a redundant guard clause if it documents an important edge case, even once the generalized logic makes it logically unnecessary.
