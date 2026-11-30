# Replace Subclass with Delegate

**Aliases:** none
**Inverse:** none (structurally similar to the State/Strategy patterns)
**Source:** chapter 12, book images: picture_009, picture_010

## When
- Inheritance can only be "spent" once per axis of variation — if you need to vary behavior along a second axis (e.g., age category *and* income level), a subclass hierarchy for one of them has to give way to delegation.
- The superclass/subclass coupling is tight: any change to the parent can silently break children, worse still when the two are owned by different teams/modules.
- Also needed when an object must change "kind" dynamically at runtime (e.g., `booking.bePremium()`) — inheritance is fixed at construction time, but a delegate reference can be swapped.
- Not a replacement for inheritance in general — Fowler explicitly keeps using inheritance first, and reaches for this refactoring only once one of the above frictions actually shows up.

## Mechanics
1. If there are many callers of the constructors, apply Replace Constructor with Factory Function first.
2. Create an empty delegate class; its constructor takes subclass-specific data plus (usually) a back-reference to the host/superclass object.
3. Add a field on the superclass to hold the delegate.
4. Modify subclass creation (in the factory, or the constructor if it can reliably decide) to initialize that delegate field.
5. Choose a subclass method to move; use Move Function to relocate it to the delegate class, without yet removing the subclass's own delegating code. Route any needed superclass data through the back-reference; add a delegate field for anything that should live on the delegate instead.
6. If the moved method has callers outside the class, move the delegating call from the subclass to the superclass, guarded by a check for the delegate's presence; otherwise apply Remove Dead Code. (If duplicating logic across several delegate classes starts to appear, apply Extract Superclass to the delegates — guards may then no longer be needed if the default lives on the delegate superclass.)
7. Test.
8. Repeat until all subclass methods have moved.
9. Find all callers of the subclass constructor and switch them to the superclass constructor/factory.
10. Test.
11. Apply Remove Dead Code to the now-empty subclass.

## Sketch
![Sketch](../images/replace-subclass-with-delegate-sketch.png)
![Sketch](../images/replace-subclass-with-delegate-sketch-02.png)

**Image read notes:** The first sketch shows a superclass box (with a marker) above a grey subclass box, with a pink arrow carrying the subclass's marker up into a shared diamond on the superclass shape — an overview of behavior consolidating. The second sketch (matching the "single axis of variation" point in the Motivation) shows a black superclass box linked by a dashed cyan arrow to a separate cyan delegate box, while the grey subclass below sends its own oval via a pink arrow directly to that same delegate oval — depicting the subclass being replaced by an object that delegates to a standalone class instead of inheriting.

## Example
Before:

```javascript
class PremiumBooking extends Booking {
  constructor(show, date, extras) { super(show, date); this._extras = extras; }
  get hasTalkback() { return this._show.hasOwnProperty('talkback'); }
  get basePrice() { return Math.round(super.basePrice + this._extras.premiumFee); }
}
```

After introducing a delegate and moving behavior, with dispatch logic guarding on its presence:

```javascript
class PremiumBookingDelegate {
  constructor(hostBooking, extras) { this._host = hostBooking; this._extras = extras; }
  get hasTalkback() { return this._host._show.hasOwnProperty('talkback'); }
  extendBasePrice(base) { return Math.round(base + this._extras.premiumFee); }
}
class Booking {
  get hasTalkback() {
    return this._premiumDelegate
      ? this._premiumDelegate.hasTalkback
      : this._show.hasOwnProperty('talkback') && !this.isPeakDay;
  }
  get basePrice() {
    let result = this._show.price;
    if (this.isPeakDay) result += Math.round(result * 0.15);
    return this._premiumDelegate ? this._premiumDelegate.extendBasePrice(result) : result;
  }
}
```

## Pitfalls
- Calls to `super.method()` inside the subclass are the trickiest part to migrate — calling `this._host._basePrice` directly from the delegate risks infinite recursion. Extract the base calculation into a private method first, or recast the delegate method as an "extend" step that takes the base result as a parameter.
- When several delegate classes end up sharing default behavior (e.g. a common `plumage` fallback), don't duplicate it across them — apply Extract Superclass on the delegates themselves.
- This refactoring is not automatically an improvement: replacing clean single-axis inheritance with delegation adds dispatch logic and two-way references. Only do it when the specific benefit (second variation axis, dynamic re-typing, decoupling across teams) outweighs that added complexity.
