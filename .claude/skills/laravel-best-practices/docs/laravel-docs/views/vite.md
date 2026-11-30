# Asset Bundling (Vite)

Source: [laravel.com/docs/master/vite](https://laravel.com/docs/master/vite) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/vite.md) · Context7 `/websites/laravel_master`

## When to use

Vite bundles CSS and JS for Laravel. The official `laravel-vite-plugin` plus the `@vite` Blade directive load assets in development (HMR) and production (versioned build). Fresh apps and starter kits already ship `package.json` and `vite.config.js`. Node **16+** and NPM are required.

## Core API

| API | Role |
| --- | --- |
| `npm install` | Install frontend deps from the app `package.json` |
| `laravel([...entrypoints])` in `vite.config.js` | Laravel Vite plugin; entries may be JS, CSS, TS, JSX, Sass |
| `@vite(['resources/css/app.css', 'resources/js/app.js'])` | Blade: load entries; detects the dev server and injects the Vite client (HMR). In build mode, loads compiled versioned assets (and imported CSS) |
| `@vite('resources/js/app.js')` | One entry when CSS is imported from JS |
| `@vite($entry, 'vendor/courier/build')` | Optional build path relative to `public` |
| `@viteReactRefresh` | Required **before** `@vite` when using React |
| `npm run dev` / `npm run build` | Dev server (HMR) / production bundle |
| `composer run dev` | Documented Tailwind workflow: Laravel + Vite together |
| `refresh: true` | Full page reload when Blade/Livewire/routes/lang change |
| `ssr: 'resources/js/ssr.js'` | SSR entry for the Laravel plugin |
| `Vite::asset('resources/images/logo.png')` | Versioned URL for static assets imported via `import.meta.glob` |
| `Vite::content('resources/css/app.css')` | Inline raw asset content (e.g. PDF HTML) |
| `$this->withoutVite()` | Mock Vite in HTTP tests (`TestCase`) |
| `ASSET_URL` | Prefix built asset URLs (CDN) |
| `VITE_*` env vars | Exposed to JS as `import.meta.env.VITE_*` |

## Usage

Default plugin config lists CSS and JS entries. SPAs/Inertia work best **without** a CSS entry: import CSS from `resources/js/app.js` instead.

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel(['resources/css/app.css', 'resources/js/app.js']),
    ],
});
```

```blade
<head>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
```

**Hot reload.** `npm run dev` starts the Vite server; it detects file changes and updates open browsers. `@vite` injects the Vite client for **Hot Module Replacement** on JS/CSS. For Blade apps, set `refresh: true` so saves under `resources/views/**`, `app/View/Components/**`, `app/Livewire/**`, `lang/**`, `resources/lang/**`, and `routes/**` trigger a **full page** refresh (via `vite-plugin-full-reload`). Narrow paths with `refresh: ['resources/views/**']`.

**SSR** is documented: add `resources/js/ssr.js`, pass `ssr` into `laravel({ input, ssr })`, and set `"build": "vite build && vite build --ssr"`. Then `npm run build` and `node bootstrap/ssr/ssr.js`. Inertia: `php artisan inertia:start-ssr`. Starter kits already include Inertia SSR + Vite.

Vue needs `@vitejs/plugin-vue` with `transformAssetUrls: { base: null, includeAbsolute: false }`. React: `@vitejs/plugin-react`, `.jsx`/`.tsx` files, and `@viteReactRefresh` before `@vite`. Svelte: `@sveltejs/vite-plugin-svelte`. Default JS alias: `'@' => '/resources/js'`.

## Tips and tricks

- Herd/Valet **secure** sites: the plugin auto-detects TLS; set `detectTls: 'my-app.test'` if the host ≠ directory name. Other HTTPS stacks: set `server.https` certs or `@vitejs/plugin-basic-ssl`.
- Sail on WSL2: `server.hmr.host: 'localhost'`; if saves do not refresh, Vite `server.watch.usePolling`.
- Blade-only images/fonts: `import.meta.glob(['../images/**', '../fonts/**'])` in the JS entry, then `Vite::asset(...)`.
- Prefetch SPA chunks: `Vite::prefetch(concurrency: 3)` in a provider `boot`.
- CSP: `Vite::useCspNonce()` then `Vite::cspNonce()` on the policy. SRI: `vite-plugin-manifest-sri`. Extra tag attrs: `Vite::useScriptTagAttributes` / `useStyleTagAttributes`.
- Keep `hotFile`, `buildDirectory`, and `build.manifest` in sync between `vite.config.js` and `Vite::useHotFile()->useBuildDirectory()->useManifestFilename()`.
- CORS for the dev server: `localhost`, `*.test`, `*.localhost`, and `APP_URL` are allowed; match `APP_URL` to the origin you visit.

## Pitfalls

- Absolute URLs (`/taylor.png`) are **not** processed or versioned; they must exist in `public`. Relative paths are rewritten. A dedicated CSS entry plus absolute `/...` paths will hit the **Vite** origin in dev, not `public`.
- `ASSET_URL` prefixes rewritten URLs only; absolute URLs stay unprefixed.
- Tests resolve Vite unless you `withoutVite()` or actually run `dev`/`build`.
- `@viteReactRefresh` must run **before** `@vite`.
- `$chunk` / `$manifest` in tag-attribute callbacks are `null` while the dev server is running.
- Some Vite plugins assume `/@plugin` URLs hit Vite; Laravel may need `transformOnServe` to prepend the dev server URL.

## Short examples

```js
laravel({
    input: 'resources/js/app.js',
    ssr: 'resources/js/ssr.js',
    refresh: true,
})
```

```blade
@viteReactRefresh
@vite('resources/js/app.jsx')
<img src="{{ Vite::asset('resources/images/logo.png') }}">
```

```json
"scripts": {
    "dev": "vite",
    "build": "vite build && vite build --ssr"
}
```

```php
$this->withoutVite();
Vite::prefetch(concurrency: 3);
```
