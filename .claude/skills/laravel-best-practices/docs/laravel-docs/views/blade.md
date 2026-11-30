# Blade Templates

Source: [laravel.com/docs/master/blade](https://laravel.com/docs/master/blade) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/blade.md) · Context7 `/websites/laravel_master`

## When to use

Blade is Laravel’s templating engine (`.blade.php` in `resources/views`). Templates compile to cached PHP. Use it for HTML, layouts, components, forms, and passing data into JS. For reactive UIs without a JS SPA, the Blade page points to [Livewire](https://livewire.laravel.com). Asset tags (`@vite`) live on the [Vite](vite.md) page.

## Core API

| API | Role |
| --- | --- |
| `{{ $var }}` / `{!! $html !!}` | Echo (escaped via `htmlspecialchars`) / unescaped |
| `{{ Js::from($array) }}` | Documented JSON for JS (`Illuminate\Support\Js::from`; same args as `json_encode`, HTML-safe, emits `JSON.parse(...)`) |
| `@csrf` / `@method('PUT')` | Hidden CSRF token / spoofed verb on forms |
| `@error('title')` … `$message` | Validation error for an attribute (optional error bag) |
| `php artisan make:component Alert` | Class-based component: `app/View/Components` + `resources/views/components` |
| `make:component Alert --inline` / `--view` | Inline class view / anonymous view-only component |
| `<x-alert/>`, `<x-inputs.button/>` | Render by kebab name; `.` for nested dirs |
| `<x-slot:title>` / `{{ $slot }}` | Named slot / default slot |
| `@props(['type' => 'info'])` | Anonymous component: data vs `$attributes` bag |
| `$attributes->merge([...])` / `->class([...])` | Merge HTML attributes / conditional classes |
| `@extends` / `@section` / `@yield` / `@parent` | Template inheritance layouts (older style) |
| `@push` / `@stack` / `@once` / `@pushOnce` | Named stacks (scripts in layout `<head>`) |
| `Blade::render($string, $data)` | Compile an inline Blade string |
| `view(...)->fragment('name')` | Return only an `@fragment` region (Turbo/htmx) |

Master Blade documents **`Js::from`**, not an `@json` directive. Prefer `{{ Js::from($array) }}` (or `Illuminate\Support\Js::from`) for JSON in templates.

## Usage

**Echo and JSON.** `{{ }}` is XSS-safe. `{!! !!}` is raw — do not use with user input. For JS data, do not hand-roll `json_encode` in the template:

```blade
<script>
    var app = {{ Js::from($array) }};
</script>
```

Pass **existing variables** only; Blade uses regex and complex expressions can fail. Prefix JS `{{ }}` with `@` or wrap a region in `@verbatim`. Escape a directive with `@@if()`.

**Forms.** Every HTML form that POSTs should include `@csrf` so CSRF middleware can validate. Spoof `PUT`/`PATCH`/`DELETE` with `@method('PUT')`.

**Class-based components.** `make:component Alert` auto-discovers `app/View/Components` and `resources/views/components`. Public constructor props are view variables. HTML: kebab-case attributes; PHP: camelCase (`alert-type` → `$alertType`). Bind PHP with `:` (`:message="$message"`). Extra HTML lands in `$attributes`. `shouldRender(): bool` can skip rendering.

**Anonymous components.** One Blade file, no class: `resources/views/components/alert.blade.php` → `<x-alert/>`. `make:component forms.input --view`. Declare data with `@props`; everything else is the attribute bag.

**Slots.** Default content is `$slot`. Named: `<x-slot:title>…</x-slot>`. `$slot->isEmpty()` / `hasActualContent()`. Slot attributes: `$heading->attributes`. Layouts: wrap pages in `<x-layout>{{ $slot }}</x-layout>` (preferred over `@extends` in current docs).

## Tips and tricks

- Short attrs: `<x-profile :$userId :$name />`. Alpine/JS colon attrs: `::class`.
- `$attributes->class(['p-4', 'bg-red' => $hasError])->merge(['type' => 'button'])`. Non-`class` merge values are defaults and are **overwritten**, not concatenated.
- Index components: `Card/Card.php` or `accordion/accordion.blade.php` renders as `<x-card>` / `<x-accordion>`.
- `<x-dynamic-component :component="$name" />` when the tag is runtime-chosen.
- `@include` inherits parent data; `@includeIsolated` does not. `@each` also does **not** inherit parent variables.
- `@aware(['color'])` reads parent props **only if the parent received them as HTML attributes** (not `@props` defaults).
- `@class` / `@style`, `@checked`, `@selected`, `@disabled`, `@auth` / `@guest`, `@session`, `@context`, `$loop` (`first`, `last`, `parent`, …).
- Container deps: list them **before** data args on the component constructor.

## Pitfalls

- `{!! $userInput !!}` is an XSS hole; keep user data in `{{ }}`.
- `Js::from` is for existing variables, not complex Blade expressions.
- Directives like `@env` **inside component tags** are not supported.
- Do not name public component props/methods `data`, `render`, `resolve`, `resolveView`, `shouldRender`, `view`, `withAttributes`, `withName`.
- If `render()` returns a closure, **never** interpolate `$data['attributes']` into the Blade string (RCE risk); echo `{{ $attributes }}` in the template.
- `@include` of a missing view throws; use `@includeIf` / `@includeFirst`. Avoid `__DIR__` / `__FILE__` in Blade (they point at compiled cache).
- `@aware` cannot see parent `@props` defaults that were not passed in HTML.

## Short examples

```blade
<form method="POST" action="/profile">
    @csrf
    @method('PUT')
    <input name="title" class="@error('title') is-invalid @enderror">
    @error('title') <div>{{ $message }}</div> @enderror
</form>

{{-- class-based: php artisan make:component Alert --}}
<x-alert type="error" :message="$message" class="mb-4">
    <x-slot:title>Server Error</x-slot>
    <strong>Whoops!</strong> Something went wrong!
</x-alert>

{{-- anonymous: resources/views/components/alert.blade.php --}}
@props(['type' => 'info', 'message'])
<div {{ $attributes->merge(['class' => 'alert alert-'.$type]) }}>
    {{ $message }}{{ $slot }}
</div>
```

```php
class Alert extends \Illuminate\View\Component
{
    public function __construct(public string $type, public string $message) {}
    public function render(): \Illuminate\View\View
    {
        return view('components.alert');
    }
}
```
