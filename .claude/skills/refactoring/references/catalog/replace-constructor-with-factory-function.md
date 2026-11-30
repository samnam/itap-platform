# Replace Constructor with Factory Function

**Aliases:** formerly Replace Constructor with Factory Method
**Inverse:** none
**Source:** chapter 11, book images: picture_008

## When
- A constructor's built-in limitations get in the way: it must return an instance of exactly its own class (can't substitute a subclass or proxy), its name is fixed, and languages that require a special operator (`new`) make it awkward to pass around as a plain function.
- A factory function has none of these constraints — it will likely call the constructor internally, but you're free to swap that out later.

## Mechanics
1. Create a factory function whose body is just a call to the constructor.
2. Replace each call to the constructor with a call to the factory function.
3. Test after each change.
4. Limit the constructor's visibility as much as the language allows.

## Sketch
![Sketch](../images/replace-constructor-with-factory-function-sketch.png)

**Image read notes:** A grey oval connects via dashed arrow to `new Thing(){}`; a pink arrow curves up from that constructor call to a new cyan oval (the factory function) which then points back down to the constructor with a solid cyan arrow — depicting the factory function inserting itself as the new front door in front of the constructor.

## Example
Before:

```javascript
candidate = new Employee(document.name, document.empType);
```

After:

```javascript
function createEmployee(name, typeCode) { return new Employee(name, typeCode); }
candidate = createEmployee(document.name, document.empType);
```

Prefer a more specific factory over passing a raw type code literal:

```javascript
function createEngineer(name) { return new Employee(name, 'E'); }
const leadEngineer = createEngineer(document.leadEngineer);
```

## Pitfalls
- Passing a bare type-code literal through the factory (`createEmployee(name, 'E')`) is itself a smell — prefer a dedicated factory function per case when the call site would otherwise embed a magic literal.
