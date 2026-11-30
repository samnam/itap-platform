# Context

Source: [laravel.com/docs/master/context](https://laravel.com/docs/master/context) · [raw context.md](https://raw.githubusercontent.com/laravel/docs/master/context.md)

## When to use

Capture request-scoped metadata (URL, trace ID) that is appended to logs and hydrated onto queued jobs so you can follow a flow across HTTP → queue. Hidden context is not logged.

## Core API

| Method | Role |
| --- | --- |
| `add` / `addIf` / `when` | Set keys (add overwrites; addIf does not) |
| `increment` / `decrement` | Numeric keys |
| `get` / `only` / `except` / `all` / `pull` | Read |
| `has` / `missing` | Presence (`has` is true even if value is `null`) |
| `forget` | Remove keys |
| `push` / `pop` / `stackContains` | Ordered stacks |
| `remember` / `rememberHidden` | Get or compute into context |
| `scope(fn, data:, hidden:)` | Temporary overlay; restored after the closure |
| `addHidden` / `getHidden` / … | Parallel hidden API (`*Hidden` methods) |
| `dehydrating` / `hydrated` | Mutate the repository when jobs are serialized / restored |

## Usage

Middleware:

```php
Context::add('url', $request->url());
Context::add('trace_id', Str::uuid()->toString());
```

Logs then include that metadata next to the log context:

```text
User authenticated. {"auth_id":27} {"url":"...","trace_id":"..."}
```

Jobs dispatched after `add` receive the same context when they run. Conditional / scoped:

```php
Context::addIf('key', 'second');
Context::when(
    Auth::user()->isAdmin(),
    fn ($context) => $context->add('permissions', Auth::user()->permissions),
    fn ($context) => $context->add('permissions', []),
);
Context::scope(function () { /* ... */ }, data: ['user_name' => 'taylor'], hidden: ['user_id' => 987]);
```

Stacks:

```php
Context::push('breadcrumbs', 'first_value', 'second_value');
Context::stackContains('breadcrumbs', fn ($value) => Str::startsWith($value, 'query_'));
```

Hydration (in `AppServiceProvider::boot`) — mutate the **repository argument**, not the facade:

```php
Context::dehydrating(function (Repository $context) {
    $context->addHidden('locale', Config::get('app.locale'));
});
Context::hydrated(function (Repository $context) {
    if ($context->hasHidden('locale')) {
        Config::set('app.locale', $context->getHidden('locale'));
    }
});
```

## Tips and tricks

- Hidden data is for secrets/locale/user IDs you need on the job but not in logs.
- `remember` is request-local memoization, not the cache store.
- Push query `[time, sql]` tuples from `DB::listen` for breadcrumbs.

## Pitfalls

- Object mutations inside `scope` leak outside the scope.
- Using the `Context` facade inside `dehydrating`/`hydrated` changes the **current** process context. Only edit the given `Repository`.
- `has('key')` is true for `null`.
- Hidden keys are invisible to `get` / `all` / logs.

## Short examples

```php
Context::add(['first_key' => 'value', 'second_key' => 'value']);
Context::addHidden('key', 'value'); // getHidden works; get returns null
Context::increment('records_added', 5);
$value = Context::pull('key');
```
