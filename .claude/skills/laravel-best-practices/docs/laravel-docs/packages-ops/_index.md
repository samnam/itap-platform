# Packages (ops / DX)

Compressed Laravel **master** summaries for operations and developer-experience packages. Master is the upcoming-release branch; APIs can still change.

**Sources:** [laravel.com/docs/master](https://laravel.com/docs/master) and [github.com/laravel/docs/master](https://raw.githubusercontent.com/laravel/docs/master/). Context7 library: `/websites/laravel_master`.

| File | Package | Role |
| --- | --- | --- |
| [envoy.md](envoy.md) | Envoy | Blade-syntax SSH task runner (Mac/Linux, Windows via WSL2) |
| [homestead.md](homestead.md) | Homestead | **Legacy** Vagrant box (PHP/Nginx/DB VM). Prefer Sail |
| [horizon.md](horizon.md) | Horizon | Redis queue dashboard + code-driven workers |
| [mix.md](mix.md) | Mix | **Legacy** webpack asset pipeline. Vite is default |
| [octane.md](octane.md) | Octane | In-memory servers (FrankenPHP, RoadRunner, Swoole) |
| [pint.md](pint.md) | Pint | Opinionated PHP CS Fixer wrapper |
| [pulse.md](pulse.md) | Pulse | At-a-glance performance / usage dashboard |
| [sail.md](sail.md) | Sail | Official Docker CLI (`compose.yaml` + `sail` script) |
| [telescope.md](telescope.md) | Telescope | Local request/query/job debugger |
| [valet.md](valet.md) | Valet | macOS Nginx + DnsMasq (`*.test`), ~7 MB RAM |

## Local environments: Sail vs Valet vs Homestead

Pick the first that fits. Homestead is no longer actively maintained.

| | **Sail** | **Valet** | **Homestead** |
| --- | --- | --- | --- |
| Status | Current default | Current (macOS) | **Legacy** — docs recommend Sail |
| Runtime | Docker Compose | Native Nginx + DnsMasq | Vagrant VM (VirtualBox/Parallels) |
| OS | macOS, Linux, Windows (WSL2) | **macOS only** (Homebrew) | Windows, macOS, Linux |
| RAM | Docker-sized | ~7 MB | Full VM |
| Isolation | Full stack in containers | Host PHP + parked/linked sites | Disposable VM with PHP 5.6–8.3 |
| Site URL | `http://localhost` | `http://{dir}.test` | `http://homestead.test` (+ hosts) |
| Share | `sail share` (Expose) | `valet share` (ngrok/Expose/cloudflared) | `share homestead.test` (ngrok inside VM) |
| When | Team Docker, Windows, extra services | Fastest Mac workflow, many apps | Old tutorials / Vagrant-only shops |

Herd (not in this folder) bundles Valet + PHP + Composer on macOS/Windows if you want even less setup.

**Do not bind two of these to port 80 at once.** Valet can `proxy` a domain to Docker (`valet proxy elasticsearch http://127.0.0.1:9200`).

## Assets: Mix vs Vite

**Vite is the default** in new Laravel apps. Mix is a **legacy**, unmaintained webpack wrapper.

| | **Vite** | **Mix** |
| --- | --- | --- |
| Docs | [vite](https://laravel.com/docs/master/vite) | [mix](https://laravel.com/docs/master/mix) → [laravel-mix.com](https://laravel-mix.com/) |
| Config | `vite.config.js` + `laravel-vite-plugin` | `webpack.mix.js` |
| Blade | `@vite([...])` | `{{ mix('js/app.js') }}` |
| Commands | `npm run dev` / `npm run build` | `npx mix` / Mix npm scripts |
| When | All new work | Existing Mix apps only; migrate via [Vite plugin upgrade](https://github.com/laravel/vite-plugin/blob/main/UPGRADE.md#migrating-from-laravel-mix-to-vite) |

## Observability stack

| Need | Package |
| --- | --- |
| Redis queues: throughput, wait, failures, workers | Horizon |
| Slow jobs/endpoints, top users, servers | Pulse |
| One request: queries, dumps, mail, exceptions | Telescope |

Telescope is the debugger; Pulse is the dashboard; Horizon is queue ops. Telescope dashboard is `/telescope`; Pulse `/pulse`; Horizon `/horizon`. All default to `local` only — configure gates before production.

## Octane (state)

Octane boots the app **once** and reuses it. Service-provider `register`/`boot` run once per worker. Do not inject the container, request, or config repository into singleton constructors. Avoid static arrays that grow (memory leaks). Workers restart after `--max-requests` (default 500). Concurrent tasks, ticks, Octane cache, and Swoole tables require **Swoole/Open Swoole**.

## Typical install pattern

```shell
composer require laravel/{package}   # --dev for Envoy, Pint, Sail, local Telescope
php artisan {package}:install        # Horizon, Octane, Telescope, Sail
php artisan migrate                  # Horizon/Telescope/Pulse tables as needed
```

Pint and Sail ship with new Laravel apps. Envoy: `php vendor/bin/envoy run {task}`. Pint: `./vendor/bin/pint`.

| Need | Start here |
| --- | --- |
| New app on Docker / Windows | [sail.md](sail.md) |
| Fastest macOS `*.test` | [valet.md](valet.md) (or Herd) |
| Old Vagrant tutorial | [homestead.md](homestead.md) — then plan Sail |
| Frontend | Vite (`npm run dev`); Mix only if `webpack.mix.js` already exists |
| Redis queues in prod | [horizon.md](horizon.md) + Supervisor |
| Speed / keep-alive PHP | [octane.md](octane.md) — read stateful caveats first |
| Style CI | [pint.md](pint.md) `--test` or `--repair` |
| Remote SSH recipes | [envoy.md](envoy.md) (WSL2 on Windows) |
