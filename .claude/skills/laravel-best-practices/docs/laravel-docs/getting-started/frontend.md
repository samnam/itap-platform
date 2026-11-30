# Frontend

Source: https://laravel.com/docs/master/frontend

## When to use

Choose how the UI is built: Blade, Livewire + Alpine, or React/Svelte/Vue with Inertia. Also use this for the default Vite asset pipeline.

## Core API / commands / config

Laravel is a backend framework (routing, validation, cache, queues, files). Frontend is one of two paths: PHP (Blade / Livewire) or JS (Inertia + React, Svelte, or Vue).

| Piece | Role |
| --- | --- |
| Views + Blade | Server-rendered HTML; `@foreach`, `{{ $user->name }}` |
| Livewire | PHP components with `wire:click` and Blade state |
| Alpine.js | Small JS on Livewire/Blade pages (dialogs, etc.) |
| Inertia | SPA-like pages using Laravel routes/controllers |
| `Inertia::render('users/show', [...])` | Return an Inertia page + props |
| `resources/js/pages` | Inertia page components |
| Vite | Default bundler; HMR in dev |
| `vite.config.js` | Laravel Vite plugin in new apps and starter kits |
| Starter kits | Auth + Tailwind + Vite for Livewire or Inertia |

No extra Artisan commands on this page. Asset compile details: [Vite](https://laravel.com/docs/master/vite). Kits: [Starter kits](https://laravel.com/docs/master/starter-kits). Livewire: https://livewire.laravel.com/docs. Inertia SSR: https://inertiajs.com/server-side-rendering. Cloud and Forge can keep the Inertia SSR process running.

## Usage (compressed)

**PHP + Blade.** Controllers pass data to views. Forms post to the server and the browser gets a new HTML document. Fine for many apps. Blade replaces raw `<?php echo` with `{{ }}` and `@foreach`.

**Livewire.** Each component is a PHP class (or anonymous class) plus a Blade template. Public properties are state. Methods are actions. `wire:click="increment"` calls PHP without writing a REST API. Pair with Alpine for tiny client-only bits.

**Inertia (React / Svelte / Vue).** Keep Laravel routes, controllers, auth, and one repo. Controllers return `Inertia::render` instead of Blade. The page name maps to a component under `resources/js/pages`. Array data becomes JS props. Avoids a split Next/Nuxt repo and the usual client-routing + hydration + auth glue.

**Assets.** Blade/Livewire still bundle CSS. Inertia also bundles JS components. New apps ship `vite.config.js` with the Laravel Vite plugin. Fastest start: official starter kits (auth + Tailwind + Vite).

## Tips and tricks

- New to Laravel: learn views and Blade first, then Livewire.
- Prefer Livewire if the team is PHP-first and does not want a JS SPA.
- Prefer Inertia if you want React/Svelte/Vue packages and Laravel routing.
- Use Alpine with Livewire instead of a full SPA for small interactivity.
- Use a starter kit instead of wiring Inertia + auth + Tailwind by hand.
- Inertia SSR is supported; Cloud/Forge make the SSR process easy to keep up.

## Pitfalls

- Pairing Laravel with Next/Nuxt without Inertia means two repos and custom auth/hydration.
- Returning Blade from a controller when the rest of the app is Inertia (or the reverse) splits the UI model.
- Skipping Vite in production leaves unbundled CSS/JS.
- Livewire is not a drop-in React; it is PHP components with HTML attributes.
- Inertia page names must match files under `resources/js/pages` (typical kit layout).

## Short examples

```blade
<div>
    @foreach ($users as $user)
        Hello, {{ $user->name }} <br />
    @endforeach
</div>
```

```php
use Livewire\Component;

new class extends Component
{
    public $count = 0;

    public function increment()
    {
        $this->count++;
    }
};
?>

<div>
    <button wire:click="increment">+</button>
    <h1>{{ $count }}</h1>
</div>
```

```php
use Inertia\Inertia;
use Inertia\Response;

public function show(string $id): Response
{
    return Inertia::render('users/show', [
        'user' => User::findOrFail($id),
    ]);
}
```

```jsx
import Layout from '@/layouts/authenticated';
import { Head } from '@inertiajs/react';

export default function Show({ user }) {
    return (
        <Layout>
            <Head title="Welcome" />
            <h1>Welcome</h1>
            <p>Hello {user.name}, welcome to Inertia.</p>
        </Layout>
    );
}
```
