# Split Variable

**Aliases:** formerly Remove Assignments to Parameters, formerly Split Temp
**Inverse:** none
**Source:** chapter 9, book images: picture_001

## When
- A variable is assigned more than once, and each assignment represents a different responsibility (e.g., reused as scratch space for two separate calculations).
- Not for a **collecting variable** — one that accumulates via `i = i + something` (sums, string concatenation, stream writes, collection building). Leave those alone.
- Common trigger: an input parameter is reassigned inside the function to hold a result — split the parameter from the result.

## Mechanics
1. Change the name of the variable at its declaration and first assignment.
2. If possible, declare the new variable as immutable (`const`).
3. Change all references to the variable up to (but not including) its second assignment to use the new name.
4. Test.
5. Repeat in stages: at each remaining assignment, rename again and update references until the next assignment, until you reach the final assignment.

## Sketch
![Sketch](../images/split-variable-sketch.png)

**Image read notes:** Rows of black bars represent successive lines of code. A triangle marker highlights the point where the variable is reassigned; a pink arrow from a new element (pentagon) shows the renamed variable being introduced at that reassignment point, splitting the single name into stage-specific names.

## Example
Before (`acc` used for two different accelerations):

```javascript
function distanceTravelled(scenario, time) {
  let result;
  let acc = scenario.primaryForce / scenario.mass;
  let primaryTime = Math.min(time, scenario.delay);
  result = 0.5 * acc * primaryTime * primaryTime;
  let secondaryTime = time - scenario.delay;
  if (secondaryTime > 0) {
    let primaryVelocity = acc * scenario.delay;
    acc = (scenario.primaryForce + scenario.secondaryForce) / scenario.mass;
    result += primaryVelocity * secondaryTime + 0.5 * acc * secondaryTime * secondaryTime;
  }
  return result;
}
```

After:

```javascript
function distanceTravelled(scenario, time) {
  let result;
  const primaryAcceleration = scenario.primaryForce / scenario.mass;
  let primaryTime = Math.min(time, scenario.delay);
  result = 0.5 * primaryAcceleration * primaryTime * primaryTime;
  let secondaryTime = time - scenario.delay;
  if (secondaryTime > 0) {
    let primaryVelocity = primaryAcceleration * scenario.delay;
    const secondaryAcceleration = (scenario.primaryForce + scenario.secondaryForce) / scenario.mass;
    result += primaryVelocity * secondaryTime + 0.5 * secondaryAcceleration * secondaryTime * secondaryTime;
  }
  return result;
}
```

Input-parameter variant: `discount(inputValue, quantity)` reassigns `inputValue` to build the return value — split it into `inputValue` (read-only input) and `result` (the accumulator), then rename each with Rename Variable.

## Pitfalls
- Don't split a collecting variable (sum/accumulator) — that's a single responsibility done incrementally, not two responsibilities.
- Do the rename in small stages (one assignment boundary at a time) and test after each, rather than renaming everything at once.
