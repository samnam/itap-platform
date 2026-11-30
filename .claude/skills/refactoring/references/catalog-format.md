# Catalog Format (Fowler, ch. 5)

Notes on how the book's catalog entries are built, and how to read/use them.

## The five parts of a refactoring entry

1. **Name** — builds a shared vocabulary. Fowler lists common aliases and former
   names (e.g. Extract Function was "Extract Method") because refactorings get
   renamed as the field's language evolves. Use the official name when talking
   about a refactoring so it's searchable.
2. **Sketch** — a short graphic/code memory-jogger placed right after the name.
   It does **not** explain the refactoring or teach the mechanics — it's only
   there to remind you what a refactoring is once you already know it. If
   you've never done the refactoring before, the sketch alone won't teach it;
   read the example.
3. **Motivation** — why to do the refactoring, and just as important, when
   *not* to. This is the part that helps you decide whether this is the right
   move for the smell in front of you.
4. **Mechanics** — a terse, step-by-step checklist for carrying out the
   refactoring safely. Written to be as small-stepped as possible and to
   double as a checklist of special cases people (including Fowler) tend to
   forget. Mechanics are *one* way that works well most of the time, not the
   only way — expect to adapt them with practice, but keep steps small when
   the situation is tricky.
5. **Examples** — deliberately simple, textbook-style illustrations of the one
   refactoring under discussion, kept self-contained. They usually leave other
   code smells in the result on purpose, because fixing those needs a
   *different* refactoring — the example's only job is to show this one move
   clearly.

## How to use Mechanics vs. Examples

- **Mechanics are the reference you check when you already know the move but
  haven't done it in a while.** They're intentionally terse and assume
  context. Follow them as a checklist, in order, testing where they say test.
- **Examples are what you read the first time you do a refactoring**, or when
  a mechanics step doesn't make sense in isolation. They show the reasoning
  behind each step, including messier real-world variants (e.g. Extract
  Function's examples build up from "no variables out of scope" to
  "reassigning a local variable").
- Don't read examples as production-quality design — they trim away
  distractions on purpose. Applying the same move to real code will need more
  judgment.

## Small-steps philosophy

- Every mechanics step is written to be as small as it reasonably can be.
  Small steps + test after each one is the *safe* way to refactor; it is not
  the only way, but it's the way to fall back to when something is tricky or
  when a larger step just broke a test.
- In practice, take bigger steps when you're confident. The moment a bigger
  step causes a test failure, undo it and redo it as the smaller mechanics
  steps instead of debugging forward.
- The trickier the code (unfamiliar, poorly tested, highly coupled), the
  smaller the steps should be.
- Refactorings are meant to compose. Most catalog examples explicitly leave
  the code imperfect at the end and rely on *other* named refactorings to
  finish the job — that's deliberate, so each entry stays a focused,
  self-contained reference rather than a full worked redesign.
- Not every logical refactoring gets a full entry. Very small/obvious moves
  (e.g. Slide Statements was left out of the first edition), and inverses
  that are rarely used or trivially derived from their pair (e.g. the inverse
  of Encapsulate Variable), may be skipped or given a short entry pointing at
  the related mechanics instead of a full write-up.
