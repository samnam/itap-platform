# Replace Conditional with Polymorphism

**Aliases:** none
**Inverse:** none (related to Replace Type Code with Subclasses)
**Source:** chapter 10, book images: picture_004

## When
- Several functions switch on the same type code / same set of high-level cases — polymorphism removes the duplicated switch logic.
- Also fits a "base case with variants" shape: put the common/base logic in a superclass, express each variant as a subclass that overrides just what differs.
- Don't reach for this reflexively — most conditional logic is fine as plain `if`/`switch`. Use polymorphism only when the conditional is complex and recurs across multiple functions/methods on the same type.

## Mechanics
1. If classes for the polymorphic behavior don't exist, create them, together with a factory function that returns the correct instance.
2. Make calling code use the factory function.
3. Move the conditional function itself to the superclass (Extract Function first if it isn't already self-contained).
4. Pick one subclass. Override the conditional method there; copy in that leg's body and adjust it to fit.
5. Repeat for each remaining leg.
6. Leave a default case on the superclass method, or make it abstract / throw if the superclass truly shouldn't have a sensible default.

## Sketch
![Sketch](../images/replace-conditional-with-polymorphism-sketch.png)

**Image read notes:** A decision diamond branches to two marker shapes (square, diamond); pink arrows route each branch into its own subclass box beneath a superclass box that has an overridable circle-marked method — depicting a type-switch collapsing into subclasses that each override one polymorphic method.

## Example
Before (switch duplicated across two functions):

```javascript
function plumage(bird) {
  switch (bird.type) {
    case 'EuropeanSwallow': return "average";
    case 'AfricanSwallow': return (bird.numberOfCoconuts > 2) ? "tired" : "average";
    case 'NorwegianBlueParrot': return (bird.voltage > 100) ? "scorched" : "beautiful";
    default: return "unknown";
  }
}
```

After (Combine Functions into Class, then subclass per case):

```javascript
function createBird(bird) {
  switch (bird.type) {
    case 'EuropeanSwallow': return new EuropeanSwallow(bird);
    case 'AfricanSwallow': return new AfricanSwallow(bird);
    case 'NorwegianBlueParrot': return new NorwegianBlueParrot(bird);
    default: return new Bird(bird);
  }
}
class Bird {
  get plumage() { return "unknown"; }
}
class EuropeanSwallow extends Bird {
  get plumage() { return "average"; }
}
class AfricanSwallow extends Bird {
  get plumage() { return (this.numberOfCoconuts > 2) ? "tired" : "average"; }
}
class NorwegianBlueParrot extends Bird {
  get plumage() { return (this.voltage > 100) ? "scorched" : "beautiful"; }
}
```

Base-plus-variant shape: create an empty subclass (e.g., `ExperiencedChinaRating extends Rating`), route creation through a factory, then move only the differing pieces down, calling `super.method` where the subclass extends rather than replaces the base calculation.

## Pitfalls
- Put a `throw "oops"` placeholder in the leg you just removed from the superclass switch as a paranoia check, then delete it once you confirm the subclass override is actually being hit.
- For the "variation" style, watch for logic that's part addition and part alternative-path (can't just `super.x() + extra`) — Extract Function the tangled part first so only the truly variant fragment moves to the subclass.
- In JavaScript, an explicit superclass isn't structurally required for polymorphism, but keeping one can still be valuable to document the domain relationship between subclasses.
