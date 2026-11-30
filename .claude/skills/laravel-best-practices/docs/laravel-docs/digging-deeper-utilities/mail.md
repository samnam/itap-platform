# Mail

Source: https://laravel.com/docs/master/mail

Raw: https://raw.githubusercontent.com/laravel/docs/master/mail.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Send application email as **mailable** classes (`app/Mail`).
- Queue slow sends, use Markdown templates, attach files.
- Configure transports (SMTP, Mailgun, Postmark, SES, Resend, log, failover, round-robin).

## Core API / commands

```shell
php artisan make:mail OrderShipped
php artisan make:mail OrderShipped --markdown=mail.orders.shipped
```

A mailable uses `envelope()`, `content()`, `attachments()`. Public constructor properties are passed to the view automatically.

| Piece | API |
| --- | --- |
| Send | `Mail::to($user)->cc($x)->bcc($y)->send(new OrderShipped($order))` |
| Queue | `->queue(...)`, `->later($when, ...)`, `onQueue` / `onConnection` |
| Always queue | `implements ShouldQueue` (even `send()` queues) |
| Mailer | `Mail::mailer('postmark')->to(...)->send(...)` |
| Content | `new Content(view: 'mail.orders.shipped')` or `markdown:` / `text:` |
| Envelope | `from`, `replyTo`, `subject` — or global `MAIL_FROM_*` in `config/mail.php` |
| Attach | `attachments(): array` of `Attachment::fromPath` / `fromStorage` / `fromStorageDisk` / `fromData`; `->as()` / `->withMime()`; models may implement `Attachable` |
| Assert | `$mailable->assertSeeInHtml`, `assertHasSubject`, `assertHasAttachment`; `Mail::fake()` + `Mail::assertSent` |

Markdown components: `<x-mail::message>`, `<x-mail::button :url="$url">`, `<x-mail::panel>`, `<x-mail::table>`. Button colors on mailables: `primary`, `success`, `error`.

Local: `log` driver, Mailpit/Mailtrap, or a global `to` address.

## Usage

```php
Mail::to($request->user())->send(new OrderShipped($order));

Mail::to($request->user())
    ->cc($moreUsers)
    ->bcc($evenMoreUsers)
    ->queue(new OrderShipped($order));

$message = (new OrderShipped($order))->onConnection('sqs')->onQueue('emails');
Mail::to($request->user())->queue($message);
```

Markdown `content()`:

```php
return new Content(
    markdown: 'mail.orders.shipped',
    with: ['url' => $this->orderUrl],
);
```

```blade
<x-mail::message>
# Order Shipped
<x-mail::button :url="$url">View Order</x-mail::button>
Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
```

Queue after DB commits: `(new OrderShipped($order))->afterCommit()`, or `$this->afterCommit()` in the constructor. Optional `failed(Throwable $e)` on the mailable.

Preview: return the mailable from a route. Attachments:

```php
public function attachments(): array
{
    return [
        Attachment::fromPath('/path/to/file')->as('name.pdf')->withMime('application/pdf'),
        Attachment::fromStorageDisk('s3', 'invoices/'.$this->invoice->id.'.pdf'),
    ];
}
```

## Tips and tricks

- Prefer one global `from` in config over repeating it on every envelope.
- `ShouldQueue` on the class so callers cannot accidentally `send()` inline.
- Markdown auto-builds a plain-text counterpart. Use `text:` when you need a custom one.
- Localize: `Mail::locale('es')->to($user)->send(...)` (and user preferred locales on the official page).
- Attachable models: `toMailAttachment(): Attachment`.

## Pitfalls

- **Looping recipients:** `to()` **appends**. Recreate the mailable each iteration or every address gets every previous `to`.
- Queued mail dispatched inside a DB transaction can run before commit — use `afterCommit`.
- Do **not** over-indent Markdown emails; indented lines become code blocks.
- Closures in config cannot be cached (`config:cache`) — same as all Laravel config.
- Queues must be configured and a worker running before `queue()`.

## Short examples

```php
foreach (['taylor@example.com', 'dries@example.com'] as $recipient) {
    Mail::to($recipient)->send(new OrderShipped($order));
}

class OrderShipped extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
}
```
