<?php

namespace App\Console\Commands;

use App\Mail\NewLeadsSummaryMail;
use App\Models\Lead;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDailyLeadSummaryCommand extends Command
{
    protected $signature = 'leads:send-daily-summary';

    protected $description = 'Send daily lead summary emails to companies with frequency=daily (runs every 15 min, sends when company daily_time is due)';

    public function handle(): int
    {
        $now = Carbon::now();
        $windowStart = $now->copy()->subMinutes(15);

        $settings = \App\Models\CompanySetting::query()
            ->where('lead_notification_frequency', 'daily')
            ->whereNotNull('lead_notification_daily_time')
            ->whereNull('lead_notification_unsubscribed_at')
            ->where('lead_notification_enabled', true)
            ->whereHas('company')
            ->with('company')
            ->get();

        $sent = 0;
        foreach ($settings as $setting) {
            $dailyTime = $setting->lead_notification_daily_time;
            if (!$dailyTime) {
                continue;
            }

            $dailyCarbon = $dailyTime instanceof \DateTimeInterface
                ? Carbon::instance($dailyTime)
                : Carbon::parse('1970-01-01 ' . $dailyTime);
            $scheduledToday = $now->copy()->setTimeFrom($dailyCarbon);

            if ($scheduledToday->gt($now) || $scheduledToday->lt($windowStart)) {
                continue;
            }

            $lastSent = $setting->lead_notification_last_summary_sent_at;
            if ($lastSent && $lastSent->isToday()) {
                continue;
            }

            $company = $setting->company;
            $cardIds = $company->cards()->pluck('id');

            $since = Carbon::now()->subDay();
            $leads = Lead::whereIn('card_id', $cardIds)
                ->where('created_at', '>=', $since)
                ->with('card')
                ->orderBy('created_at', 'desc')
                ->get();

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
                        'Last 24 hours',
                        $email
                    ));
                }

                $setting->update(['lead_notification_last_summary_sent_at' => $now]);
                $sent++;
            } catch (\Throwable $e) {
                $this->error("Failed to send daily summary for company {$company->id}: " . $e->getMessage());
                \Log::error('SendDailyLeadSummary failed: ' . $e->getMessage());
            }
        }

        if ($sent > 0) {
            $this->info("Sent {$sent} daily lead summary email(s).");
        }

        return self::SUCCESS;
    }
}
