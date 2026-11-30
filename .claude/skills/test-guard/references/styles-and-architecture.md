# Styles of Unit Testing — what should the assertion look at?

Every test asserts against one of three things. Pick the style **before** writing the
arrange block; it sets the test's ceiling on `references/four-pillars.md`.

## Contents

- The three styles
- The ranking
- Fixing the fat assert section (state-based)
- Mathematical functions — the enabling condition
- Functional architecture
- The refactoring recipe — mock-heavy → output-based
- When NOT to do this

## The three styles

**Output-based** — feed input, assert the return value. Requires no side effects, no ambient
state reads.

```dart
double discountFor(List<Product> products) => math.min(products.length * 0.01, 0.20);
expect(discountFor([Product('soap'), Product('shampoo')]), 0.02);
```

**State-based** — run the operation, assert the resulting state of the SUT, a collaborator,
or an out-of-process dependency.

```dart
order.add(Product('soap'));
expect(order.products, [Product('soap')]);
```

**Communication-based** — assert that the SUT talked to a collaborator.

```typescript
new Registration(gateway).register("user@example.com");
verify(gateway.sendWelcome("user@example.com")).once();   // how, not what
```

Style is a property of the assertion, not the framework — `mocktail`, jest/vitest `vi.fn()`,
`unittest.mock`, PHPUnit `createMock` all support all three.

## The ranking

Protection and speed do **not** depend on style — they follow from how much code runs. Two
pillars separate the styles:

| | Output-based | State-based | Communication-based |
|---|---|---|---|
| Resistance to refactoring | **High** — nothing to couple to but the result | Medium — may couple to state that is an implementation detail | Medium/low — couples to collaborator interactions |
| Maintainability | **High** — one input line, one assert | Medium — assert grows with the state | Low — doubles, setups, mock chains |
| Diligence to stay non-brittle | Low | Medium | High |

The deciding argument: an output-based test has **no other surface to grab** — no internal
state, no collaborator in scope, so it can only couple to an implementation detail if the
method under test *is* one. Communication-based tests add two failure modes of their own:
**shallow tests** (everything mocked → protection ≈ 0) and **mock chains**.

**Rule: prefer output-based. If the operation must mutate, prefer state-based. Use
communication-based only at the system edge, for side effects an external observer can see
(`references/mocks.md`).**

## Fixing the fat assert section (state-based)

Trigger: an assert block picking one object apart field by field.

```dart
expect(article.comments.length, 1);      // four assertions describing ONE value
expect(article.comments[0].text, text);  // ...author, ...createdAt
```

Fixes, preferred first:

1. **Make the type a value type in production code** — structural equality on the type
   itself, not a bespoke test helper → `expect(article.comments, [Comment(text, author, now)]);`
   Dart `==`/`hashCode`, `Equatable`, `freezed`; Python `@dataclass(frozen=True)`/`__eq__`;
   TS structural compare via `toEqual`; PHP `equals()`.
2. **Custom assertion helper** — only when the same shape recurs in ≥3 tests.

**Corollary:** if a type is conceptually a value, making it one is a production improvement
that shrinks the tests as a side effect. If it is *not* a value, adding equality members just
to shorten a test is code pollution (`references/anti-patterns.md`) → use the helper.

## Mathematical functions — the enabling condition

Same inputs → same outputs, with **no hidden inputs and no hidden outputs**.

- **Hidden outputs = side effects** — mutating instance/global state, writing a file, sending
  a request. Thrown exceptions count: an exit path the signature never declared.
- **Hidden inputs = mutable global or ambient state** — `DateTime.now()`, randomness, env
  vars, a mutable field, a DB read, a singleton.

**Signature-honesty test:** from the name, parameters and return type alone, can you state
everything the call does and depends on? If not, it is not a mathematical function →
output-based testing stays unavailable until you change the code.

Immutable constructor-injected config is **not** hidden — a value, visible in the constructor
signature. An injected `Database` or `Clock` **is** — a collaborator, proxy to data not yet
in memory. **The core takes the product of a collaborator's work (a value), never the
collaborator.**

## Functional architecture

Functional core / mutable shell is the Humble Object pattern at architecture scale
(`references/what-to-test.md`).

**Functional vs hexagonal** — same goal, different strictness. Hexagonal lets the domain
mutate *its own* state provided nothing crosses the layer boundary; functional forbids side
effects in the core entirely. Functional architecture is hexagonal taken to the extreme.

## The refactoring recipe — mock-heavy → output-based

Trigger: a class with an injected collaborator every test must mock, asserting via `verify`.

1. **Stop fetching, start receiving.** Drop the collaborator from the constructor; add a
   parameter carrying the data the method used to fetch. Keep that type close to what the
   platform API returns — parsing belongs in the core.
2. **Stop performing, start describing.** Replace each write/send/persist with a `return` of
   a value describing the intended change. Several changes → a list. Errors → returned in
   the result, not thrown.
3. **Add a thin shell** that reads, calls the core, applies the description.
4. **Add an entry-point service** wiring shell → core → shell.

```dart
// BEFORE — collaborator injected; every test must mock it
class VisitLog {
  VisitLog(this._storage, this._dir, this._maxPerFile);
  void record(String visitor, DateTime at) {
    final files = _storage.list(_dir);   // hidden input
    _storage.write(path, content);       // hidden output
  }
}
// AFTER — core: values in, decision out
class VisitLog {
  VisitLog(this._maxPerFile);            // a value, not a collaborator
  LogWrite record(List<LogFile> files, String visitor, DateTime at);
}
// AFTER — shell: list(dir) → core → write(dir, result). No business branch anywhere in it.
```

| Step | Effect on tests |
|---|---|
| 1 | Stub setups for reads vanish; arrange becomes plain literals |
| 2 | `verify(...)` becomes `expect(result, ...)` → output-based, no mocks |
| 3–4 | A small number of integration tests cover the shell and the wiring only |

Make the returned decision (`LogWrite`) a value type so the assertion is one line.

## When NOT to do this

| Situation | What breaks | Do instead |
|---|---|---|
| Decision needs data knowable only *after* an earlier decision (query the DB on an intermediate result) | Inputs cannot be gathered up front | Load eagerly (unneeded query, separation intact) **or** expose an `isXRequired(...)` predicate the shell calls first (saves the query, concedes a sliver of separation). Never inject the DB into the core. |
| Loading everything up front is prohibitively expensive | Read-decide-act multiplies I/O | Keep the traditional design; test state-based |
| Simple or low-value code | Core/shell split inflates the codebase with no payoff | Skip it |
| Hot path, large object graphs | Immutability copies instead of mutating → allocation and GC cost | Mutate locally, contain the mutation |

Test speed does not suffer either way; production performance and codebase size pay.

**Criterion:** apply functional architecture selectively, where domain complexity and
business importance justify the up-front cost; accept state-based testing elsewhere. The
realistic end state in an OOP codebase is mostly output-based and state-based tests with a
few communication-based ones at the edge — convert as many as *reasonably* possible, not
all. Which code deserves the effort: `references/what-to-test.md`.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\09_ch06_styles_of_unit_testing\chapter.md
