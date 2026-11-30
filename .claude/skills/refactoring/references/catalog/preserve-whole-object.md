# Preserve Whole Object

**Aliases:** none
**Inverse:** none (related: Introduce Parameter Object often precedes it)
**Source:** chapter 11, book images: picture_004

## When
- Code derives a couple of values from a record and passes just those values into a function — pass the whole record instead and let the callee derive what it needs.
- Handles future change better (callee needing more of the whole later doesn't change the signature) and shortens the parameter list.
- Also applies when an object calls another method using several of its *own* values — replace those with a self-reference (`this`).
- Skip if you don't want the called function depending on the whole object (e.g., they live in different modules and that coupling is undesirable).

## Mechanics
1. Create an empty function with the desired (whole-object) parameter list, using an easily searchable temporary name.
2. Fill its body with a call to the old function, mapping the new parameter to the old ones.
3. Run static checks.
4. Adjust each caller to use the new function, testing after each change (some caller-side derivation code may now be dead — Remove Dead Code it).
5. Once all callers are switched, apply Inline Function on the original function.
6. Rename the new function (and its callers) to the original name.

## Sketch
![Sketch](../images/preserve-whole-object-sketch.png)

**Image read notes:** Two small marker shapes (square from `p()`, diamond from `q()`) are shown being produced separately, then a pink arrow merges them into a single call `f(▲, ■, ♦)` — depicting several individually-derived values being replaced by passing the one whole object they came from.

## Example
Before:

```javascript
const low = aRoom.daysTempRange.low;
const high = aRoom.daysTempRange.high;
if (!aPlan.withinRange(low, high)) alerts.push("room temperature went outside range");
```

After:

```javascript
if (!aPlan.withinRange(aRoom.daysTempRange)) alerts.push("room temperature went outside range");

// class HeatingPlan
withinRange(aNumberRange) {
  return aNumberRange.low >= this._temperatureRange.low
      && aNumberRange.high <= this._temperatureRange.high;
}
```

## Pitfalls
- Use an easily-searchable placeholder name (e.g. `xxNEWwithinRange`) for the new function while migrating, so the final rename is a simple global replace even without robust IDE rename support.
- A variation builds the new function purely through Extract Variable + Extract Function + Move Function from an existing call site — handy when your tooling has strong extract/inline support, but not required.
