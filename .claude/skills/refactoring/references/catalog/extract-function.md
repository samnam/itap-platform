# Extract Function

**Aliases:** formerly Extract Method
**Inverse:** [Inline Function](inline-function.md)
**Source:** chapter 6, book images: picture_001

## When
- A fragment of code needs effort to figure out what it's doing — extract it into a function named after the *what*, not the *how*.
- A comment on a code fragment is often a hint for the extracted function's name.
- Size doesn't matter: extract even a single line or a single call if a good name adds clarity. If you can't find a name that reveals intent better than the code itself, don't extract.

## Mechanics
1. Create a new function; name it after intent. Nest it inside the source function if the language allows (fewer out-of-scope variables to deal with; `Move Function` later if needed).
2. Copy the extracted code into the new function.
3. Scan the extracted code for variables local to the source function's scope. Pass them as parameters (for read-only use); move a variable's declaration into the extracted code if it's declared outside but only used inside.
4. For a variable assigned inside the extracted code and used after it: if there's only one, treat the extraction as a query and return it. If too many variables need to flow out, abandon extraction — consider `Split Variable` or `Replace Temp with Query` first, then retry.
5. Compile/run static checks once all variables are dealt with.
6. Replace the extracted code in the source function with a call to the target function.
7. Test.
8. Look for duplicate or similar code elsewhere and use `Replace Inline Code with Function Call` to call the new function there too.

## Sketch
![Sketch](../images/extract-function-sketch.png)

**Image read notes:** A block of code lines with a subset (highlighted grey) bracketed off and an arrow pointing to a small oval — the highlighted fragment is lifted out into a new, separately named function.

## Example
Before:

```javascript
function printOwing(invoice) {
  let outstanding = 0;
  console.log("***********************");
  console.log("**** Customer Owes ****");
  console.log("***********************");
  for (const o of invoice.orders) outstanding += o.amount;
  const today = Clock.today;
  invoice.dueDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 30);
  console.log(`name: ${invoice.customer}`);
  console.log(`amount: ${outstanding}`);
  console.log(`due: ${invoice.dueDate.toLocaleDateString()}`);
}
```

After extracting the banner, the outstanding calculation (reassigned local — returned as a query), and the due-date recording:

```javascript
function printOwing(invoice) {
  printBanner();
  const outstanding = calculateOutstanding(invoice);
  recordDueDate(invoice);
  printDetails(invoice, outstanding);
}
function calculateOutstanding(invoice) {
  let result = 0;
  for (const o of invoice.orders) result += o.amount;
  return result;
}
function recordDueDate(invoice) {
  const today = Clock.today;
  invoice.dueDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 30);
}
function printDetails(invoice, outstanding) {
  console.log(`name: ${invoice.customer}`);
  console.log(`amount: ${outstanding}`);
  console.log(`due: ${invoice.dueDate.toLocaleDateString()}`);
}
```

## Pitfalls
- It's fine to extract, find it doesn't help, and inline it back — that's not wasted time if you learned something.
- If more than one variable would need to come back out, don't force a record return; rework the temps with `Split Variable`/`Replace Temp with Query` first.
- If you plan to `Move Function` the extracted piece elsewhere, extract to at least sibling level (not deeply nested) so you can immediately judge whether the extraction makes sense.
