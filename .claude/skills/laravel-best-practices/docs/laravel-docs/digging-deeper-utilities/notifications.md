# Notifications

Source: https://laravel.com/docs/master/notifications

Raw: https://raw.githubusercontent.com/laravel/docs/master/notifications.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Short, multi-channel messages (mail, database inbox, broadcast, Vonage SMS, Slack).
- On-demand notices to an email/SMS that is not a stored user.
- Prefer [mail.md](mail.md) mailables when the message is a full email document with no other channels.

## Core API / commands

```shell
php artisan make:notification InvoicePaid
php artisan make:notification InvoicePaid --markdown=mail.invoice.paid
php artisan make:notifications-table
```

`User` already uses `Notifiable`. You may add the trait to any model.

| API | Role |
| --- | --- |
| `$user->notify(new InvoicePaid($invoice))` | Send to one notifiable |
| `Notification::send($users, $n)` | Many |
| `Notification::sendNow(...)` | Ignore `ShouldQueue`, send immediately |
| `via($notifiable): array` | Channels: `mail`, `database`, `broadcast`, `vonage`, `slack` |
| `toMail` / `toDatabase` / `toArray` / `toBroadcast` | Per-channel payload |
| On-demand | `Notification::route('mail', 't@example.com')->notify(...)` |

Queue: `implements ShouldQueue` + `Queueable` (already imported by `make:notification`). Configure a queue **and start a worker** first. One queued job per recipient **and** channel. Delay: `->delay($when)` or `->delay(['mail' => now()->plus(minutes: 5)])` or `withDelay()`.

### Mail + markdown

```php
return (new MailMessage)
    ->greeting('Hello!')
    ->line('One of your invoices has been paid!')
    ->lineIf($this->amount > 0, "Amount paid: {$this->amount}")
    ->action('View Invoice', $url)
    ->line('Thank you for using our application!');
```

Markdown: `->markdown('mail.invoice.paid', ['url' => $url])` plus `<x-mail::message>` / `button` / `panel` / `table`. Notification button colors: `primary`, `green`, `red`. Set `config('app.name')` — it is used in the mail header/footer.

You can return a mailable from `toMail` instead of `MailMessage`.

### Database

`toDatabase` or `toArray` → JSON in `notifications.data`. If broadcast should differ from the inbox payload, define **`toDatabase`**, because `toArray` is also used by broadcast.

Access: `$user->notifications`, `unreadNotifications`, `readNotifications`. Mark read: `$notification->markAsRead()`, `$user->unreadNotifications->markAsRead()`, or `$user->unreadNotifications()->update(['read_at' => now()])`. Delete: `$user->notifications()->delete()`. UUID/ULID models: use `uuidMorphs` / `ulidMorphs` in the migration.

## Usage

```php
$user->notify(new InvoicePaid($invoice));

Notification::route('mail', 'taylor@example.com')
    ->route('vonage', '5555555555')
    ->notify(new InvoicePaid($invoice));
```

```php
public function via(object $notifiable): array
{
    return $notifiable->prefers_sms ? ['vonage'] : ['mail', 'database'];
}
```

Tests: `Notification::fake()`, `assertSentTo`, on-demand assertions (official testing section).

## Tips and tricks

- `via()` can branch on `$notifiable` (user prefs).
- Community channels: laravel-notification-channels.com.
- Localize like mail (`locale()`, user preferred locales).
- `sendNow` is the escape hatch when a queued notification must go out in-process.

## Pitfalls

- Queueing without a worker silently delays (or never sends) notifications.
- Same DB-transaction race as queued mail — use `afterCommit` / queue `after_commit`.
- Markdown: do not over-indent (parsed as code).
- `toArray` shared with broadcast — split with `toDatabase` when payloads differ.
- On-demand routes need `route('mail', ...)` because there is no `routeNotificationForMail` on a model.

## Short examples

```php
class InvoicePaid extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }
}
```
