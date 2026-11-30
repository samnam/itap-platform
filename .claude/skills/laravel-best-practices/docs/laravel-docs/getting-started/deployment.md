# Deployment

Source: https://laravel.com/docs/master/deployment

## When to use

Put a Laravel app on a production server. Set PHP, Nginx or FrankenPHP, directory permissions, caches, service reload, debug, and the health URL.

## Core API / commands / config

**Server:** PHP >= 8.2. Extensions: Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML.

**Writable:** `bootstrap/cache` and `storage` (web server user must write both).

| Command | Purpose |
| --- | --- |
| `php artisan optimize` | Cache config, events, routes, and views (run on deploy) |
| `php artisan optimize:clear` | Clear those caches **and** all keys in the default cache driver |
| `php artisan config:cache` | Single cached config file |
| `php artisan event:cache` | Cache auto-discovered event/listener map |
| `php artisan route:cache` | Compile routes to one file |
| `php artisan view:cache` | Precompile Blade views |
| `php artisan reload` | Stop queue workers, Reverb, Octane so a process monitor can restart them |

`optimize` runs the four granular cache commands. Cloud reloads services for you; do not use `reload` there.

| Key / API | Role |
| --- | --- |
| `APP_DEBUG` / `config/app.php` `debug` | Error detail; **must be `false` in production** |
| `bootstrap/app.php` `health:` | Health URI (default `/up`) |
| `Illuminate\Foundation\Events\DiagnosingHealth` | Extra checks on `/up` |
| `frankenphp php-server -r public/` | Serve from `public/` |

Document root is `public/` (`index.php`). Do not move `index.php` to the project root.

## Usage (compressed)

Point Nginx at `public/`. `try_files` should fall through to `index.php`. PHP-FPM socket in the sample is `unix:/var/run/php/php8.2-fpm.sock` — change it to your PHP version. Deny dotfiles except `.well-known`. Sample also sets `X-Frame-Options SAMEORIGIN`, `X-Content-Type-Options nosniff`, `charset utf-8`, and hides `X-Powered-By`.

FrankenPHP: `frankenphp php-server -r public/`. For Octane, HTTP/3, compression, or a single binary, use FrankenPHP’s Laravel docs.

On each deploy: `php artisan optimize`. After code changes, `php artisan reload` then let a process monitor (Supervisor, etc.) start workers again — unless you are on Cloud.

Health: `GET /up` → 200 if the app booted, else 500. Change the path with `health: '/status'` in `withRouting()`. Listeners on `DiagnosingHealth` may ping DB/cache and throw to fail the check. Use this with load balancers, Kubernetes, and uptime monitors.

Managed options: [Laravel Cloud](https://cloud.laravel.com) (compute, DB, cache, object storage, autoscaling). [Laravel Forge](https://forge.laravel.com) provisions VPS (DigitalOcean, Linode, AWS, …) and installs Nginx, MySQL, Redis, Memcached, Beanstalk, and related services.

## Tips and tricks

- Treat `optimize` as one deploy step instead of calling the four cache commands by hand.
- Pre-render maintenance views during deploys (see configuration) if you still use `artisan down`.
- Point health checks at `/up` (or your custom path), not at `/`.
- Hide `X-Powered-By` in Nginx as in the sample config.
- Cloud if you want zero-downtime and automatic reload; Forge if you want your own VPS with a Laravel-aware panel.

## Pitfalls

- Serving the project root exposes `.env` and source. Root must be `.../public`.
- After `config:cache`, `env()` outside `config/` returns `null` for `.env` keys. Only call `env()` in config files.
- `APP_DEBUG=true` in production leaks secrets.
- `optimize:clear` flushes the **default cache store**, not only compiled config/routes/views.
- Skipping `reload` leaves Octane/queue/Reverb on old code.
- `reload` without a process monitor leaves workers down.
- Missing write permission on `storage` or `bootstrap/cache` causes 500s after deploy.

## Short examples

```nginx
server {
    listen 80;
    server_name example.com;
    root /srv/example.com/public;
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```shell
frankenphp php-server -r public/
php artisan optimize
php artisan reload
```

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/status',
)
```
