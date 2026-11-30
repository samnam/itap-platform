# Strings

Source: https://laravel.com/docs/master/strings

Raw: https://raw.githubusercontent.com/laravel/docs/master/strings.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

Full method catalog: [Strings](https://laravel.com/docs/master/strings#strings) and [Fluent strings](https://laravel.com/docs/master/strings#fluent-strings). Static `Str::foo($s)` and fluent `str($s)->foo()` / `Str::of($s)->foo()` cover the same operations.

## When to use

- Slugs, case, UUID/ULID, passwords, contains/startsWith.
- Chain transforms with `Stringable`.
- `__` / `trans` / `trans_choice` (see [localization.md](localization.md)).
- Embeddings: `Str::of($text)->toEmbeddings()` is documented on [search.md](search.md).

## Core API

Entry points: `Illuminate\Support\Str`, helper `str()`, `Str::of()`. `str()` with no args returns the `Str` class (`str()->snake('FooBar')`).

### Case / slug / excerpt

| Method | Daily use |
| --- | --- |
| `slug` / `snake` / `camel` / `kebab` / `studly` / `headline` / `title` | Identifiers and titles |
| `lower` / `upper` / `ucfirst` / `lcfirst` / `squish` / `trim` | Normalize |
| `limit` / `words` / `excerpt` | Truncate |
| `ascii` / `transliterate` | ASCII fold |

### Inspect / slice

| Method | Daily use |
| --- | --- |
| `contains` / `containsAll` / `doesntContain` | Substring (optional `ignoreCase`) |
| `startsWith` / `endsWith` / `is('foo*')` | Prefix / glob |
| `isJson` / `isUrl` / `isUuid` / `isUlid` / `isAscii` | Shape checks (`isUuid(..., version: 4)`) |
| `before` / `after` / `between` / `chopStart` / `chopEnd` | Slice |
| `length` / `position` / `substr` / `take` | Offsets |
| `match` / `matchAll` / `isMatch` / `replaceMatches` | Regex |

### Replace / generate

| Method | Daily use |
| --- | --- |
| `replace` / `replaceFirst` / `replaceLast` / `replaceStart` / `replaceEnd` / `replaceArray` | Replace |
| `plural` / `singular` | English inflection (`plural($count)`, `prependCount: true`) |
| `random` / `password($length = 32)` | Tokens / passwords (letters, numbers, symbols, spaces) |
| `uuid` / `uuid7` / `orderedUuid` / `ulid` | IDs |
| `mask` | Redact |
| `markdown` / `inlineMarkdown` | CommonMark HTML |
| `e()` | HTML entities (global helper) |
| `class_basename` | Class without namespace |

Fluent extras: `append` / `prepend` / `when` / `whenEmpty` / `pipe` / `explode` / `scan` / `toHtmlString` / `toUri` / `encrypt` / `decrypt` / `hash`.

## Usage

```php
use Illuminate\Support\Str;

Str::slug('Laravel 5 Framework', '-'); // laravel-5-framework
str('Taylor')->append(' Otwell');
Str::of('foo_bar')->camel(); // fooBar

Str::password();       // 32 chars
Str::password(12);
Str::isUuid('a0a2a2d2-0b87-4a18-83f2-2529882be2de', version: 4);

echo trans('messages.welcome');
echo trans_choice('messages.notifications', $unreadCount);
```

Request helper: `$request->string('name')->trim()`.

```php
Str::of('This is my name')->contains('my'); // true
Str::of('fooBar')->snake();                 // foo_bar
Str::headline('taylor_otwell');             // Taylor Otwell
Str::mask('taylor@example.com', '*', 3);
```

## Tips and tricks

- Prefer fluent `str($input)->trim()->lower()->slug()` in controllers.
- `Str::is('foo*', 'foobar')` for simple glob checks.
- `orderedUuid()` for time-sortable keys.
- Missing `trans` keys return the key (same as `__`).

## Pitfalls

- **Markdown XSS:** CommonMark allows raw HTML. For user input pass `'html_input' => 'strip'` and `'allow_unsafe_links' => false`, or run an HTML purifier. Applies to `markdown` and `inlineMarkdown`.
- `password()` may include spaces and symbols — may be invalid for some APIs.
- `plural()` follows Laravel’s pluralizer language (see [localization.md](localization.md)); do not assume English after `Pluralizer::useLanguage`.
- `e()` vs Blade `{{ }}` (already escaped) — do not double-escape in Blade; **do** escape in raw Markdown HTML.

## Short examples

```php
Str::of('Inject: <script>alert("Hello XSS!");</script>')->markdown([
    'html_input' => 'strip',
    'allow_unsafe_links' => false,
]);

$hash = Str::of('Laravel')->pipe('md5')->prepend('Checksum: ');
```
