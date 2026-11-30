# Introduce Assertion

**Aliases:** none
**Inverse:** none
**Source:** chapter 10, book images: picture_006

## When
- Code only works correctly under an assumption that's currently implicit or only documented in a comment (e.g., "this value must be positive").
- Use assertions to communicate assumed program state to the reader, not merely to catch bugs — Fowler treats the communication value as at least as important.
- Only for conditions that must be true due to programmer error, never for validating external/untrusted input — that needs first-class error handling instead.

## Mechanics
1. When you see a condition assumed to always be true, add an assertion stating it explicitly. This is always behavior-preserving, since assertions must not affect normal program flow (and can even be compiled out in some languages).

## Sketch
![Sketch](../images/introduce-assertion-sketch.png)

**Image read notes:** A simple arrow labeled `assert(assumption)` points at a block of code lines — the assertion is attached alongside the code whose precondition it documents and checks.

## Example
Before:

```javascript
applyDiscount(aNumber) {
  return (this.discountRate) ? aNumber - (this.discountRate * aNumber) : aNumber;
}
```

After (reformulate the ternary as if/else so the assertion has a place to live, then prefer putting the check where the value is *set* rather than where it's used):

```javascript
set discountRate(aNumber) {
  assert(null === aNumber || aNumber >= 0);
  this._discountRate = aNumber;
}
```

## Pitfalls
- Avoid overuse: assert only things that truly must be true, not everything you believe to be true — duplication of these conditions is a smell, so extract shared checks with Extract Function.
- Prefer placing the assertion as close as possible to where an invalid value could first enter (e.g., a setter) rather than far downstream where it's consumed, so failures are easy to diagnose.
