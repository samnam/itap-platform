# Laravel Sail

**Source:** [laravel.com/docs/master/sail](https://laravel.com/docs/master/sail) · [raw GitHub](https://raw.githubusercontent.com/laravel/docs/master/sail.md) · Context7 `/websites/laravel_master`

## When to use

Official **Docker** dev environment: PHP, MySQL, Redis, Mailpit, optional MongoDB/Valkey/Meilisearch/Typesense/RustFS/Selenium — **without** installing them on the host. macOS, Linux, **Windows via WSL2**.

Vs **[Valet](valet.md):** Valet is macOS-native Nginx (`*.test`, ~7 MB). Sail is isolated Compose, better for teams/Windows/extra services.

Vs **[Homestead](homestead.md):** Homestead is **legacy Vagrant**. Docs recommend Sail as the modern alternative.

Do not run Sail alongside another local Apache/Nginx/MySQL on the same ports.

## Core API

Heart: root `compose.yaml` + `vendor/bin/sail` CLI. New Laravel apps already include Sail.

```shell
composer require laravel/sail --dev
php artisan sail:install              # compose.yaml + .env; --devcontainer
php artisan sail:add                  # extra services
./vendor/bin/sail up                  # or sail up -d
sail stop
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'
```

If you use the alias (docs assume you do):

| Command | Role |
| --- | --- |
| `sail up` / `up -d` / `stop` | Start / detached / stop |
| `sail php` / `composer` / `artisan` / `node` / `npm` / `yarn` | Tools **inside** the container |
| `sail test` / `sail dusk` / `sail tinker` | Pest/PHPUnit, Dusk, Tinker |
| `sail shell` / `root-shell` | Bash in `laravel.test` |
| `sail share` / `--subdomain=` | Public URL (Expose, `*.laravel-sail.site`) |
| `sail debug migrate` | Artisan with Xdebug |
| `sail artisan sail:publish` | Copy Dockerfiles to `docker/` |
| `sail build --no-cache` | Rebuild images |

Linux Docker Desktop: `docker context use default`. Permission errors: `SUPERVISOR_PHP_USER=root`. Rebuild from scratch: `docker compose down -v` then `sail build --no-cache`.

## Usage

`laravel.test` is the app container. Site: **http://localhost**. Run Artisan/Composer/NPM via Sail (`sail artisan queue:work`), not host `php`, when the app lives in Docker.

**MySQL:** `DB_HOST=mysql`. Host GUI: `localhost:3306`, `DB_USERNAME`/`DB_PASSWORD` (or `root` + `DB_PASSWORD`). Extra database **`testing`**; `phpunit.xml` sets `DB_DATABASE=testing`. **Redis:** `REDIS_HOST=redis`, host port 6379. **Valkey:** `REDIS_HOST=valkey`. MongoDB: `MONGODB_URI=mongodb://mongodb:27017`. Meilisearch: `MEILISEARCH_HOST=http://meilisearch:7700`, UI `:7700`. Typesense: host `typesense:8108`. **RustFS** (S3-compatible): `AWS_ENDPOINT=http://rustfs:9000`, `AWS_USE_PATH_STYLE_ENDPOINT=true`.

**Mailpit:** `MAIL_HOST=mailpit`, `MAIL_PORT=1025`; UI **http://localhost:8025**.

Dusk: uncomment `selenium` in Compose, `depends_on`, `sail dusk`. Apple Silicon: `selenium/standalone-chromium`.

PHP images: 8.0–**8.5** (default **8.5**). Change `compose.yaml` `context: ./vendor/laravel/sail/runtimes/8.x` and `image:`, then rebuild. Node default **22**; `build.args.NODE_VERSION`.

Share: `sail share` then `trustProxies(at: '*')` in `bootstrap/app.php` or `url()`/`route()` get the wrong host.

Xdebug: publish Sail, `SAIL_XDEBUG_MODE=develop,debug,coverage`, `php.ini` `xdebug.mode=${XDEBUG_MODE}`, rebuild. `artisan serve` honors `XDEBUG_*` from Laravel **8.53+**.

Customize: `sail artisan sail:publish` → `docker/`; unique `image` name if several Sail apps share one machine.

## Tips and tricks

- Octane on Sail: set `SUPERVISOR_PHP_COMMAND` to `octane:start` (see [octane.md](octane.md)).
- Vite on Sail/WSL2: `server.hmr.host: 'localhost'` in `vite.config.js`.

## Pitfalls

- Port clashes with Valet/Herd/local MySQL.
- Host `php artisan` hits the wrong PHP/DB.
- Share without trusted proxies breaks generated URLs.
- After PHP/Node/`php.ini` changes, images are stale until `sail build --no-cache`.

## Short examples

```shell
sail up -d
sail artisan migrate
sail npm run dev
sail share --subdomain=my-sail-site
```
