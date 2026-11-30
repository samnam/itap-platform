# Rename Field

**Aliases:** none
**Inverse:** none (self-paired; applies equally to getters/setters)
**Source:** chapter 9, book images: picture_002

## When
- A field name in a record/class no longer reflects current understanding of the data.
- Applies to bare record structures and to classes exposing the field via getters/setters — renaming an accessor is as important as renaming a raw field.
- If the record has limited (local, single-function) scope, skip the heavyweight mechanics below and just rename directly.

## Mechanics
1. If the record has limited scope, rename all accesses and test — done, skip the rest.
2. If the record isn't already encapsulated, apply Encapsulate Record first.
3. Rename the private field inside the object; adjust internal methods to fit.
4. Test.
5. If the constructor uses the old name, apply Change Function Declaration to rename it (support both old and new names transitionally if callers are numerous, then migrate them one by one and remove the old-name support).
6. Apply Rename Function to the accessors (getter/setter).

## Sketch
![Sketch](../images/rename-field-sketch.png)

**Image read notes:** A record box lists fields (`nm`, `lorem`, `ipsum`) with the first field's slot highlighted; a pink arrow labeled "name" points into that slot, showing an external name being mapped onto the internal (soon-to-be-renamed) field.

## Example
```javascript
const organization = {name: "Acme Gooseberries", country: "GB"};
```

Encapsulate first:

```javascript
class Organization {
  constructor(data) {
    this._name = data.name;
    this._country = data.country;
  }
  get name()    { return this._name; }
  set name(a)   { this._name = a; }
  get country() { return this._country; }
  set country(a){ this._country = a; }
}
```

Introduce the new internal field name, support both input keys during migration, then finish:

```javascript
class Organization {
  constructor(data) {
    this._title = data.title;
    this._country = data.country;
  }
  get title()    { return this._title; }
  set title(a)   { this._title = a; }
  get country()  { return this._country; }
  set country(a) { this._country = a; }
}
```

## Pitfalls
- Renaming all at once (getter, setter, constructor, internal field) risks breaking tests in ways that are hard to isolate — do each of the four independently.
- If the underlying data structure is immutable, you can skip Encapsulate Record: copy the value under the new name, migrate callers gradually, then drop the old name.
