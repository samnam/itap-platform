# Inline Function

**Aliases:** formerly Inline Method
**Inverse:** [Extract Function](extract-function.md)
**Source:** chapter 6, book images: picture_002

## When
- A function's body is as clear as its name — the indirection isn't earning its keep.
- A group of functions seems badly factored: inline them all into one, then re-extract the way you prefer.
- Too much indirection — every function just delegates to another and you get lost following the chain; inlining flushes out the useful indirections and removes the rest.

## Mechanics
1. Check this isn't a polymorphic method (has subclasses overriding it) — if so, don't inline.
2. Find all callers of the function.
3. Replace each call with the function's body.
4. Test after each replacement (doesn't have to be done all at once — inline tricky parts gradually).
5. Remove the function definition.

## Sketch
![Sketch](../images/inline-function-sketch.png)

**Image read notes:** An oval (the function call) with an arrow pointing into a bracketed group of highlighted (cyan) lines inside a larger code block — the call is replaced in place by the function's own body lines.

## Example
Simplest case:

```javascript
// before
function rating(aDriver) {
  return moreThanFiveLateDeliveries(aDriver) ? 2 : 1;
}
function moreThanFiveLateDeliveries(aDriver) {
  return aDriver.numberOfLateDeliveries > 5;
}

// after
function rating(aDriver) {
  return aDriver.numberOfLateDeliveries > 5 ? 2 : 1;
}
```

Multi-statement bodies are trickier — inline one line at a time using `Move Statements to Callers` if a straight cut-and-paste isn't safe:

```javascript
// before
function reportLines(aCustomer) {
  const lines = [];
  gatherCustomerData(lines, aCustomer);
  return lines;
}
function gatherCustomerData(out, aCustomer) {
  out.push(["name", aCustomer.name]);
  out.push(["location", aCustomer.location]);
}

// after
function reportLines(aCustomer) {
  const lines = [];
  lines.push(["name", aCustomer.name]);
  lines.push(["location", aCustomer.location]);
  return lines;
}
```

## Pitfalls
- Recursion, multiple return points, and inlining into an object without accessors all make this hard — if you hit these complexities, this may not be the right refactoring to do right now.
- Parameter name mismatches between caller and callee need a bit of fitting when pasting the body in.
- If a quick inline breaks tests, revert and redo it one line/one caller at a time instead of debugging forward.
