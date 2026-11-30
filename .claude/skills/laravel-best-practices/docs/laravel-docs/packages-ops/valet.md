# Laravel Valet

**Source:** [laravel.com/docs/master/valet](https://laravel.com/docs/master/valet) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/valet.md) · Context7 `/websites/laravel_master`

## When to use

**macOS** local sites with Nginx + DnsMasq, `*.test` → `127.0.0.1`, ~**7 MB RAM**. Fast host PHP, many apps. Docs also point at **Herd** (Valet + PHP + Composer) for macOS/Windows.

Vs **[Sail](sail.md):** Sail is Docker (Windows/Linux too, MySQL/Redis in Compose). Valet is not a full stack — add DBngin (MySQL/Postgres/Redis at `127.0.0.1`, user `root`, empty password) or proxy to Docker.

Vs **[Homestead](homestead.md):** Homestead is a **legacy** Vagrant VM. Valet is the light Mac option; Sail is the current cross-platform full stack.

Valet is **not** a Sail/Homestead replacement if you need disposable containers/VMs.

## Core API

Requires macOS + **Homebrew**. Nothing else on **port 80**. Composer bin on `PATH` (`$HOME/.composer/vendor/bin`).

```shell
brew update && brew install php
composer global require laravel/valet
valet install
ping foobar.test          # should hit 127.0.0.1
```

| Command | Role |
| --- | --- |
| `valet park` / `forget` / `paths` | Serve every child dir as `{dir}.test` |
| `valet link [name]` / `unlink` / `links` | One site (optional hostname / subdomain) |
| `valet secure` / `unsecure {host}` | TLS + HTTP/2 |
| `valet use php@8.2` / `valet use` | Global PHP; `.valetrc` `php=php@8.2` |
| `valet isolate php@8.0` / `unisolate` / `isolated` | Per-site PHP |
| `valet php` / `composer` / `which-php` | Isolated CLI |
| `valet share-tool ngrok\|expose\|cloudflared` then `valet share` | Public URL |
| `valet set-ngrok-token TOKEN` | ngrok auth |
| `valet proxy` / `unproxy` / `proxies` | Domain → local port (e.g. Docker) |
| `valet start` / `stop` / `restart` | Daemons |
| `valet list` / `diagnose` / `log` / `trust` / `uninstall [--force]` | Ops |

Drivers: Laravel, WordPress, Symfony, Statamic, static HTML, … Custom: `~/.config/valet/Drivers/FooValetDriver.php` (`serves`, `isStaticFile`, `frontControllerPath`) or app-root `LocalValetDriver.php`.

## Usage

Park `~/Sites` → `~/Sites/laravel` is `http://laravel.test` (wildcard `foo.laravel.test` too). Or `cd` into an app and `valet link` / `valet link api.application`.

**One global PHP at a time** even if several are installed. Isolate for per-site FPM. Valet 4: rename `.valetphprc` → `.valetrc` with `php=...`. Still install Homebrew PHP **≥ 8.0** for Valet’s own scripts if you serve 7.x.

TLS: `valet secure laravel`. Vite/Herd detect that cert; custom hostname → Vite `detectTls`.

Share: choose tool, authenticate, `valet share` (Ctrl+C stops). Custom DNS (`1.1.1.1`) can break ngrok — put `127.0.0.1` first in macOS DNS. LAN access: Valet binds `127.0.0.1` only; edit Nginx `listen` (remove `127.0.0.1:`), then `valet restart`.

Default unknown `*.test`: `"default"` path in `~/.config/valet/config.json`. Site env: `.valet-env.php` returning `['laravel' => [...], '*' => [...]]` into `$_SERVER`.

Port 80 clash with Docker: `valet proxy elasticsearch http://127.0.0.1:9200` (`--secure` for TLS).

Reset: `composer global require laravel/valet` + `valet install`. Hard: `valet uninstall --force` then `install`. After upgrades run `valet install` again so config files catch up.

Config backup: `~/.config/valet`. Useful paths: `config.json` (master), `Sites/` (link symlinks), `Nginx/` (rebuilt on `install`/`secure`), `Drivers/`, `dnsmasq.d/`, `Log/nginx-error.log`, `valet.sock` (PHP-FPM; missing means PHP is down). `valet directory-listing` defaults to off (directories 404).

Isolate when the directory name is not the hostname: `valet isolate php@8.0 --site="site-name"`.

## Tips and tricks

- `valet trust` skips sudo prompts for Brew/Valet.
- Nginx site files: `~/.config/valet/Nginx/` (rebuild on `install`/`secure`).
- Logs: `valet log`, `~/.config/valet/Log/nginx-error.log`, `/usr/local/var/log/php-fpm.log`.

## Pitfalls

- macOS only; Windows → Herd or Sail/WSL2.
- Apache/Nginx/Sail already on :80 → `install` fails.
- `share` needs an ngrok/Expose/cloudflared account.
- Opening LAN `listen` exposes the Mac on the network.
- Valet 3→4 driver namespace/type-hints changed.

## Short examples

```shell
cd ~/Sites && valet park
cd ~/Sites/laravel && valet link && valet secure laravel
valet isolate php@8.2
valet proxy elasticsearch http://127.0.0.1:9200 --secure
```

```php
// .valet-env.php
return [
    'laravel' => ['key' => 'value'],
    '*' => ['key' => 'value'],
];
```
