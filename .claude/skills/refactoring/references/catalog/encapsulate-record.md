# Encapsulate Record

**Aliases:** formerly Replace Record with Data Class
**Inverse:** none
**Source:** chapter 7, book images: picture_001

## When
- Mutable data is passed around as a plain record/hash (dictionary, hashmap, JSON-shaped object) rather than a class.
- Records are fine for immutable values, but for mutable data, wrapping it in an object hides which fields are stored vs. calculated and gives you a place to control updates and rename fields gradually.
- Implicit-structure hashmaps (only discoverable by reading where they're built/used) become a real liability once their scope of use grows wide — that's the strongest signal to encapsulate.

## Mechanics
1. Apply Encapsulate Variable on the variable holding the record; give the accessor a deliberately ugly, easily searchable name (its life will be short).
2. Replace the variable's content with a simple class wrapping the record; add an accessor on the class that returns the raw record, and route the searchable functions through it.
3. Test.
4. Provide new functions that return the wrapping object instead of the raw record.
5. For each user of the record, swap the call for the object-returning function, then get at field data through an accessor (creating one if needed). For a complex/nested record, tackle clients that **update** data first, and consider handing readers a copy or read-only proxy. Test after each change.
6. Remove the class's raw-data accessor and the searchable functions that returned the raw record.
7. Test.
8. If a field is itself a nested structure, apply Encapsulate Record / Encapsulate Collection to it recursively.

## Sketch
![Sketch](../images/encapsulate-record-sketch.png)

**Image read notes:** A black grid (the raw record) sits inside a cyan box (the new wrapping class), with a chain of cyan ovals (accessor methods) mediating between the box and a stack of incoming lines (client code) — depicting client access being rerouted from the raw record through accessor methods on the new class.

## Example
Before, a plain object is read and written directly:

```javascript
const organization = {name: "Acme Gooseberries", country: "GB"};
result += `<h1>${organization.name}</h1>`;
organization.name = newName;
```

After encapsulating (searchable getter removed once callers migrate, `_data` folded into fields):

```javascript
class Organization {
  constructor(data) {
    this._name = data.name;
    this._country = data.country;
  }
  get name()    { return this._name; }
  set name(arg) { this._name = arg; }
  get country()    { return this._country; }
  set country(arg) { this._country = arg; }
}
const organization = new Organization({name: "Acme Gooseberries", country: "GB"});
result += `<h1>${organization.name}</h1>`;
organization.name = newName;
```

For nested records (e.g. a customer hashmap keyed by ID with a deep `usages` structure), extract the digging code into a function with Extract Function, then Move Function it onto the new wrapping class (`CustomerData.setUsage(...)`, `.usage(...)`) — focus on update sites first, since those are where uncontrolled mutation does the damage.

## Pitfalls
- For nested data, prioritize covering every **update** path before worrying about reads — a missed write is the dangerous bug. To check you've caught them all, temporarily make the raw-data accessor return a deep copy; a good test suite should break wherever a write was missed.
- For readers of nested data, choose one policy consistently: fully wrap every access in named methods (explicit but verbose), or hand out a defensive copy/read-only proxy of the raw structure (terser, but costs a copy and can confuse callers who expect mutations to stick).
- Don't fold `_data` into individual fields if outside code still holds a live reference to the original input record — that would silently break their view; copy `_data` on assignment instead.
