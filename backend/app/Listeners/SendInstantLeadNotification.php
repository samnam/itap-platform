<?php

namespace App\Listeners;

use App\Events\LeadCreated;
use App\Jobs\SendInstantLeadNotification as SendInstantLeadNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendInstantLeadNotification implements ShouldQueue
{
    public function handle(LeadCreated $event): void
    {
        $lead = $event->lead;

        if (!$lead->card || !$lead->card->company_id) {
            return;
        }

        SendInstantLeadNotificationJob::dispatch($lead);
    }
}
