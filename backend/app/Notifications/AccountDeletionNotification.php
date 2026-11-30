<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class AccountDeletionNotification extends Notification
{
    use Queueable;

    public $deletionUrl;

    public function __construct($deletionUrl)
    {
        $this->deletionUrl = $deletionUrl;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $appName = config('app.name', 'iTap');
        $developerName = 'iTap Solutions';

        return (new MailMessage)
            ->subject('Account Deletion Request - ' . $appName)
            ->greeting('Hello ' . ($notifiable->fName ?? $notifiable->name) . ',')
            ->line('We received a request to delete your ' . $appName . ' account.')
            ->line('This request was initiated through our account management system for the ' . $appName . ' app developed by ' . $developerName . '.')
            ->line('Steps to complete your account deletion request:')
            ->line(new HtmlString('<strong>1. Click the "Confirm Account Deletion" button below.</strong>'))
            ->line(new HtmlString('<strong>2. You will be redirected to a confirmation page.</strong>'))
            ->line(new HtmlString('<strong>3. Your account and all associated data will be permanently removed.</strong>'))
            ->action('Confirm Account Deletion', $this->deletionUrl)
            ->line('Data Handling Policy:')
            ->line('• Deletion Scope: All personal information, including your name, email, profile image, digital cards, social links, and interaction analytics, will be permanently removed from our active databases.')
            ->line('• Retention Policy: We do not retain any of your personal data after the deletion process is complete, except for records we are legally required to keep for tax or compliance purposes.')
            ->line('• Finality: Once deleted, this action cannot be undone, and you will lose access to all your ' . $appName . ' features and history.')
            ->line('If you did not request this deletion, please ignore this email or contact our support team immediately if you have concerns about your account security.')
            ->salutation('Best regards, ' . $developerName);
    }
}
