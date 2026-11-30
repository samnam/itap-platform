<?php

namespace App\Jobs;

use App\Mail\NewLeadMail;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendInstantLeadNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Lead $lead
    ) {}

    public function handle(): void
    {
        $lead = $this->lead->load(['card.user', 'card.company']);

        if (!$lead->card || !$lead->card->company_id) {
            return;
        }

        $company = $lead->card->company;
        if (!$company) {
            return;
        }

        $settings = $company->settings()->first();
        if (!$settings) {
            return;
        }

        if ($settings->lead_notification_unsubscribed_at !== null || !$settings->lead_notification_enabled) {
            return;
        }

        if ($settings->lead_notification_frequency !== 'instant') {
            return;
        }

        $emails = $settings->lead_notification_emails;
        if (empty($emails) || !is_array($emails)) {
            $emails = [$company->email];
        }

        $emails = array_filter(array_unique($emails));

        if (empty($emails)) {
            return;
        }

        try {
            foreach ($emails as $email) {
                Mail::to($email)->send(new NewLeadMail($lead, $company, $email));
            }
        } catch (\Throwable $e) {
            \Log::error('SendInstantLeadNotification failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
