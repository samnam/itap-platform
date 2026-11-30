# Remove Dead Code

**Aliases:** none
**Inverse:** none
**Source:** chapter 8, book images: picture_009

## When
- Code is no longer called from anywhere. Unused code costs nothing at runtime (a decent compiler strips it, and a few extra lines don't weigh anything), but it costs real understanding time: it carries no warning sign that it's safe to ignore, so programmers keep having to read and reason about it.
- Once code isn't used, delete it — don't keep it "just in case." Version control already holds the history if it's ever needed again. Commenting out dead code instead of deleting it is a pre-version-control habit that no longer serves any purpose.

## Mechanics
1. If the dead code could still be referenced from outside the current scope (e.g. it's a full function, exported or public), search for callers first.
2. Remove the dead code.
3. Test.

## Sketch
![Sketch](../images/remove-dead-code-sketch.png)

**Image read notes:** A stack of gray horizontal bars (lines of code) with a large pink X crossed through the whole stack — the code is struck out entirely, i.e. deleted rather than commented out or hidden.

## Example
```javascript
// before
function newRatingCalculation(driver) {
  // ...never called anywhere after a pricing model change...
}
function rating(driver) {
  return oldRatingCalculation(driver);
}

// after
function rating(driver) {
  return oldRatingCalculation(driver);
}
```

## Pitfalls
- Search for callers before deleting anything reachable from outside the module — a function with zero visible callers in one file may still be a public API used elsewhere.
- Don't leave dead code commented out "for safety" — that's what version control is for, and commented-out code still costs readers time to evaluate and dismiss.
- If you truly think you might need the removed logic again, a short comment naming the revision it was removed in is a reasonable compromise — but this is rarely worth doing in practice.
