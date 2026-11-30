<?php

namespace Tests\Feature\Characterization;

use App\Models\Card;
use App\Models\Company;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Characterization: signed-in lead management (LeadController) for individuals and companies. */
class LeadsDashboardTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::shouldReceive('rpush')->andReturn(1);
        Event::fake();
    }

    private function lead(Card $card, array $attrs = []): Lead
    {
        return Lead::create($attrs + ['card_id' => $card->id, 'name' => 'Visitor', 'email' => 'visitor@example.test', 'phone' => '+97455555555', 'connected_with' => 'Card Slug']);
    }

    public function test_owner_lists_adds_updates_and_deletes_leads(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        $this->lead($card);
        $this->actingAs($user);

        $this->assertMatchesSnapshot($this->getJson("/api/cards/{$card->id}/leads"), 'leads.card.list');
        $this->postJson("/api/cards/{$card->id}/leads/manual", ['name' => 'Met at expo', 'email' => 'expo@example.test'])->assertCreated();
        $this->assertCount(2, $this->getJson('/api/cards/leads/all')->json());

        $lead = Lead::where('name', 'Met at expo')->sole();
        $this->putJson("/api/cards/{$card->id}/leads/{$lead->id}", ['name' => 'Renamed', 'email' => 'expo@example.test'])->assertOk()->assertJsonPath('data.name', 'Renamed');
        $this->deleteJson("/api/cards/{$card->id}/leads/{$lead->id}")->assertOk();
        $this->assertSame(1, Lead::count());
    }

    public function test_owner_cannot_touch_other_peoples_leads_via_their_card(): void
    {
        $victimCard = $this->makeCard($this->makeUser());
        $lead = $this->lead($victimCard);
        $this->actingAs($this->makeUser());

        $this->putJson("/api/cards/{$victimCard->id}/leads/{$lead->id}", ['name' => 'x', 'email' => 'x@example.test'])->assertNotFound();
        $this->deleteJson("/api/cards/{$victimCard->id}/leads/{$lead->id}")->assertNotFound();
        $this->getJson("/api/cards/{$victimCard->id}/leads/export?format=vcf")->assertNotFound();
    }

    /** FIXED (finding #30): only people who may manage a card can read its leads. */
    public function test_strangers_cannot_read_a_cards_leads(): void
    {
        $victim = $this->makeUser(['profile_url_slug' => 'victim']);
        $victimCard = $this->makeCard($victim);
        $this->lead($victimCard, ['email' => 'secret-contact@example.test']);

        $cardId = $this->getJson('/api/victim')->json('id'); // public profile reveals the card id
        $res = $this->actingAs($this->makeUser())->getJson("/api/cards/{$cardId}/leads");

        $this->assertMatchesSnapshot($res, 'leads.card.denied');
        $this->assertStringNotContainsString('secret-contact', $res->getContent());
    }

    /** FIXED (finding #31): a company account no longer gets the leads of the user with the same id. */
    public function test_company_does_not_get_leads_of_user_with_same_id(): void
    {
        $victim = $this->makeUser();
        $this->lead($this->makeCard($victim), ['email' => 'secret-contact@example.test']);
        $company = $this->makeCompany();
        $company->forceFill(['id' => $victim->id])->save();

        $res = $this->actingAs(Company::find($victim->id))->getJson('/api/cards/leads/all')->assertOk();
        $this->assertSame([], $res->json());
    }

    public function test_company_lists_all_company_leads_and_transfers_them(): void
    {
        $company = $this->makeCompany();
        $a = $this->makeEmployee($company);
        $b = $this->makeEmployee($company);
        $cardA = Card::create(['user_id' => $a->user_id, 'company_id' => $company->id, 'full_name' => 'A', 'type' => 'EMPLOYEE']);
        $cardB = Card::create(['user_id' => $b->user_id, 'company_id' => $company->id, 'full_name' => 'B', 'type' => 'EMPLOYEE']);
        $lead = $this->lead($cardA);
        $this->lead($this->makeCard($this->makeUser())); // someone else's lead
        $this->actingAs($company);

        $this->assertCount(1, $this->getJson('/api/company/leads/all')->json());
        $this->assertMatchesSnapshot($this->postJson('/api/company/leads/transfer', ['lead_ids' => [$lead->id], 'employee_id' => $b->user_id]), 'leads.transfer.ok');
        $this->assertSame($cardB->id, $lead->fresh()->card_id);
    }

    /** FIXED (finding #32): company admins can see their company's leads (were always refused). */
    public function test_company_admin_sees_company_leads(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeEmployee($company, [], ['role' => 'admin']);
        $staff = $this->makeEmployee($company);
        $this->lead(Card::create(['user_id' => $staff->user_id, 'company_id' => $company->id, 'full_name' => 'S', 'type' => 'EMPLOYEE']));

        $this->assertCount(1, $this->actingAs($admin->user)->getJson('/api/company/leads/all')->assertOk()->json());
    }

    /** FIXED (finding #33): visitor text can't add vCard fields. */
    public function test_vcf_export_escapes_visitor_input(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        $this->lead($card, ['name' => "Eve\r\nURL:https://phish.example"]);

        $vcf = $this->actingAs($user)->get("/api/cards/{$card->id}/leads/export?format=vcf")->assertOk()->getContent();
        $this->assertStringNotContainsString("\r\nURL:", $vcf);
        $this->assertStringContainsString('FN:Eve\\nURL:https://phish.example', $vcf);
    }

    /** FIXED (finding #33): visitor text starting with = + - @ stays plain text in the Excel export. */
    public function test_excel_export_neutralises_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"https://phish.example\")", \App\Exports\LeadsExport::cell('=HYPERLINK("https://phish.example")'));
        $this->assertSame("'+97455555555", \App\Exports\LeadsExport::cell('+97455555555'));
        $this->assertSame('Mona', \App\Exports\LeadsExport::cell('Mona'));
        $this->assertNull(\App\Exports\LeadsExport::cell(null));
    }

    /** FIXED (finding #35): card stats and visitor locations are only for people who manage the card. */
    public function test_card_analytics_are_private(): void
    {
        $owner = $this->makeUser();
        $card = $this->makeCard($owner);
        \App\Models\CardLocationStat::create(['card_id' => $card->id, 'country' => 'Qatar', 'city' => 'Doha', 'visit_count' => 5]);
        $range = ['start_date' => '2026-11-01', 'end_date' => '2026-11-30'];

        $this->actingAs($this->makeUser());
        $this->getJson("/api/cards/{$card->id}/locations")->assertNotFound();
        $this->postJson("/api/cards/{$card->id}/stats", $range)->assertNotFound();

        $this->actingAs($owner);
        $this->assertStringContainsString('Doha', $this->getJson("/api/cards/{$card->id}/locations")->assertOk()->getContent());
        $this->postJson("/api/cards/{$card->id}/stats", $range)->assertOk();
    }
}
