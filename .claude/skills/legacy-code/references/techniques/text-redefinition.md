# Text Redefinition

**Purpose:** in interpreted languages that let you reopen a class definition at runtime, redefine a method directly in test code — no subclass, no fake object, just a later definition replacing the earlier one
**Enables:** both
**Safety:** entirely faith-based — there is no compiler in this loop at all; a misspelled method name creates a harmless dead definition instead of an error

## Use when
- Ruby (or a similarly dynamic language) and the dependency is small enough that reopening the class beats building a fake object.

## Steps
1. Identify the class and method you want to replace.
2. Require/import the module under test in your test file.
3. Reopen the class and provide an alternative definition of the method, before your tests run.

## Example sketch
```ruby
# wallet.rb
class Wallet
  def notify_bank(amount); ...; end
  def deposit(amount); @balance += amount; notify_bank(amount); end
end

# wallet_test.rb
require "wallet"
class Wallet
  def notify_bank(amount); end   # redefined: no-op for tests
end
```

## Pitfalls
- The redefinition is global and persists for the rest of the process — a later test file that expects the real method can silently get the stub instead.
- No compiler safety net whatsoever; this relies entirely on naming discipline and test-file ordering.

## Modern notes
- This is exactly Python monkeypatching or `jest.spyOn` — but prefer the modern equivalents with built-in teardown: pytest's `monkeypatch` fixture auto-reverts after each test, closing the "leaks past test end" pitfall that plain Ruby reopening has.
- C/C++ can do the equivalent via the preprocessor — see the preprocessing-seam approach in `references/core-concepts.md`.

## Related
`references/techniques/link-substitution.md`, `references/techniques/subclass-and-override-method.md`

Deep dive: D:\Code\pdf_work\output\working_effectively_with_legacy_code\25_chapter_25_dependency_breaking_techniques\chapter.md (section "Text Redefinition")
