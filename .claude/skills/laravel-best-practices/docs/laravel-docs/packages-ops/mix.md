# Laravel Mix

**Source:** [laravel.com/docs/master/mix](https://laravel.com/docs/master/mix) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/mix.md) · Mix site [laravel-mix.com](https://laravel-mix.com/) (Laravel page is a stub) · Vite: [laravel.com/docs/master/vite](https://laravel.com/docs/master/vite) · Context7 `/websites/laravel_master`

## When to use

**Do not start new apps on Mix.** Official warning: Mix is **legacy and no longer actively maintained**. **Vite is the default** frontend bundler in new Laravel installs.

Use Mix only to keep an existing `webpack.mix.js` app compiling. To switch, follow the [Mix → Vite migration guide](https://github.com/laravel/vite-plugin/blob/main/UPGRADE.md#migrating-from-laravel-mix-to-vite). Full Mix API lives on laravel-mix.com, not in Laravel’s Mix page.

## Mix vs Vite

| | **Vite (default)** | **Mix (legacy)** |
| --- | --- | --- |
| Engine | Vite + `laravel-vite-plugin` | webpack via fluent Mix API |
| Config | `vite.config.js` | `webpack.mix.js` |
| Blade | `@vite(['resources/css/app.css', 'resources/js/app.js'])` | `{{ mix('js/app.js') }}` (hashed via `mix-manifest.json`) |
| Dev / prod | `npm run dev` / `npm run build` | `npx mix` (watch/prod via Mix npm scripts) |
| CSS in SPAs | Import CSS from JS; skip CSS entry | `mix.js().postCss()` / `sass()` chain |

Vite HMR auto-detects Herd/Valet TLS. Sail on WSL2 needs `server.hmr.host: 'localhost'`.

## Core API (Mix)

Install (non-Laravel or old app): `npm install laravel-mix --save-dev`, then `webpack.mix.js`. Laravel historically shipped Mix in `package.json`; current apps ship Vite instead.

```js
let mix = require('laravel-mix');
```

| Method | Role |
| --- | --- |
| `mix.js(src, out)` / `mix.ts(...)` | Bundle JS / TypeScript |
| `.vue()` / `.react()` / `.preact()` | SFC / JSX |
| `mix.postCss(src, out, plugins?)` | PostCSS |
| `mix.sass` / `less` / `stylus` | Preprocessors |
| `.extract(vendors?)` | Vendor split (`node_modules` → `vendor.js`) |
| `.version()` | Hash files in `mix-manifest.json` (cache bust) |
| `.sourceMaps()` / `.browserSync(domain)` | Maps / live reload |
| `.setPublicPath('dist')` | Required outside Laravel |
| `.webpackConfig({})` / `.override(fn)` | Raw webpack |
| `.options({ processCssUrls: false, ... })` | Mix knobs |
| `npx mix` | Compile |

Laravel Mix example from the official Mix page:

```js
mix.js('resources/js/app.js', 'public/js')
    .postCss('resources/css/app.css', 'public/css');
```

## Usage (Vite, current default)

Fresh app: `npm install`. `vite.config.js`:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel(['resources/css/app.css', 'resources/js/app.js']),
    ],
});
```

Blade head: `@vite(['resources/css/app.css', 'resources/js/app.js'])`. SPA/Inertia: CSS entry off; `import '../css/app.css'` from `app.js`; `@vite('resources/js/app.js')`.

```shell
npm run dev     # Vite dev server + HMR
npm run build   # versioned production assets
```

## Tips and tricks

- Migrating: replace `mix()` with `@vite`, delete Mix, add `laravel-vite-plugin`.
- Mix `.version()` + Blade `mix()` helper for cache bust on old apps.
- Mix `.dump()` prints generated webpack config.

## Pitfalls

- New Laravel docs will not teach Mix beyond the stub + Vite pointer.
- Mixing `@vite` and `mix()` in one layout double-loads or 404s.
- Mix `setPublicPath` is easy to forget outside Laravel.
- Vite + Valet `secure` with a custom hostname: set `detectTls: 'my-app.test'`.

## Short examples

```html
<script src="{{ mix('js/app.js') }}"></script>
```

```blade
@vite(['resources/css/app.css', 'resources/js/app.js'])
```
