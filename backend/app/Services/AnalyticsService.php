<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Http\Request;
use App\Models\Card;
use App\Models\User;
use App\Models\Company;
use App\Models\ProfileLink; 
use App\Models\LinkType; 
class AnalyticsService
{
    private const REDIS_KEY = 'analytics:buffer';

    /**
     * Main method to log events to Redis.
     */
    public function logEvent(string $type, $entity, array $metadata = [])
    {
        $cardId = null;
        $userId = null; 
        $companyId = null; 

        // 1. Handle Card Entity
        if ($entity instanceof Card) {
            $cardId = $entity->id;
            $userId = $entity->user_id;       // Can be null if it's a Company Card
            $companyId = $entity->company_id; // Capture Company ID
        } 
        // 2. Handle User Entity
        elseif ($entity instanceof User) {
            $userId = $entity->id;
            $cardId = $entity->card->id ?? null; // Assumes relationship to a primary card
        } 
        // 3. Handle Company Entity
        elseif ($entity instanceof Company) {
            $companyId = $entity->id;
        }

        // Extract and clean request metadata
        $ip = $metadata['ip'] ?? null;
        $ua = $metadata['ua'] ?? null;

        unset($metadata['ip']);
        unset($metadata['ua']);

        $payload = [
            'type'       => $type,
            'user_id'    => $userId,
            'company_id' => $companyId, 
            'card_id'    => $cardId,
            'timestamp'  => now()->timestamp,
            'ip'         => $ip,
            'ua'         => $ua,
            'meta'       => $metadata 
        ];

        try {
            app(\App\Services\Analytics\AnalyticsBuffer::class)->push($payload);
        } catch (\Exception $e) {
            \Log::error("Analytics Redis Error: " . $e->getMessage());
        }
    }

    public function recordVisit($entity, Request $request)
    {
        $this->logEvent('tap', $entity, [
            'ip' => $request->ip(),
            'ua' => $request->header('User-Agent')
        ]);
    }

    public function recordLead($entity, Request $request)
    {
        $this->logEvent('lead', $entity, [
            'ip' => $request->ip(),
            'ua' => $request->header('User-Agent')
        ]);
    }

    public function recordSocialClick(ProfileLink $link, Request $request) 
    {
        // Increment database counter immediately
        $link->increment('clicks');

        // Resolve link type display name
        $type = LinkType::find($link->link_type_id);
        $categoryName = $type ? $type->display : 'unknown';

        // Log detailed event for analytics
        $this->logEvent('social', $link->card, [
            'link_id'   => $link->id,
            'link_type' => $categoryName,
            'link_url'  => $link->url,
            'ip'        => $request->ip(),
            'ua'        => $request->header('User-Agent')
        ]);
    }
}