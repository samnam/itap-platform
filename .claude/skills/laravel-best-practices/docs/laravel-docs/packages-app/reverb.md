# Laravel Reverb

Source: https://laravel.com/docs/master/reverb

Raw: https://raw.githubusercontent.com/laravel/docs/master/reverb.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- First-party WebSocket server for Laravel [broadcasting](https://laravel.com/docs/master/broadcasting) (Pusher protocol).
- Stay on Echo + events; Reverb is the socket server, not a replacement for `ShouldBroadcast`.
- Laravel Cloud can host managed Reverb clusters if you do not want to run the process.

## Core API / commands

| Item | Rule |
| --- | --- |
| Install | `php artisan install:broadcasting` (runs `reverb:install`) |
| Config | `config/reverb.php` + env |
| App creds | `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` |
| Bind vs public | `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` = process bind; `REVERB_HOST` / `REVERB_PORT` = where Laravel **sends** broadcasts |
| Start | `php artisan reverb:start` (default `0.0.0.0:8080`); `--host`, `--port`, `--hostname`, `--debug` |
| Restart | `php artisan reverb:restart` (graceful; Supervisor brings it back) |
| Scale | `REVERB_SCALING_ENABLED=true` + shared Redis (default Redis connection) |
| Pulse | `ReverbConnections` / `ReverbMessages` recorders; `pulse:check` on **one** node |
| Paths | Clients `/app`; API `/apps` — proxy must serve both |

## Usage (compressed)

```ini
REVERB_APP_ID=my-app-id
REVERB_APP_KEY=my-app-key
REVERB_APP_SECRET=my-app-secret
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
REVERB_HOST=ws.laravel.com
REVERB_PORT=443
```

`allowed_origins` per app (or `*`). Multiple `apps` in `config/reverb.php` to serve more than one client app from one Reverb process.

SSL: usually the reverse proxy. Local Herd/Valet: `reverb:start --host="0.0.0.0" --port=8080 --hostname="laravel.test"` → `wss://laravel.test:8080`. Or `options.tls.local_cert` (PHP SSL context).

Production: Supervisor (`minfds=10000`), Nginx `Upgrade` / `Connection "Upgrade"` proxy to `8080`, raise `ulimit` / `worker_connections` / `worker_rlimit_nofile`. Default event loop `stream_select` ≈ **1024** FDs — install `pecl install uv` (`ext-uv`) for >1000 connections. Horizontal: enable scaling, one Redis, several `reverb:start` behind a load balancer.

Pulse (after Pulse is installed):

```php
use Laravel\Reverb\Pulse\Recorders\ReverbConnections;
use Laravel\Reverb\Pulse\Recorders\ReverbMessages;

'recorders' => [
    ReverbConnections::class => ['sample_rate' => 1],
    ReverbMessages::class => ['sample_rate' => 1],
],
```

Dashboard: `<livewire:reverb.connections cols="full" />` and `reverb.messages`. Connection stats need `pulse:check` on **one** Reverb host.

Events (listen via Laravel events): `Laravel\Reverb\Events\ChannelCreated`, `ChannelRemoved`, `ConnectionPruned`, `MessageReceived` (connection + raw `$message`), `MessageSent`.

## Tips and tricks

- Code changes need `reverb:restart` (long-running process).
- `--debug` streams traffic; leave it off for speed.
- Forge configures the Nginx Reverb location for you.

## Pitfalls

- Mixing `REVERB_SERVER_*` with `REVERB_HOST`/`PORT` (bind vs public URL).
- Proxy missing `/app` or `/apps`.
- Hitting ~1024 connections without `ext-uv`.
- Running `pulse:check` on every scaled node.
- Restart without a process manager → downtime after drain.

## Short examples

```nginx
location / {
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_pass http://0.0.0.0:8080;
}
```

```env
REVERB_SCALING_ENABLED=true
```
