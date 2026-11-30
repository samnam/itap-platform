<?php

namespace Tests\Feature\Characterization;

use App\Models\Card;
use App\Models\LinkType;
use App\Models\ProfileLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/**
 * Characterization: public profile lookups opened by NFC tap, QR scan or profile URL.
 * GET /api/{slug}, GET /api/{card_number}/{user_slug}, GET /api/tag/{tag_id}.
 */
class PublicProfileTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    /** Captured analytics events (normally pushed to the Redis buffer). */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        Redis::shouldReceive('rpush')->andReturnUsing(function ($key, $payload) {
            $this->events[] = ['key' => $key] + json_decode($payload, true);

            return count($this->events);
        });
    }

    private function cardWithLinks(array $cardAttrs = []): Card
    {
        $user = $this->makeUser(['profile_url_slug' => 'mona-ali', 'fName' => 'Mona', 'lName' => 'Ali']);
        $card = $this->makeCard($user, $cardAttrs);
        $wa = LinkType::create(['display' => 'WhatsApp', 'category' => 'contact', 'icon' => 'icons/whatsapp.svg', 'base_url' => 'https://wa.me/']);
        $li = LinkType::create(['display' => 'LinkedIn', 'category' => 'social', 'icon' => 'icons/linkedin.svg', 'base_url' => 'https://linkedin.com/in/']);
        ProfileLink::create(['card_id' => $card->id, 'link_type_id' => $li->id, 'url' => 'mona', 'is_active' => true, 'order' => 2]);
        ProfileLink::create(['card_id' => $card->id, 'link_type_id' => $wa->id, 'url' => '97450000000', 'is_active' => true, 'order' => 1]);

        return $card;
    }

    public function test_profile_by_slug_returns_primary_card_with_ordered_links(): void
    {
        $card = $this->cardWithLinks();

        $res = $this->getJson('/api/mona-ali')->assertOk();

        $this->assertMatchesSnapshot($res, 'public.slug.individual');
        $this->assertSame(['WhatsApp', 'LinkedIn'], collect($res->json('links'))->map(fn ($l) => str_contains($l['base_url'], 'wa.me') ? 'WhatsApp' : 'LinkedIn')->all());
        $this->assertSame([['key' => 'analytics:buffer', 'type' => 'tap', 'card_id' => $card->id]], array_map(fn ($e) => array_intersect_key($e, array_flip(['key', 'type', 'card_id'])), $this->events));
    }

    public function test_profile_by_slug_increments_owner_tap_counter(): void
    {
        $card = $this->cardWithLinks();

        $this->getJson('/api/mona-ali')->assertOk();
        $this->getJson('/api/mona-ali')->assertOk();

        $this->assertSame(2, (int) $card->user->statistics()->value('taps_count'));
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->assertMatchesSnapshot($this->getJson('/api/nobody-here'), 'public.slug.not-found');
        $this->assertSame([], $this->events);
    }

    public function test_frozen_card_returns_403(): void
    {
        $this->cardWithLinks(['status' => 'FROZEN']);

        $this->assertMatchesSnapshot($this->getJson('/api/mona-ali'), 'public.slug.frozen');
    }

    /** FIXED (finding #6): BLOCKED cards are hidden like FROZEN/SUSPENDED ones. */
    public function test_blocked_card_is_hidden(): void
    {
        $this->cardWithLinks(['status' => 'BLOCKED']);

        $this->assertMatchesSnapshot($this->getJson('/api/mona-ali'), 'public.slug.blocked');
        $this->assertSame([], $this->events);
    }

    public function test_company_slug_returns_company_card_without_user(): void
    {
        $company = $this->makeCompany(['slug' => 'acme']);
        Card::create(['company_id' => $company->id, 'card_number' => 1, 'full_name' => 'Acme', 'type' => 'COMPANY', 'is_primary' => true]);

        $res = $this->getJson('/api/acme')->assertOk();

        $this->assertMatchesSnapshot($res, 'public.slug.company');
    }

    public function test_profile_by_card_number_and_slug(): void
    {
        $this->cardWithLinks();

        $res = $this->getJson('/api/1/mona-ali')->assertOk();

        $this->assertMatchesSnapshot($res, 'public.card-number.individual');
        $this->assertCount(1, $this->events);
    }

    public function test_card_number_lookup_errors(): void
    {
        $this->cardWithLinks(['status' => 'SUSPENDED']);

        $this->assertMatchesSnapshot($this->getJson('/api/1/nobody'), 'public.card-number.user-not-found');
        $this->assertMatchesSnapshot($this->getJson('/api/9/mona-ali'), 'public.card-number.card-not-found');
        $this->assertMatchesSnapshot($this->getJson('/api/1/mona-ali'), 'public.card-number.suspended');
    }

    public function test_nfc_tag_renders_seo_page_redirecting_to_profile(): void
    {
        $card = $this->cardWithLinks();
        $tag = $this->makeTag(['user_id' => $card->user_id, 'status' => 'CLAIMED', 'assigned' => 1]);

        $res = $this->get("/api/tag/{$tag->id}")->assertOk();

        $res->assertSee('https://admin.itap.qa/1/mona-ali', false);
        $res->assertSee('Mona Ali | Engineer', false);
    }

    public function test_nfc_tag_errors_render_html_pages(): void
    {
        $blacklisted = $this->makeTag(['status' => 'BLACKLISTED', 'assigned' => 1]);
        $unlinked = $this->makeTag();

        $this->get("/api/tag/{$blacklisted->id}")->assertNotFound()->assertSee('Invalid NFC Tag');
        $this->get("/api/tag/{$unlinked->id}")->assertNotFound()->assertSee('Tag is not linked to any profile');
        $this->get('/api/tag/does-not-exist')->assertNotFound()->assertSee('Invalid NFC Tag');
    }
}
