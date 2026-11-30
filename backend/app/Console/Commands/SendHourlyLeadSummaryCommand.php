<?php

namespace App\Console\Commands;

use App\Mail\NewLeadsSummaryMail;
use App\Models\Company;
use App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendHourlyLeadSummaryCommand extends Command
{
    protected $signature = 'leads:send-hourly-summary';

    protected $description = 'Send hourly lead summary emails to companies with frequency=hourly';

    public function handle(): int
    {
        $since = Carbon::now()->subHour();

        $settings = \App\Models\CompanySetting::query()
            ->where('lead_notification_frequency', 'hourly')
            ->whereNull('lead_notification_unsubscribed_at')
            ->where('lead_notification_enabled', true)
            ->whereHas('company')
            ->with('company')
            ->get();

        $sent = 0;
        foreach ($settings as $setting) {
            $company = $setting->company;
            $cardIds = $company->cards()->pluck('id');

            $leads = Lead::whereIn('card_id', $cardIds)
                ->where('created_at', '>=', $since)
                ->with('card')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($leads->isEmpty()) {
                continue;
            }

            $emails = $setting->lead_notification_emails;
            if (empty($emails) || !is_array($emails)) {
                $emails = [$company->email];
            }
            $emails = array_filter(array_unique($emails));
            if (empty($emails)) {
                continue;
            }

            try {
                foreach ($emails as $email) {
                    Mail::to($email)->send(new NewLeadsSummaryMail(
                        $company,
                        $leads,
                        'Last hour',
                        $email
                    ));
                }
                $sent++;
            } catch (\Throwable $e) {
                $this->error("Failed to send hourly summary for company {$company->id}: " . $e->getMessage());
                \Log::error('SendHourlyLeadSummary failed: ' . $e->getMessage());
            }
        }

        if ($sent > 0) {
            $this->info("Sent {$sent} hourly lead summary email(s).");
        }

        return self::SUCCESS;
    }
}
