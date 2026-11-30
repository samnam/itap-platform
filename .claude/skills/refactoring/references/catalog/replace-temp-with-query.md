# Replace Temp with Query

**Aliases:** none
**Inverse:** none (uses Extract Function and Inline Variable as mechanics)
**Source:** chapter 7, book images: picture_004

## When
- A temp captures the result of some code so you can refer to it (by a meaningful name) later in the function, without recomputing it — but a query method can do that job too, and removing the temp usually pays off.
- You're breaking up a large function: temps force you to pass values in as parameters when you extract; turning them into functions first removes that friction and gives extracted code a cleaner boundary.
- The same calculation is duplicated as a temp in multiple functions/methods — collapsing them to one query removes the duplication.
- Works best inside a class, where the class supplies shared context for the extracted methods; outside a class you risk a top-level function with too many parameters, which erodes the benefit.
- Only applies when the variable is calculated once and only read afterward (assigned once, or several assignments that can all move into the query together) — and the calculation must yield the *same* result whenever it's invoked later. Rules out snapshot variables like `oldAddress` whose whole point is to freeze a value in time.

## Mechanics
1. Check the variable is fully determined before use, and that recalculating it later would yield the same value.
2. If the variable isn't read-only, make it so if possible.
3. Test.
4. Extract the assignment into a function (use a temporary name for the function if it can't share the variable's name).
5. Ensure the extracted function is free of side effects — if not, apply Separate Query from Modifier first.
6. Test.
7. Apply Inline Variable to remove the temp, replacing its uses with calls to the new query.

## Sketch
![Sketch](../images/replace-temp-with-query-sketch.png)

**Image read notes:** A gray `a` variable with a pink arrow curving down into a cyan-highlighted function body `a() { }` — depicting a temp's calculation being lifted into a same-named query function that computes it on demand instead.

## Example
Before, two temps compute-then-hold values:

```javascript
class Order {
  get price() {
    var basePrice = this._quantity * this._item.price;
    var discountFactor = 0.98;
    if (basePrice > 1000) discountFactor -= 0.03;
    return basePrice * discountFactor;
  }
}
```

After extracting each temp's calculation into a getter and inlining the temp away:

```javascript
class Order {
  get price() {
    return this.basePrice * this.discountFactor;
  }
  get basePrice() {
    return this._quantity * this._item.price;
  }
  get discountFactor() {
    var discountFactor = 0.98;
    if (this.basePrice > 1000) discountFactor -= 0.03;
    return discountFactor;
  }
}
```

## Pitfalls
- If a variable is reassigned as a running accumulator across a larger chunk of code (not a single straight-line calculation), the whole lump of logic must move into the query, not just the final expression.
- Don't force this on a variable used as a before/after snapshot (e.g. `oldAddress` vs. the live `address`) — recomputing it later would give a different, wrong value; that's a sign the variable isn't a candidate at all.
- If the extracted query isn't actually pure (it has side effects), fix that with Separate Query from Modifier before inlining — otherwise inlining multiplies the side effect at every call site.
