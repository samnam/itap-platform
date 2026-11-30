# Helpers

Source: https://laravel.com/docs/master/helpers

Raw: https://raw.githubusercontent.com/laravel/docs/master/helpers.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

Full catalog: this page is huge. Tables below are daily agent helpers. Complete lists: [Arr](https://laravel.com/docs/master/helpers#arrays-and-objects), [Number](https://laravel.com/docs/master/helpers#numbers), [paths](https://laravel.com/docs/master/helpers#paths), [URLs](https://laravel.com/docs/master/helpers#urls), [miscellaneous](https://laravel.com/docs/master/helpers#miscellaneous), [other utilities](https://laravel.com/docs/master/helpers#other-utilities). String helpers live in [strings.md](strings.md).

## When to use

- Dot-notation access into arrays/objects (`Arr::get`, `data_get`).
- App paths, named routes, abort/redirect/response without facades.
- Read config (not `env()` in app code after `config:cache`).
- One-request memoization (`once`), retries, pipelines, deferred work.

## Core API

### Arrays and nested data

| Helper | Daily use |
| --- | --- |
| `Arr::get` / `Arr::set` / `Arr::has` / `Arr::forget` | Dot-notation get/set |
| `Arr::only` / `Arr::except` / `Arr::pluck` | Subset / column |
| `Arr::wrap` | Wrap non-arrays so you can iterate |
| `Arr::first` / `Arr::last` / `Arr::flatten` / `Arr::dot` / `Arr::undot` | Shape |
| `Arr::query` | `http_build_query`-style |
| `data_get` / `data_set` / `data_fill` / `data_forget` | Nested array **or** object; `*` / `{first}` / `{last}` |
| `head` / `last` | First/last of an array |
| `collect` | `Illuminate\Support\Collection` |

### Paths and URLs

| Helper | Returns |
| --- | --- |
| `app_path` / `base_path` / `config_path` / `database_path` / `lang_path` / `public_path` / `resource_path` / `storage_path` | Absolute paths |
| `route` / `to_route` | Named route URL / redirect |
| `url` / `asset` / `secure_url` / `secure_asset` | App / asset URLs |
| `action` / `to_action` | Controller action URL |
| `uri` | Fluent URI builder |

### Numbers (`Illuminate\Support\Number`)

`format`, `currency`, `percentage`, `fileSize`, `forHumans`, `abbreviate`, `ordinal` / `spell` / `spellOrdinal`, `clamp`, `parseInt` / `parseFloat`, `useLocale` / `withLocale`, `useCurrency` / `withCurrency`.

### Miscellaneous (daily)

| Helper | Daily use |
| --- | --- |
| `config($key, $default)` | Read/set config |
| `env($key, $default)` | `.env` — **config files only** if you cache config |
| `app` / `resolve` / `auth` / `request` / `session` / `cache` | Container / facades as functions |
| `abort` / `abort_if` / `abort_unless` | HTTP exceptions |
| `back` / `redirect` / `response` / `view` | HTTP exits |
| `blank` / `filled` | Empty-ish checks (`''`, `'  '`, `null`, empty collection) |
| `optional` | Null-safe property/method |
| `tap` / `with` / `value` / `when` / `transform` | Tiny control-flow |
| `once($cb)` | Cache callback result for this request |
| `retry($times, $cb, $sleep)` | Retry on exception; array of sleeps allowed |
| `now` / `today` | Carbon (`plus` / `minus` on Laravel’s Carbon) |
| `dispatch` / `dispatch_sync` / `event` / `broadcast` | Jobs / events |
| `old` / `csrf_field` / `csrf_token` / `method_field` | Forms |
| `report` / `rescue` / `throw_if` / `throw_unless` | Errors |
| `dd` / `dump` / `logger` / `info` | Debug |
| `fake()` | Faker singleton (`APP_FAKER_LOCALE`) |
| `bcrypt` / `encrypt` / `decrypt` | Secrets |
| `context` | Request context store |

### Other utilities

`Benchmark::dd` / `Benchmark::value`, `Illuminate\Support\defer` (not Swoole’s `defer`), `Lottery`, `Pipeline`, `Sleep`, `Timebox`, `Uri`.

## Usage

```php
$price = data_get($data, 'products.desk.price', 0);
data_get($rows, '*.name');

echo route('post.show', ['post' => 1, 'search' => 'rocket']);
// extra keys become query string

abort_unless($user->isAdmin(), 403);
```

## Tips and tricks

- Prefer `config('app.name')` in application code. Put `env()` only in `config/*.php`.
- `data_get` works on objects and arrays; `Arr::get` is array-oriented.
- `Arr::wrap(null)` → `[]`. Use before `foreach` on mixed input.
- `once()` is per request (and per object instance when called as a method).
- `blank(false)` and `blank(0)` are **not** blank; empty string/collection/`null` are.
- `when($cond, 'wire:poll')` is meant for Blade attribute snippets.
- Laravel Carbon: `now()->plus(minutes: 5)` / `minus(...)`.

## Pitfalls

- **`env()` after `config:cache`.** `.env` is not loaded. Calls return OS env or `null`. Never call `env()` outside config files in production.
- `defer()` name-clash if Swoole is installed: `use function Illuminate\Support\defer;`.
- `retry` retries on **exceptions**, not on `false` returns.
- `optional(null)->name` returns `null`; it will not throw, so typos hide bugs.
- `fake()` in views is for prototypes, not production content.

## Short examples

```php
return retry(5, fn () => $this->callApi(), 100);

$n = once(fn () => random_int(1, 1000));

[$count, $ms] = Benchmark::value(fn () => User::count());
```
