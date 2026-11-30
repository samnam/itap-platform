# Extract Variable

**Aliases:** formerly Introduce Explaining Variable
**Inverse:** [Inline Variable](inline-variable.md)
**Source:** chapter 6, book images: picture_003

## When
- An expression is complex/hard to read and naming a part of it would clarify intent.
- You want a hook for a debugger or print statement to inspect an intermediate value.
- If the name would be meaningful beyond the current function, prefer promoting it more broadly (e.g. as a method via `Extract Function`) instead of a local variable — unless that's significantly more effort, in which case extract the variable now and consider `Replace Temp with Query` later.

## Mechanics
1. Ensure the expression you want to extract has no side effects.
2. Declare an immutable variable; set it to a copy of the expression.
3. Replace the original expression with the new variable.
4. Test. If the expression appears more than once, replace each occurrence and test after each replacement.

## Sketch
![Sketch](../images/extract-variable-sketch.png)

**Image read notes:** A grey code line curving up into a cyan bar (the new variable use) with a hexagon (the chosen name) attached — the expression is copied into a named variable and the original expression is replaced by that name.

## Example
Before:

```javascript
function price(order) {
  // price is base price - quantity discount + shipping
  return order.quantity * order.itemPrice -
    Math.max(0, order.quantity - 500) * order.itemPrice * 0.05 +
    Math.min(order.quantity * order.itemPrice * 0.1, 100);
}
```

After (comment removed — the names now say what it said):

```javascript
function price(order) {
  const basePrice = order.quantity * order.itemPrice;
  const quantityDiscount = Math.max(0, order.quantity - 500) * order.itemPrice * 0.05;
  const shipping = Math.min(basePrice * 0.1, 100);
  return basePrice - quantityDiscount + shipping;
}
```

Inside a class, prefer extracting as methods (`get basePrice()`, `get quantityDiscount()`, `get shipping()`) instead of local variables, since the names apply to the whole object, not just this one calculation.

## Pitfalls
- Never extract an expression with side effects into a variable without first confirming semantics won't change — side effects must run exactly once, at the original point.
- Don't leave a stale comment describing what the new variable name already says.
