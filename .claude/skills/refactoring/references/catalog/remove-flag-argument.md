# Remove Flag Argument

**Aliases:** formerly Replace Parameter with Explicit Methods
**Inverse:** none
**Source:** chapter 11, book images: picture_003

## When
- A function takes a parameter whose only purpose is for the *caller* to select which internal logic branch runs, using a **literal** value (boolean, enum, or string) — not data flowing through the program.
- Flag arguments obscure the API: browsing available functions doesn't reveal the different behaviors, and boolean flags in particular convey no meaning at a call site (`true` meaning what, exactly?).
- Not a flag argument if callers compute the value from real data (`deliveryDate(anOrder, determineIfRush(anOrder))`) — that's legitimate data, not a mode switch. If some callers use literals and others use data, still remove the flag argument for the literal callers, but keep the flexible function around for the data-driven ones.
- More than one flag parameter combined is a smell that the function does too much — look for smaller composable functions instead of building explicit methods for every combination.

## Mechanics
1. Create an explicit function for each value of the parameter. If there's a clear top-level dispatch conditional, use Decompose Conditional to produce them; otherwise, create thin wrapping functions that call through with the literal baked in.
2. For each caller that passes a literal value for the parameter, replace the call with a call to the corresponding explicit function.

## Sketch
![Sketch](../images/remove-flag-argument-sketch.png)

**Image read notes:** A decision diamond takes a flag-oval input and branches to two differently marked results (square, diamond); pink arrows from each branch lead to two separate ovals — depicting a single flag-driven function splitting into two distinct, explicitly named entry points.

## Example
Before:

```javascript
aShipment.deliveryDate = deliveryDate(anOrder, true);
// ...
aShipment.deliveryDate = deliveryDate(anOrder, false);
```

After (top-level dispatch is clear, so Decompose Conditional applies directly):

```javascript
function rushDeliveryDate(anOrder) { /* ... */ }
function regularDeliveryDate(anOrder) { /* ... */ }
// callers:
aShipment.deliveryDate = rushDeliveryDate(anOrder);
```

When the flag is tangled through the logic rather than a clean top-level dispatch, layer thin wrapper functions instead of decomposing:

```javascript
function rushDeliveryDate(anOrder)   { return deliveryDate(anOrder, true); }
function regularDeliveryDate(anOrder){ return deliveryDate(anOrder, false); }
```

## Pitfalls
- Don't remove the underlying flag-taking function's public visibility until you've confirmed there are no legitimate data-driven callers left that need it.
- If the parameter is used in a genuinely tangled way (not a clean outer dispatch), prefer the wrapper-function variant over forcing Decompose Conditional through messy logic.
