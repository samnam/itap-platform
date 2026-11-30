<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;

class NewsletterUnsubscribeController extends Controller
{
    /**
     * Show unsubscribe confirmation page.
     */
    public function show(Request $request, string $token)
    {
        $setting = CompanySetting::where('lead_notification_unsubscribe_token', $token)->first();

        if (!$setting) {
            return $this->htmlResponse(
                'Invalid Link',
                'This unsubscribe link is invalid or has already been used.',
                true
            );
        }

        $email = $request->query('email');
        if (empty($email)) {
            return $this->htmlResponse(
                'Invalid Link',
                'This unsubscribe link is missing the email address. Please use the link from your notification email.',
                true
            );
        }

        $emails = $setting->lead_notification_emails ?? [];
        if (!in_array($email, $emails)) {
            return $this->htmlResponse(
                'Already Unsubscribed',
                'This email address has already been removed from the lead notification list.',
                false
            );
        }

        $companyName = $setting->company?->name ?? 'your company';
        $formAction = url('/newsletter/unsubscribe/' . $token . '?email=' . urlencode($email));

        return '
        <div style="max-width: 500px; margin: 50px auto; font-family: sans-serif; padding: 30px; border: 1px solid #eee; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            <h2 style="text-align: center; color: #333;">Unsubscribe from Lead Notifications</h2>
            <p style="color: #666; line-height: 1.6;">Remove <strong>' . e($email) . '</strong> from the lead notification list for ' . e($companyName) . '? Other recipients will continue to receive notifications.</p>
            <form action="' . e($formAction) . '" method="POST">
                ' . csrf_field() . '
                <button type="submit" style="width: 100%; padding: 14px; background-color: #d9534f; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: bold;">
                    Confirm Unsubscribe
                </button>
            </form>
            <p style="text-align: center; margin-top: 20px;">
                <a href="/" style="color: #007bff;">Cancel and go back</a>
            </p>
            <div style="margin-top: 25px; text-align: center; font-size: 13px; color: #888;">
                <p>Developed by iTap Solutions</p>
            </div>
        </div>';
    }

    /**
     * Process unsubscribe – remove the email from the recipient list.
     */
    public function unsubscribe(Request $request, string $token)
    {
        $setting = CompanySetting::where('lead_notification_unsubscribe_token', $token)->first();

        if (!$setting) {
            return $this->htmlResponse(
                'Invalid Link',
                'This unsubscribe link is invalid or has already been used.',
                true
            );
        }

        $email = $request->query('email') ?? $request->input('email');
        if (empty($email)) {
            return $this->htmlResponse(
                'Invalid Link',
                'This unsubscribe link is missing the email address.',
                true
            );
        }

        $emails = $setting->lead_notification_emails ?? [];
        if (!in_array($email, $emails)) {
            return $this->htmlResponse(
                'Already Unsubscribed',
                'This email address has already been removed from the lead notification list.',
                false
            );
        }

        $emails = array_values(array_filter($emails, fn ($e) => $e !== $email));
        $update = ['lead_notification_emails' => $emails];
        if (empty($emails)) {
            $update['lead_notification_enabled'] = false;
        }
        $setting->update($update);

        return $this->htmlResponse(
            'Unsubscribed Successfully',
            'Your email address has been removed from the lead notification list. You will no longer receive these emails. Other recipients will continue to receive notifications.'
        );
    }

    private function htmlResponse(string $title, string $message, bool $isError = false): string
    {
        $color = $isError ? '#d9534f' : '#5cb85c';
        $appName = config('app.name', 'iTap');

        return "
        <div style='max-width: 500px; margin: 50px auto; font-family: sans-serif; padding: 30px; border: 1px solid #eee; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
            <h1 style='color: $color; margin-bottom: 20px;'>$title</h1>
            <p style='font-size: 16px; line-height: 1.6; color: #555;'>$message</p>
            <div style='margin-top: 30px;'>
                <a href='/' style='text-decoration: none; color: #007bff; font-weight: bold;'>Return to $appName</a>
            </div>
        </div>";
    }
}
