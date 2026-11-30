# Views, Blade, and Vite (master)

Source: [Laravel master docs](https://laravel.com/docs/master) · GitHub [`laravel/docs` master](https://github.com/laravel/docs) · Context7 `/websites/laravel_master`

Master is the upcoming-release branch. APIs can still change. Read only the page for the surface you are changing.

| Page | Official docs | Use when |
| --- | --- | --- |
| [views.md](views.md) | [Views](https://laravel.com/docs/master/views) | Returning HTML from routes/controllers, passing data, `View::share` vs composers/creators, `view:cache` |
| [blade.md](blade.md) | [Blade](https://laravel.com/docs/master/blade) | Echoing data, directives, class-based and anonymous components, slots, `@csrf`, JSON via `Js::from`, layouts, stacks |
| [vite.md](vite.md) | [Vite](https://laravel.com/docs/master/vite) | Bundling CSS/JS, `@vite`, HMR, Blade refresh, SSR, tests, CDN/`ASSET_URL` |

## Pick the file

- HTML files in `resources/views`, data binding, global share vs per-view composers → [views.md](views.md)
- Template syntax, components, forms CSRF, rendering JSON for JS → [blade.md](blade.md)
- `vite.config.js`, `@vite`, `npm run dev` / `build`, hot reload, Inertia SSR → [vite.md](vite.md)

## Related

- Inertia / React / Vue / Svelte starter kits: [Views → Writing Views in React / Svelte / Vue](https://laravel.com/docs/master/views#writing-views-in-react-svelte-or-vue) and [Vite](https://laravel.com/docs/master/vite)
- CSRF middleware (not Blade): [CSRF](https://laravel.com/docs/master/csrf)
