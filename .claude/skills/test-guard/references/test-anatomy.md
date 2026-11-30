# Test anatomy: structure, naming, fixtures, parameterization

Mechanical rules for physically writing a test. Apply while typing.

## Contents

- 1. AAA / Given-When-Then
- 2. Structural rules, and the failure each prevents
- 3. Name the SUT `sut`
- 4. Test naming
- 5. Fixture reuse
- 6. Parameterized / table-driven tests
- 7. Assertion style

## 1. AAA / Given-When-Then

| Section | You do |
|---|---|
| **Arrange** / Given | bring SUT + collaborators to the starting state: construction, stubs, seed data |
| **Act** / When | invoke the behavior, capture the result — one call |
| **Assert** / Then | verify the outcome: return value, final state, or calls made on collaborators |

**Same shape, pick by audience.** Given-When-Then wording only when non-programmers read the specs; otherwise AAA, which is shorter. Never mix both vocabularies in one suite → section boundaries stop meaning the same thing everywhere.

**Separate sections with blank lines, not comments.** Add `// Arrange` / `// Act` / `// Assert` only when arrange itself needs internal blank lines (common in integration tests) → otherwise a sub-group is indistinguishable from a section break.

**In TDD write the assert first**, then arrange — you know the expectation before the setup. Writing tests after the code: arrange first.

## 2. Structural rules, and the failure each prevents

**One arrange, one act, one assert section per test.** Acts separated by asserts = several tests glued together, verifying multiple units of behavior. → Split, one test per action. *Exception:* an integration test may chain acts when the dependency is slow, rate-limited, or hard to bring to a desired state and each act naturally arranges the next. Never in a unit test, nor in a fast integration test; multi-act tests are almost always end-to-end tests.

**No `if`, `switch`, ternary, or branching loop in a test — ever.** A branch means the test covers more than one scenario, so no single run proves anything specific, and a conditional assertion passes silently when the condition itself is wrong. → One test per branch, or parameterize (§6). **No integration-test exception here.**

**Arrange is the largest section**, roughly ≤ act + assert combined. Past that, extract into private factory helpers (§5) → otherwise setup noise buries the one value that matters.

**An act section longer than one line is a design smell, not a test smell.** Two calls to complete one operation means a caller can make the first and forget the second, leaving the SUT in an invalid state — an **invariant violation**, i.e. broken encapsulation in the public API. → Fix the production API so the operation is one call; never hide the second call in a test helper. Relax only for utility code with no invariants to protect, and integration tests whose act is a genuine multi-step workflow.

**Assertion count: no single-assert dogma.** One unit of *behavior* can have several observable outcomes (return value **and** collaborator state) — assert them together. But an assert walking field after field of one returned object signals **missing value-object equality** in production code (fix: `references/styles-and-architecture.md`).

**Teardown: rare in unit tests, normal in integration tests.** Unit tests touch no out-of-process dependency, so they leave nothing to dispose — teardown in a unit test signals a hidden shared dependency. Integration tests need it to release resources (connections, files, open transactions); put that in a disposal hook on a shared base class. Data is different: it is deleted at the start of each test, never in teardown → `references/integration-and-database.md`.

## 3. Name the SUT `sut`

One fixed identifier for the system under test, everywhere: `final sut = OrderProcessor(inventory: inventory, clock: clock);`. There is exactly one entry point per test; collaborators keep their domain names. Without the convention, a reader with five locals in scope must reverse-engineer which object is under test.

## 4. Test naming

- **Describe the behavior in plain language** to someone who knows the domain but not the code.
- **Do not put the method name in the test name.** Renaming `isValid` → `isAcceptable` must not force a test rename → that coupling produces false positives during refactoring (`references/four-pillars.md`).
- **No rigid templates** (`Method_Condition_Result`): they can't hold a real behavior description and push you toward implementation vocabulary.
- **Underscores** between words, or the project convention — Dart/JS string names read fine as sentences.
- **"should be" is weak** — a test states a fact, not a wish. Present indicative. Articles are fine; readability beats terseness.
- `<ClassName>Tests` names an entry point, not a scope limit.

```
isDeliveryValid_InvalidDate_ReturnsFalse                // template, implementation-flavored
delivery_with_invalid_date_should_be_considered_invalid // plain English, vague + wordy
delivery_with_past_date_should_be_invalid               // specific about the condition
delivery_with_past_date_is_invalid                      // fact, not a wish
delivery_with_a_past_date_is_invalid                    // final
```

**One exception:** utility code with no domain meaning (parsers, formatters, string helpers). There the method name *is* the domain — `trims_trailing_slash` is fine.

## 5. Fixture reuse

**Never initialize fixtures in the constructor / `setUp` / `beforeEach` of a unit test class.** Two failures: (a) **coupling** — changing a seed value for one test silently changes every test in the class, and modifying one test must never affect another; (b) **readability** — the reader must look elsewhere to know what state the SUT started in. Even a bare `sut = Calculator()` in `setUp` costs you: nobody can tell whether something *else* is configured there too.

**Use private factory helpers with sensible defaults and explicit overrides, in the test class.**

```dart
Store _storeWith(Product product, int quantity) =>
    Store()..addInventory(product, quantity);

test('purchase succeeds when there is enough inventory', () {
  final store = _storeWith(Product.shampoo, 10);
  final sut = Customer();

  final succeeded = sut.purchase(store, Product.shampoo, 5);

  expect(succeeded, isTrue);
  expect(store.inventoryOf(Product.shampoo), 5);
});
```

The call site still states the values that matter (`10` units), so the test stays self-contained *and* short. Keep helpers private and local; promote to a shared builder only when a **third** test needs them (rule of three).

**Legitimate shared setup: expensive out-of-process resources in integration tests** — DB connection, container, HTTP test server used by all or nearly all tests. Put it in a base class / session-scoped fixture, never in individual test classes.

| Framework | Per-test hook (avoid in unit tests) | Shared expensive resource | Parameterization |
|---|---|---|---|
| Dart / `flutter_test` | `setUp` | `setUpAll` + `tearDownAll` | loop over a typed `const` list of cases |
| pytest | function-scoped fixture | `scope="session"` fixture | `@pytest.mark.parametrize` (`ids=` for names) |
| jest / vitest | `beforeEach` | `beforeAll` in a setup file | `test.each` |
| PHPUnit | `setUp()` | `setUpBeforeClass()` / base case | `#[DataProvider]` returning named arrays |

## 6. Parameterized / table-driven tests

**Combine facts into one parameterized test when cases differ only by input value and the name stays truthful.**

```typescript
const invalidOffsets: readonly number[] = [-1, 0, 1];

test.each(invalidOffsets)('a delivery %i days from now is invalid', (daysFromNow) => { ... });
```

**Split when the parameters stop being self-explanatory.** Adding an `expected: boolean` column forces the reader to decode which row means what, and the test name goes generic ("can detect an invalid date") → the behavior description is lost.

Rule of thumb: **keep positive and negative cases in one parameterized test only when the input alone makes the case obvious.** Otherwise extract the positive case into its own named test (`the_soonest_delivery_date_is_two_days_from_now`) — that name carries the real domain knowledge — and leave the negatives as a table with the expectation column dropped. If the behavior is genuinely complex, don't parameterize at all: one named test per case.

Inline case data is often evaluated statically (attributes/decorators), so computed values (`now + 1 day`) fail → build cases in a function or typed list instead.

## 7. Assertion style

**The assert line must read as an English statement of the expectation, not a call to a comparison utility.** Subject → action → object: `result.should().be(30)` or `expect(result, equals(30))` beats `assertEqual(30, result)`, where argument order alone tells you which side is expected. Use your stack's matcher API (Dart matchers, jest `expect`, pytest bare `assert`, PHPUnit/Pest expectations) and its typed helpers for collections, dates, and exceptions → a hand-rolled membership loop hides the failing element from the failure output.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\05_ch03_the_anatomy_of_a_unit_test\chapter.md
