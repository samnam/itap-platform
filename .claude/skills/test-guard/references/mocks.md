# Mocks

Over-mocking is the fastest route to a worthless suite: every test passes, every refactoring
breaks them, no bug is ever caught. This is the decision procedure for when a double is legitimate.

## Contents

- 1. Before you add a mock — run this list top to bottom
- 2. Taxonomy — two types, not five
- 3. Observable behavior vs implementation details
- 4. Hexagonal architecture: intra-system vs inter-system — the central rule
- 5. Best practices, with the reason for each
- 6. Application-owned database and loggers
- 7. Tooling per ecosystem

## 1. Before you add a mock — run this list top to bottom

1. **Is this call a command (side effect, no meaningful return) or a query (returns data, no
   side effect)?** Query → stub it, never assert on it. Command → continue.
2. **Does the call cross the application boundary?** No (another class in your app) → do not
   mock. Use the real object. Stop.
3. **Is the thing on the other side observable by someone outside your app?** No (application-
   owned database, cache, in-process service) → do not mock. Stop.
4. **Am I in a controller/integration test?** No (domain-model unit test) → do not mock. Move
   the dependency out of the domain model instead. Stop.
5. **Is this the outermost type that actually talks to the outside world?** No → retarget the
   double at that outer type.
6. **Do I own this type?** No (third-party SDK class) → wrap it in your own adapter, mock the
   adapter.
7. Then: assert the expected call **and** assert that nothing else was sent.

If you reach step 7, the mock is justified. If you bailed out earlier and the test is now hard
to write, the design is wrong — fix the design, not the test.

## 2. Taxonomy — two types, not five

Dummy, stub, spy, mock, fake are all **test doubles**. Only one distinction changes what you
write:

| Type | Emulates | Verified? | Substitutes a… |
|---|---|---|---|
| **Mock** (spy = hand-written mock) | outgoing interaction — SUT changes the dependency's state | **yes** | command |
| **Stub** (dummy = trivial stub, fake = stub standing in for something unbuilt) | incoming interaction — SUT reads input data | **never** | query |

**Never assert against a stub.** A call to a stub is not a result, it's a step toward one.
Asserting it is over-specification and welds the test to the current implementation.

Pattern-match signal — always a defect, in any language:

```
repo.findById.returns(user)                     // stub setup
result = sut.buildProfile(userId)
assert(result.displayName == "Ada")             // correct: the end result
verify(repo.findById, calledOnceWith(userId))   // WRONG: over-specification
```

If `findById` had not been called with the right id, the final assertion would already have
failed. The `verify` adds zero detection power and one more way for a harmless refactoring to
turn the suite red. **Delete it.**

**One double can be both.** A double may stub one method and be verified on another (stub
`hasStock()`, verify `reserve()`) — the rule is per *method*, not per object. Call it a mock;
being a mock is the load-bearing fact. Methods doing both (`stack.pop()`) are the ambiguous
cases: split them where you can; otherwise treat the side effect as the command half and verify
only that.

**"Mock" the tool ≠ "mock" the test double.** `Mock<T>`, `mocktail`, `MagicMock`, `jest.fn()`
are *tools* that build both mocks and stubs. Naming a variable `mock` doesn't make it one. Name
for the role: `emailGatewayMock`, `userRepoStub`.

## 3. Observable behavior vs implementation details

A member is **observable behavior** only if it does one of these **and** ties directly to a
client goal:

- exposes an operation (calculation and/or side effect) that helps the client reach a goal
- exposes state that helps the client reach a goal

Everything else is an implementation detail. "Client" is relative: for a domain class it's the
controller; for the controller it's the external caller.

**Leak — the client must run two operations for one goal:**

```
// Client has to know the invariant and enforce it itself
const clean: string = profile.normalizeHandle(input);
profile.handle = clean;
```

**Fixed — one operation, invariant enforced inside (`normalizeHandle` is now private):**

```
profile.handle = input;
```

**Rule of thumb: if one client goal takes more than one call on the object, that object leaks
implementation details.** Same for state — a public `subRenderers` list, a public `_cache`, an
exposed builder step serve no client goal.

**Payoff: a well-encapsulated API makes good tests the path of least resistance.** With details
private, a test has nothing to couple to but observable behavior, so resistance to refactoring
is free. → **when a test is awkward to write, the fix is usually the production API**, not a
mock, a `@visibleForTesting`, or reflection. See `references/anti-patterns.md`.

## 4. Hexagonal architecture: intra-system vs inter-system — the central rule

Your app is a hexagon: a **domain layer** (business logic, no outward dependencies) wrapped by
an **application services / controller layer** (orchestrates the domain and all outside talk).
Other applications are their own hexagons.

| Communication | Nature | Verdict |
|---|---|---|
| **Inter-system** — crosses the app boundary, side effect visible to an external party | part of observable behavior; must survive refactoring for backward compatibility | **mock it** |
| **Intra-system** — class to class inside the app | implementation detail; free to change | **never mock it** |

**Classification procedure:**

1. Name the party on the other side. Is it a separate application with its own deployment cycle
   that you cannot change in lockstep with yours?
2. Can any actor other than your application observe the effect of this call?
3. Both yes → inter-system → mocking preserves a real contract.
4. Either no → intra-system or app-owned → implementation detail; a mock buys nothing and costs
   resistance to refactoring.

| Dependency | Classification | Test double? |
|---|---|---|
| SMTP / email gateway | inter-system, unmanaged | mock |
| Message bus / event stream read by others | inter-system, unmanaged | mock |
| Third-party HTTP API (payments, maps) | inter-system, unmanaged | mock (your adapter) |
| Database your app alone owns | out-of-process but **managed** | real instance, no mock |
| Repository / DAO over that database | intra-system | real object |
| Domain classes calling each other | intra-system | real objects |
| In-process service, validator, mapper | intra-system | real object |
| Cache your app alone reads/writes | managed | real instance or in-memory impl |

Mocking a repository or a domain collaborator is the most common way an agent produces a test
that asserts nothing but its own scaffolding.

## 5. Best practices, with the reason for each

**A mock in a domain unit test proves the domain model holds an out-of-process dependency it
shouldn't.** See `references/what-to-test.md`.

**Verify at the system edge — the outermost type that actually speaks to the outside world.**
Given `Controller → EventDispatcher → MessageBus → BusClient → wire`, mock `BusClient` and
assert the actual payload. Everything between SUT and mock then runs for real → maximum
protection against regressions; and the payload is the only thing the external party sees →
maximum resistance to refactoring. Verifying `messageBus.sendEmailChanged(...)` instead trusts
your own production wrapper to be right. Tests must be an independent checkpoint: keep test
literals separate from production constants (duplicate them if needed) or you get a tautology
test. Exception: when only the *existence and content* of the interaction matters and its exact
format doesn't (logging), one layer in is fine.

**More than one mock per test is fine.** "One mock per test" comes from confusing a unit of
*code* with a unit of *behavior*. The count is dictated by how many unmanaged dependencies the
use case touches — it is not a quality metric.

**Verify the expected call AND the absence of unexpected ones.** Assert exact counts
(`Times.Once`, `toHaveBeenCalledTimes(1)`, `verify(...).called(1)`) plus a
`verifyNoMoreInteractions`-style check. Compatibility runs both ways: a duplicate charge, email,
or bus message is a real production bug a bare "was called" assertion never catches.

**Only mock types you own.** Wrap third-party SDKs in a thin adapter and mock the adapter: you
don't know the library well enough to fake it faithfully, and the adapter strips its quirks,
exposes only what you use, and confines an upgrade's blast radius to one class. Doesn't apply
to in-process libraries (date/time, an ORM over your own database) — don't wrap those.

**Consider a hand-written spy at the edge.** A spy is a mock you wrote yourself: records calls,
exposes named helpers (`bus.shouldHaveSentExactly(1).withEmailChanged(id, email)`). Worth it
when the same edge is asserted across many tests — reusable, near-English assertions and one
place encoding the message format. Spies are test-owned code, which is the point: they stay an
independent checkpoint on the production wrapper. Name them `...Mock` to avoid confusing
colleagues.

## 6. Application-owned database and loggers

Never mock a database only your app uses; support vs diagnostic logging. Rules and mechanics:
`references/integration-and-database.md` §3 and §7.

## 7. Tooling per ecosystem

- **Dart/Flutter** — `mocktail` (no codegen, preferred) or `mockito`; `verify(...).called(1)`, `verifyNoMoreInteractions`.
- **Python** — `unittest.mock` (`MagicMock`, `assert_called_once_with`, `assert_not_called`); `pytest` `monkeypatch` for module-level substitution.
- **TypeScript** — `jest`/`vitest` `jest.fn()`/`vi.fn()`; `toHaveBeenCalledTimes(1)`.
- **PHP** — PHPUnit `createMock` + `->expects($this->once())`, or Mockery `shouldReceive(...)->once()`.

These are all *tools*. Whether the result is a mock or a stub is decided by section 2, not by
the library.

Deep dive: D:\Code\pdf_work\output\unit_testing\book\08_ch05_mocks_and_test_fragility\chapter.md and D:\Code\pdf_work\output\unit_testing\book\13_ch09_mocking_best_practices\chapter.md
