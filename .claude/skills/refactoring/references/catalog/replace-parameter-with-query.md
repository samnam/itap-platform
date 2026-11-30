# Replace Parameter with Query

**Aliases:** formerly Replace Parameter with Method
**Inverse:** Replace Query with Parameter
**Source:** chapter 11, book images: picture_005

## When
- A caller passes in a value that the called function could just as easily determine for itself — that's duplication that needlessly complicates the caller.
- Safest case: the parameter's value can be derived merely by querying another parameter already in the list — there's rarely a reason to pass both.
- Don't do this if removing the parameter would add an unwanted dependency to the function body (a new or undesirable coupling), or if it would break referential transparency (e.g. the replacement means reading a mutable global) — you'd lose the ability to reason about the function purely from its inputs.

## Mechanics
1. If necessary, apply Extract Function to the calculation of the parameter's value.
2. Replace references to the parameter, inside the function body, with the expression (or call) that yields that value. Test after each change.
3. Use Change Function Declaration to remove the now-unused parameter.

## Sketch
![Sketch](../images/replace-parameter-with-query-sketch.png)

**Image read notes:** `f(▲) { g(▲) }` with a pink arrow looping from `f`'s parameter into `g`'s parameter — depicting a value simply passed through unchanged from caller to callee, which is the signal that the callee could just query it itself instead of receiving it.

## Example
Before, this typically shows up right after Replace Temp with Query eliminates a local variable:

```javascript
get finalPrice() {
  const basePrice = this.quantity * this.itemPrice;
  return this.discountedPrice(basePrice, this.discountLevel);
}
discountedPrice(basePrice, discountLevel) {
  switch (discountLevel) {
    case 1: return basePrice * 0.95;
    case 2: return basePrice * 0.9;
  }
}
```

After (the callee can just ask for `discountLevel` itself):

```javascript
get finalPrice() {
  const basePrice = this.quantity * this.itemPrice;
  return this.discountedPrice(basePrice);
}
discountedPrice(basePrice) {
  switch (this.discountLevel) {
    case 1: return basePrice * 0.95;
    case 2: return basePrice * 0.9;
  }
}
```

## Pitfalls
- Removing the parameter shifts responsibility for computing the value from the caller to the function body — only do this when that responsibility is genuinely appropriate to live inside the function.
- Watch for referential transparency: if the query touches something not fixed by the function's other parameters, the function loses the "same inputs, same output" property.
