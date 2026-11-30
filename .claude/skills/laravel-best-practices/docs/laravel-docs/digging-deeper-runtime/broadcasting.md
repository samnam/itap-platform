# Broadcasting

Source: [laravel.com/docs/master/broadcasting](https://laravel.com/docs/master/broadcasting) · [raw broadcasting.md](https://raw.githubusercontent.com/laravel/docs/master/broadcasting.md)

## When to use

Push server events over WebSockets so the UI updates without polling. Same event name/data on PHP and JS. Drivers: Reverb, Pusher Channels, Ably; `log` for debug; `null` for tests.

## Core API

| Surface | Role |
| --- | --- |
| `install:broadcasting` | Enable; creates `config/broadcasting.php` + `routes/channels.php` |
| `ShouldBroadcast` | Queue a broadcast job when the event is fired |
| `ShouldBroadcastNow` | Broadcast on the `sync` queue (immediate) |
| `broadcastOn()` | Return `Channel`, `PrivateChannel`, and/or `PresenceChannel` |
| `broadcastAs()` / `broadcastWith()` | Custom name / payload (else class name + public props) |
| `broadcastWhen()` | Conditional broadcast |
| `#[Connection]` / `#[Queue]` / `broadcastQueue()` | Broadcast job queue |
| `Broadcast::channel` | Authorize private/presence in `routes/channels.php` |
| Echo | JS client: `Echo.channel` / `private` / `join` |
| `Broadcast::on` / `private` / `presence` | Anonymous events |

## Usage

```shell
php artisan install:broadcasting
php artisan install:broadcasting --reverb
```

```php
class ServerCreated implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(public User $user) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->user->id)];
    }
}
```

Fire the event as usual; Laravel queues a broadcast job. Presence:

```php
return [new PresenceChannel('chat.'.$this->message->room_id)];
```

Authorize (`routes/channels.php`):

```php
Broadcast::channel('orders.{orderId}', function (User $user, int $orderId) {
    return $user->id === Order::findOrNew($orderId)->user_id;
});
```

Implicit model binding works. Presence callbacks return user data (or `true`/`false`). `php artisan channel:list`. Classes: `make:channel OrderChannel`.

Echo (Reverb needs laravel-echo v1.16.0+):

```js
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
```

React/Vue: `configureEcho` + `useEcho` from `@laravel/echo-react` / `@laravel/echo-vue`. Custom `broadcastAs`: listen with a leading `.` so Echo does not prefix the app namespace.

Anonymous: `Broadcast::private('orders.'.$order->id)->send();`

## Tips and tricks

- Public `Channel` — anyone. `PrivateChannel` / `PresenceChannel` need auth.
- `ShouldDispatchAfterCommit` on broadcast events if `after_commit` is false.
- Queue attributes keep broadcast off the default queue.
- Model broadcasting and client events (`whisper`) are documented for presence UIs.
- `/broadcasting/auth` is registered automatically; pin `channels:` in `withRouting` if not.

## Pitfalls

- Broadcasting is off until `install:broadcasting`.
- Custom `broadcastAs` without a leading `.` in Echo will miss events.
- Broadcast jobs can run before the DB transaction commits — same pitfall as queues.
- Channel model binding does not support implicit scoping.
- Unauthenticated users never reach private/presence callbacks (denied first).

## Short examples

```php
public function broadcastAs(): string { return 'server.created'; }
public function broadcastWith(): array { return ['id' => $this->user->id]; }
public function broadcastWhen(): bool { return $this->order->value > 100; }

class OrderShipmentStatusUpdated implements ShouldBroadcastNow { /* ... */ }
class ServerCreated implements ShouldBroadcast, ShouldDispatchAfterCommit { use SerializesModels; }
```

```js
Echo.private(`orders.${orderId}`).listen('.server.created', (e) => { /* ... */ });
```
