# Encapsulate Collection

**Aliases:** none
**Inverse:** none
**Source:** chapter 7, book images: picture_002

## When
- A class exposes a collection field through a getter/setter pair, but the getter hands back the live collection — so callers can mutate its membership (`push`, `splice`, sort-in-place, etc.) without the owning class ever finding out.
- The field reference is encapsulated, but the field's *contents* are not — that's the actual smell, and it's easy to miss since the accessors look proper at a glance.

## Mechanics
1. Apply Encapsulate Variable if the collection reference isn't already encapsulated.
2. Add `add`/`remove` methods on the owning class for individual elements. Decide up front what removal of an absent element should do (silently ignore vs. raise — give callers an override hook either way).
3. If there's a setter for the whole collection, apply Remove Setting Method if possible; if a setter must stay, make it store a copy of the incoming collection, not the reference.
4. Run static checks.
5. Find every place that calls a mutating method (`push`, `splice`, sort, etc.) directly on the collection and redirect it through the new `add`/`remove` methods. Test after each change.
6. Change the getter to return a protected view — a copy, or a read-only proxy — instead of the raw collection.
7. Test.

## Sketch
![Sketch](../images/encapsulate-collection-sketch.png)

**Image read notes:** A black row of boxes (the raw collection) sits inside a cyan box (the owning class), with a chain of cyan ovals (add/remove and getter methods) mediating access between the collection and a stack of incoming lines (client code) — the same protective-mediation shape as Encapsulate Record, applied to a list instead of a record.

## Example
Before, a getter/setter pair looks encapsulated but leaks the live array:

```javascript
class Person {
  constructor(name) { this._name = name; this._courses = []; }
  get courses() { return this._courses; }
  set courses(aList) { this._courses = aList; }
}
// client mutates the list directly, bypassing Person entirely:
for (const name of readBasicCourseNames(filename)) {
  aPerson.courses.push(new Course(name, false));
}
```

After adding controlled mutation and defensive copies:

```javascript
class Person {
  addCourse(aCourse) { this._courses.push(aCourse); }
  removeCourse(aCourse, fnIfAbsent = () => { throw new RangeError(); }) {
    const index = this._courses.indexOf(aCourse);
    if (index === -1) fnIfAbsent();
    else this._courses.splice(index, 1);
  }
  set courses(aList) { this._courses = aList.slice(); }
  get courses() { return this._courses.slice(); }
}
for (const name of readBasicCourseNames(filename)) {
  aPerson.addCourse(new Course(name, false));
}
```

## Pitfalls
- Don't replace the getter with special-purpose methods for every use (e.g. `numberOfOrders` instead of `orders.length`) — that cripples composability with modern collection APIs (filter/map/reduce pipelines). Return a protected *view* of the collection, not a bespoke method per operation.
- Be consistent across the codebase about whether accessors return copies or read-only proxies — mixing the two conventions confuses callers about whether mutating the returned value is safe.
- "Safe" operations can still mutate in place unexpectedly (e.g. `Array.sort` in JavaScript mutates the receiver) — get in the habit of copying defensively whenever you do anything that's liable to change a collection.
