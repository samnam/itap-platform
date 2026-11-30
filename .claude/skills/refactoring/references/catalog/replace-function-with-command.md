# Replace Function with Command

**Aliases:** formerly Replace Method with Method Object
**Inverse:** Replace Command with Function
**Source:** chapter 11, book images: picture_009

## When
- You need to encapsulate a function into its own object (a "command object") for flexibility a plain function can't offer: undo, staged parameter-building, customization via inheritance/hooks, or breaking down a complex function into separately testable/callable pieces.
- Fowler's honest bias: given the choice between a first-class function and a command, pick the function ~95% of the time — reach for a command only when you specifically need one of these facilities.
- Very common motivation: you want to decompose a long, tangled function with lots of local state, and turning it into a command's fields makes Extract Function on its body far easier (no scope-juggling).

## Mechanics
1. Create an empty class for the function, named after the function.
2. Use Move Function to move the function into that class (keep the original as a forwarding function until at least the end of the refactoring). Name the execute method by language convention, or something generic like `execute`/`call` if there's no convention.
3. Consider making a field for each argument, moving the arguments to the constructor (usually preferred over parameters on execute, since it supports richer lifecycles and mixing commands together later).

## Sketch
![Sketch](../images/replace-function-with-command-sketch.png)

**Image read notes:** `f(■)` with a pink arrow into a box labeled `F` containing `new(■)` and `exec()` — depicting a plain function being wrapped into a class with a constructor that takes the former argument and an execute method that runs the former body.

## Example
Before:

```javascript
function score(candidate, medicalExam, scoringGuide) {
  let result = 0;
  // ...lots of logic...
  return result;
}
```

After (move to class, then move arguments to constructor, then promote locals to fields so nested logic can be Extract Function'd freely):

```javascript
class Scorer {
  constructor(candidate, medicalExam, scoringGuide) {
    this._candidate = candidate;
    this._medicalExam = medicalExam;
    this._scoringGuide = scoringGuide;
  }
  execute() {
    this._result = 0;
    this._healthLevel = 0;
    this.scoreSmoking();
    // ...
    return this._result;
  }
  scoreSmoking() {
    if (this._medicalExam.isSmoker) { this._healthLevel += 10; this._highMedicalRiskFlag = true; }
  }
}
function score(candidate, medicalExam, scoringGuide) {
  return new Scorer(candidate, medicalExam, scoringGuide).execute();
}
```

## Pitfalls
- Keep the original function as a thin forwarding wrapper throughout the migration — don't force every caller to switch to `new Scorer(...).execute()` directly unless that's actually desired.
- In languages with first-class functions (like JavaScript), nested functions/closures are a reasonable alternative to a command for simple decomposition — only reach for the command when you also want testable/debuggable sub-steps or the other command-specific benefits.
