<?php

namespace Tests\Feature\Characterization;

use App\Events\LeadCreated;
use App\Models\Lead;
use App\Models\LinkType;
use App\Models\ProfileLink;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/**
 * Characterization: public "share back" lead form and interaction tracking.
 * POST /api/cards/{cardId}/leads, POST /api/cards/{cardId}/analytics/track.
 */
class LeadCaptureAndTrackingTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    private array $events = [];

    private bool $redisDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::shouldReceive('rpush')->andReturnUsing(function ($key, $payload) {
            if ($this->redisDown) {
                throw new \RuntimeException('Connection refused');
            }
            $this->events[] = json_decode($payload, true);

            return count($this->events);
        });
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['name' => 'Visitor One', 'email' => 'visitor@example.test', 'phone' => '+97455555555', 'company' => 'Guest Co', 'notes' => 'Met at expo'];
    }

    public function test_lead_is_saved_buffered_and_announced(): void
    {
        Event::fake([LeadCreated::class]);
        $card = $this->makeCard($this->makeUser());

        $res = $this->postJson("/api/cards/{$card->id}/leads", $this->payload());

        $this->assertMatchesSnapshot($res, 'leads.store.created');
        $lead = Lead::sole();
        $this->assertSame(['Visitor One', 'Card Slug', null], [$lead->name, $lead->connected_with, $lead->latitude]);
        $this->assertSame(['lead'], array_column($this->events, 'type'));
        Event::assertDispatched(LeadCreated::class);
    }

    public function test_lead_location_is_the_card_owners_recent_location(): void
    {
        Event::fake([LeadCreated::class]);
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        UserLocation::create(['user_id' => $user->id, 'latitude' => 25.2854, 'longitude' => 51.5310]);

        $this->postJson("/api/cards/{$card->id}/leads", $this->payload())->assertCreated();

        $this->assertEqualsWithDelta(25.2854, (float) Lead::sole()->latitude, 0.0001);
    }

    public function test_lead_validation(): void
    {
        $card = $this->makeCard($this->makeUser());

        $this->assertMatchesSnapshot($this->postJson("/api/cards/{$card->id}/leads", ['email' => 'bad', 'latitude' => 200]), 'leads.store.validation');
    }

    /** FIXED (finding #12): unknown card returns 404 (was 500 "Failed to save contact"). */
    public function test_unknown_card_returns_404(): void
    {
        $this->assertMatchesSnapshot($this->postJson('/api/cards/00000000-0000-0000-0000-000000000000/leads', $this->payload()), 'leads.store.unknown-card');
    }

    /** FIXED (finding #7): inactive cards no longer accept leads. */
    public function test_inactive_cards_reject_leads(): void
    {
        foreach (['FROZEN', 'SUSPENDED', 'BLOCKED'] as $status) {
            $card = $this->makeCard($this->makeUser(), ['status' => $status]);
            $this->assertMatchesSnapshot($this->postJson("/api/cards/{$card->id}/leads", $this->payload()), 'leads.store.inactive-card');
        }
        $this->assertSame(0, Lead::count());
    }

    /** FIXED (finding #1): the lead is saved even when the analytics buffer (Redis) is down. */
    public function test_lead_is_saved_when_redis_is_down(): void
    {
        Event::fake([LeadCreated::class]);
        $this->redisDown = true;
        $card = $this->makeCard($this->makeUser());

        $this->postJson("/api/cards/{$card->id}/leads", $this->payload())->assertCreated();
        $this->assertSame(1, Lead::count());
    }

    public function test_track_social_click_counts_and_buffers(): void
    {
        $card = $this->makeCard($this->makeUser());
        $type = LinkType::create(['display' => 'Instagram', 'category' => 'social', 'icon' => 'icons/ig.svg', 'base_url' => 'https://instagram.com/']);
        $link = ProfileLink::create(['card_id' => $card->id, 'link_type_id' => $type->id, 'url' => 'mona', 'is_active' => true, 'order' => 1]);

        $res = $this->postJson("/api/cards/{$card->id}/analytics/track", ['type' => 'social', 'link_id' => $link->id]);

        $this->assertMatchesSnapshot($res, 'track.social.ok');
        $this->assertSame(1, $link->fresh()->clicks);
        $this->assertSame([['social', 'Instagram']], array_map(fn ($e) => [$e['type'], $e['meta']['link_type']], $this->events));
    }

    public function test_track_lead_interaction(): void
    {
        $card = $this->makeCard($this->makeUser());

        $this->postJson("/api/cards/{$card->id}/analytics/track", ['type' => 'lead'])->assertOk();
        $this->assertSame(['lead'], array_column($this->events, 'type'));
    }

    public function test_track_errors(): void
    {
        $card = $this->makeCard($this->makeUser());
        $other = $this->makeCard($this->makeUser());
        $type = LinkType::create(['display' => 'X', 'category' => 'social', 'icon' => 'x.svg', 'base_url' => 'https://x.com/']);
        $foreignLink = ProfileLink::create(['card_id' => $other->id, 'link_type_id' => $type->id, 'url' => 'x', 'is_active' => true, 'order' => 1]);
        $frozen = $this->makeCard($this->makeUser(), ['status' => 'FROZEN']);

        $this->assertMatchesSnapshot($this->postJson("/api/cards/{$card->id}/analytics/track", ['type' => 'tap']), 'track.validation');
        $this->assertMatchesSnapshot($this->postJson('/api/cards/00000000-0000-0000-0000-000000000000/analytics/track', ['type' => 'lead']), 'track.unknown-card');
        $this->assertMatchesSnapshot($this->postJson("/api/cards/{$frozen->id}/analytics/track", ['type' => 'lead']), 'track.inactive-card');
        $this->assertMatchesSnapshot($this->postJson("/api/cards/{$card->id}/analytics/track", ['type' => 'social', 'link_id' => $foreignLink->id]), 'track.foreign-link');
        $this->assertSame([], $this->events);
    }
}
