# Rename Variable

**Aliases:** none
**Inverse:** none (self-paired)
**Source:** chapter 6, book images: picture_007

## When
- A variable's name no longer says what it holds — because it was named carelessly, understanding improved, or requirements changed.
- The wider a variable's scope (a persistent/module-level field vs. a one-line lambda parameter), the more its name matters and the more it's worth the effort to fix.
- Skip if the variable is a *published* variable referenced from a codebase you don't control.

## Mechanics
1. If the variable is used more widely than a single function, apply Encapsulate Variable first.
2. Find every reference to the variable and change each one. (For a read-only/constant value, you can instead copy it to the new name and migrate references gradually, testing as you go, before removing the old one.)
3. Test.

## Sketch
![Sketch](../images/rename-variable-sketch.png)

**Image read notes:** Titled "RENAME VARIABLE": a clear label `name` arrows into a box holding the terse original `nm`, and below it a code sample shows `let a = height * width;` becoming `let area = height * width;` — a cryptic identifier is replaced by one that states its purpose.

## Example
Local variable — trivial, just find each reference and change it, then test.

Widely-used variable — encapsulate first, then rename behind the accessors:

```javascript
// before
let tpHd = "untitled";
result += `<h1>${tpHd}</h1>`;
tpHd = obj['articleTitle'];

// after Encapsulate Variable, then renaming the variable itself
let _title = "untitled";
function title()       { return _title; }
function setTitle(arg) { _title = arg; }
```

Renaming a constant by copying instead of encapsulating:

```javascript
// before
const cpyNm = "Acme Gooseberries";

// during migration
const companyName = "Acme Gooseberries";
const cpyNm = companyName;
// ...update references from cpyNm to companyName, then delete cpyNm
```

## Pitfalls
- Once a variable is widely-used enough to need Encapsulate Variable before renaming, it's usually not worth inlining the accessor functions back out afterward — keep it encapsulated for future changes.
- Declare the new name and have the old name copy *from* it (not the reverse) — that way, if a test fails mid-migration, reverting is a smaller, easier-to-undo change.
