# Separate Query from Modifier

**Aliases:** none
**Inverse:** none (relates to command-query separation [mf-cqs])
**Source:** chapter 11, book images: picture_001

## When
- A function returns a value **and** has observable side effects.
- Any function that returns a value should ideally have no observable side effects — such functions are safe to call repeatedly, reorder, and test.
- Note "observable": caching a computed value in a field for speed is fine and not a violation, since it doesn't change what any sequence of queries returns.

## Mechanics
1. Copy the function, naming the copy after its query aspect (what it returns).
2. Remove any side effects from the new query function.
3. Run static checks.
4. Find each call of the original method. If the call site uses the return value, replace it with a call to the query, followed immediately by a call to the original (now side-effect-only) method. Test after each change.
5. Remove return values from the original.
6. Test.
7. Look for duplication between the query and the (now-modifier-only) original and tidy it up (often with Substitute Algorithm, having the modifier call the query internally).

## Sketch
![Sketch](../images/separate-query-from-modifier-sketch.png)

**Image read notes:** An oval (the original function) has a black arrow to a return-value box and a pink arrow curving out to a separate cyan side-effect icon (a flag/alarm) — depicting the single function's two responsibilities, return value and side effect, being pulled apart into two separate calls.

## Example
Before:

```javascript
function alertForMiscreant(people) {
  for (const p of people) {
    if (p === "Don") { setOffAlarms(); return "Don"; }
    if (p === "John") { setOffAlarms(); return "John"; }
  }
  return "";
}
```

After:

```javascript
function findMiscreant(people) {
  for (const p of people) {
    if (p === "Don") return "Don";
    if (p === "John") return "John";
  }
  return "";
}
function alertForMiscreant(people) {
  if (findMiscreant(people) !== "") setOffAlarms();
}
```

Caller change: `const found = alertForMiscreant(people);` becomes `const found = findMiscreant(people); alertForMiscreant(people);`

## Pitfalls
- Migrate one call site at a time (query call + modifier call), testing after each — don't flip every caller at once.
- If the query and modifier end up sharing significant logic, finish with Substitute Algorithm so the modifier delegates to the query rather than duplicating its body.
