# Configuration

Source: https://laravel.com/docs/master/configuration

## When to use

Read or change app settings, environment files, config cache, debug output, or maintenance mode. Use this before deploying and whenever `.env` or `config/` values differ by environment.

## Core API / commands / config

| Command | Purpose |
| --- | --- |
| `php artisan about` | Overview of config, drivers, environment |
| `php artisan about --only=environment` | One section only |
| `php artisan config:show database` | Dump one config file’s resolved values |
| `php artisan env:encrypt` | Encrypt `.env` → `.env.encrypted` |
| `php artisan env:decrypt` | Decrypt `.env.encrypted` → `.env` |
| `php artisan config:cache` | Merge all config into one cache file |
| `php artisan config:clear` | Drop the config cache |
| `php artisan config:publish` | Publish unpublished config files |
| `php artisan config:publish --all` | Publish every unpublished file |
| `php artisan down` | Maintenance mode (503) |
| `php artisan up` | Leave maintenance mode |

**`env:encrypt` / `env:decrypt` flags:** `--key`, `--cipher`, `--env=staging` (targets `.env.staging`), `--readable` (encrypt only; keep names visible), `--force` (decrypt overwrite). Default cipher `AES-256-CBC` needs a 32-character key. Decrypt key: `LARAVEL_ENV_ENCRYPTION_KEY` or `--key`.

**PHP API**

| Call | Role |
| --- | --- |
| `env('APP_DEBUG', false)` | Read env (config files only after cache) |
| `App::environment()` | Current `APP_ENV` |
| `App::environment('local')` | Match one env |
| `App::environment(['local', 'staging'])` | Match any |
| `config('app.timezone')` / `Config::get('app.timezone')` | Dot-key get |
| `config('app.timezone', 'Asia/Seoul')` | Get with default |
| `config(['app.timezone' => 'America/Chicago'])` / `Config::set(...)` | Runtime set |
| `Config::string/integer/float/boolean/array/collection('key')` | Typed get; throws if type is wrong |

**`.env` value types** (otherwise strings): `true`/`(true)` → bool true; `false`/`(false)` → bool false; `empty`/`(empty)` → `''`; `null`/`(null)` → null. Quote values with spaces: `APP_NAME="My Application"`.

| Key / file | Role |
| --- | --- |
| `.env`, `.env.example` | Local secrets; example is committed |
| `.env.[APP_ENV]` | Loaded if `APP_ENV` or `--env` is set and the file exists |
| `.env.encrypted` | Safe-to-commit encrypted env |
| `APP_ENV` | Current environment (server-level overrides `.env`) |
| `APP_DEBUG` | `config/app.php` `debug` |
| `LARAVEL_ENV_ENCRYPTION_KEY` | Decrypt key |
| `APP_MAINTENANCE_DRIVER=cache` | Shared maintenance across servers |
| `APP_MAINTENANCE_STORE=database` | Cache store all servers can see |
| `config/` | All framework config (DB, mail, URL, key) |
| `resources/views/errors/503.blade.php` | Custom maintenance view |

Server/system env vars override `.env`. DotEnv loads into `$_ENV`.

## Usage (compressed)

Config files in `config/` use `env()` to read `.env`. Application code must use `config()`, not `env()`, so values still work after `config:cache`.

On boot, if `APP_ENV` is set externally or `--env` is passed, Laravel tries `.env.[APP_ENV]` first, else `.env`. Do not commit plaintext `.env`. Encrypted files may go in git. `--readable` keeps keys visible and values encrypted (no comments or blank lines). Decrypt auto-detects readable vs blob format.

`php artisan down` puts the app behind the default middleware stack: 503 `HttpException`. Options: `--refresh=15` (`Refresh` header), `--retry=60` (`Retry-After`; browsers often ignore it), `--secret="uuid"` or `--with-secret` (visit `https://example.com/{secret}` for a bypass cookie, then redirect to `/`), `--render="errors::503"` (pre-render before the app boots), `--redirect=/`. Secret should be alphanumeric plus optional dashes; avoid `?` and `&`. Queued jobs pause until `up`. File driver needs `down` on every server; cache driver needs one shared store.

## Tips and tricks

- Keep `.env.example` updated so teammates see required keys.
- Use typed `Config::boolean()` (and friends) when static analysis matters.
- Pre-render the 503 view during deploys so users do not hit boot errors while Composer runs.
- Laravel Cloud can replace maintenance downtime with zero-downtime deploys.

## Pitfalls

- After `config:cache`, `.env` is not loaded. `env()` only sees system-level vars. Call `env()` only inside `config/*.php`.
- `APP_DEBUG=true` in production leaks config and secrets. Always `false` in production.
- Do not commit unencrypted `.env`.
- `config:cache` during local work freezes values you are still editing.
- File-based maintenance is per server. Use `APP_MAINTENANCE_DRIVER=cache` for a fleet.
- `--readable` drops comments and blank lines.
- Encryption key length must match the cipher (32 chars for default AES-256-CBC).

## Short examples

```php
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;

'debug' => (bool) env('APP_DEBUG', false),

$environment = App::environment();
if (App::environment(['local', 'staging'])) { /* ... */ }

$value = config('app.timezone', 'Asia/Seoul');
Config::set('app.timezone', 'America/Chicago');
Config::boolean('app.debug');
```

```shell
php artisan env:encrypt --readable --env=staging
php artisan env:decrypt --key=3UVsEgGVK36XN82KKeyLFMhvosbZN1aF --force
php artisan down --secret="1630542a-246b-4b66-afa1-dd72a4c43515" --render="errors::503"
php artisan up
```
