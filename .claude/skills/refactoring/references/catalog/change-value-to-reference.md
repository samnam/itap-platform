# Change Value to Reference

**Aliases:** none
**Inverse:** Change Reference to Value
**Source:** chapter 9, book images: picture_005

## When
- Multiple records logically represent the same entity (e.g., many orders for the same customer) and are currently copied as independent value objects.
- You need to update the shared logical entity and have that update visible everywhere it's referenced — copies would require finding and updating every copy, risking inconsistency.
- Not needed if the data never changes after creation; duplicate values are then harmless (aside from possible memory cost, which is rarely an issue).

## Mechanics
1. Create a repository for instances of the related object (if one doesn't already exist).
2. Ensure the constructor has a way to look up the correct existing instance of the related object.
3. Change the constructors of the host object to obtain the related object from the repository. Test after each change.

## Sketch
![Sketch](../images/change-value-to-reference-sketch.png)

**Image read notes:** Two black squares (hosts) each send a cyan arrow into a shared small icon box, and pink curved arrows loop from that shared box back to each square — depicting multiple hosts now resolving to and sharing one single instance via a lookup, in contrast to each holding its own private copy.

## Example
Before, each `Order` builds its own `Customer`:

```javascript
class Order {
  constructor(data) {
    this._customer = new Customer(data.customer);
  }
}
```

Introduce a repository and use it in construction:

```javascript
let _repositoryData;
export function registerCustomer(id) {
  if (!_repositoryData.customers.has(id))
    _repositoryData.customers.set(id, new Customer(id));
  return findCustomer(id);
}

class Order {
  constructor(data) {
    this._customer = registerCustomer(data.customer);
  }
}
```

Now all orders sharing the same customer ID see the same `Customer` instance, so any update to it is visible everywhere.

## Pitfalls
- Coupling the constructor directly to a global repository is a smell in its own right — consider passing the repository in as a parameter if it becomes a concern.
- Decide up front whether the repository is populated lazily (first order wins) or pre-populated from a customer list (in which case an unknown ID during order loading should be treated as an error).
