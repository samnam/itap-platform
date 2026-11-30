# Split Phase

**Aliases:** none
**Inverse:** none
**Source:** chapter 6, book images: picture_011

## When
- A chunk of code is doing two different things at once — different stages within it use different sets of data and functions — and you want to deal with each concern separately instead of holding both in your head together.
- The input's shape doesn't match what the later logic actually needs; an earlier phase can massage it into a convenient intermediate form first (the classic case is a compiler: tokenize → parse → transform → generate).

## Mechanics
1. Extract the second phase's code into its own function.
2. Test.
3. Introduce an intermediate data structure as an additional argument to the extracted (second-phase) function.
4. Test.
5. For each parameter of the extracted function: if the first phase produces that value, move it into the intermediate data structure instead of passing it directly as a parameter. Test after each move. (If a parameter shouldn't be used by the second phase at all, extract its usages into a field of the intermediate structure and use Move Statements to Callers to relocate the line that populates it.)
6. Apply Extract Function to the remaining first-phase code, having it return the intermediate data structure.

## Sketch
![Sketch](../images/split-phase-sketch.png)

**Image read notes:** A single stack of grey code lines, with one subset bracketed off, is pulled apart by pink arrows into two separate flows on the right: a small oval feeding a rectangle feeding another oval — one monolithic block becomes a short sequential pipeline of distinct phases.

## Example
Before — product pricing and shipping calculated together in one function:

```javascript
function priceOrder(product, quantity, shippingMethod) {
  const basePrice = product.basePrice * quantity;
  const discount = Math.max(quantity - product.discountThreshold, 0) * product.basePrice * product.discountRate;
  const shippingPerCase = (basePrice > shippingMethod.discountThreshold) ? shippingMethod.discountedFee : shippingMethod.feePerCase;
  const shippingCost = quantity * shippingPerCase;
  return basePrice - discount + shippingCost;
}
```

After — split into a pricing phase and a shipping phase, joined by an intermediate `priceData` structure:

```javascript
function priceOrder(product, quantity, shippingMethod) {
  const priceData = calculatePricingData(product, quantity);
  return applyShipping(priceData, shippingMethod);
}

function calculatePricingData(product, quantity) {
  const basePrice = product.basePrice * quantity;
  const discount = Math.max(quantity - product.discountThreshold, 0) * product.basePrice * product.discountRate;
  return {basePrice, quantity, discount};
}

function applyShipping(priceData, shippingMethod) {
  const shippingPerCase = (priceData.basePrice > shippingMethod.discountThreshold) ? shippingMethod.discountedFee : shippingMethod.feePerCase;
  const shippingCost = priceData.quantity * shippingPerCase;
  return priceData.basePrice - priceData.discount + shippingCost;
}
```

## Pitfalls
- Pass every phase-two parameter through individually at first (step 3–4); don't try to trim the list until after the intermediate structure exists — move parameters into it one at a time, testing between moves.
- A parameter used by phase one but not produced by it (like `shippingMethod` above, or `quantity` before it was moved) can stay a plain parameter to phase two — moving everything into the intermediate structure is a preference, not a requirement.
- It's reasonable to extract the first phase into a small transformer object instead of a plain function, if that fits the surrounding code's style better.
