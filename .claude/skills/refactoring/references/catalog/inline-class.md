# Inline Class

**Aliases:** none
**Inverse:** Extract Class
**Source:** chapter 7, book images: picture_006

## When
- A class no longer pulls its weight — often because earlier refactoring moved its other responsibilities elsewhere, leaving little behind.
- You want to reshuffle features between two classes into a different split than they currently have: it's often easier to Inline Class both together first, then Extract Class the new, better-drawn boundary, rather than moving members one at a time between two live contexts.

## Mechanics
1. In the target class, create delegating functions for all of the source class's public functions.
2. Change every caller of the source class's methods to go through the target class's new delegators instead. Test after each change.
3. Move all functions and data from the source class into the target, testing after each move, until the source class is empty.
4. Delete the source class.

## Sketch
![Sketch](../images/inline-class-sketch.png)

**Image read notes:** A box holding a square and a triangle marker receives pink arrows coming in from a faded, near-empty gray box off to the right — the mirror image of Extract Class's sketch, depicting a nearly-empty class's remaining members being folded back into another class before it disappears.

## Example
Before, `TrackingInformation` is a small class delegated to by `Shipment`:

```javascript
class TrackingInformation {
  get shippingCompany()    { return this._shippingCompany; }
  set shippingCompany(arg) { this._shippingCompany = arg; }
  get trackingNumber()    { return this._trackingNumber; }
  set trackingNumber(arg) { this._trackingNumber = arg; }
  get display() { return `${this.shippingCompany}: ${this.trackingNumber}`; }
}
class Shipment {
  get trackingInfo() { return this._trackingInformation.display; }
}
```

After inlining `TrackingInformation` into `Shipment` (delegators added first, then fields moved one at a time, then the source class deleted):

```javascript
class Shipment {
  get trackingInfo() { return `${this.shippingCompany}: ${this.trackingNumber}`; }
  get shippingCompany()    { return this._shippingCompany; }
  set shippingCompany(arg) { this._shippingCompany = arg; }
  get trackingNumber()    { return this._trackingNumber; }
  set trackingNumber(arg) { this._trackingNumber = arg; }
}
```

## Pitfalls
- Unlike a plain Move Function, start by adding a *delegating* method on the target and redirecting callers to it first — only once every caller goes through the target do you move the underlying field/logic itself. This keeps every intermediate step testable.
- If a field is only ever referenced from the target class after the move, you can skip the full Move Field mechanics (no need to leave a reference back from source to target) — but check that's actually true first.
- Don't leave the source class half-emptied indefinitely — an inline that stalls partway is more confusing than either the original class or the fully-merged result.
