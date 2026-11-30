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

    /** KNOWN ISSUE (critical): any signed-in user can read any card's leads; card ids are public on profiles. */
    public function test_anyone_signed_in_reads_any_cards_leads(): void
    {
        $victim = $this->makeUser(['profile_url_slug' => 'victim']);
        $victimCard = $this->makeCard($victim);
        $this->lead($victimCard, ['email' => 'secret-contact@example.test']);

        $cardId = $this->getJson('/api/victim')->json('id'); // public profile reveals the card id
        $res = $this->actingAs($this->makeUser())->getJson("/api/cards/{$cardId}/leads")->assertOk();

        $this->assertSame('secret-contact@example.test', $res->json('0.email'));
    }

    /** KNOWN ISSUE: a company account gets the leads of the individual user with the same id. */
    public function test_company_reads_leads_of_user_with_same_id(): void
    {
        $victim = $this->makeUser();
        $this->lead($this->makeCard($victim), ['email' => 'secret-contact@example.test']);
        $company = $this->makeCompany();
        $company->forceFill(['id' => $victim->id])->save();

        $res = $this->actingAs(Company::find($victim->id))->getJson('/api/cards/leads/all')->assertOk();
        $this->assertSame('secret-contact@example.test', $res->json('0.email'));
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

    /** KNOWN ISSUE: company admins (employees) are always refused on company leads (code reads a missing users.company_id). */
    public function test_company_admin_is_refused_company_leads(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeEmployee($company, [], ['role' => 'admin']);

        $this->actingAs($admin->user)->getJson('/api/company/leads/all')->assertForbidden();
    }

    /** KNOWN ISSUE: visitor-typed names are exported unescaped: line breaks inject vCard fields. */
    public function test_vcf_export_lets_visitor_input_inject_fields(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        $this->lead($card, ['name' => "Eve\r\nURL:https://phish.example"]);

        $vcf = $this->actingAs($user)->get("/api/cards/{$card->id}/leads/export?format=vcf")->assertOk()->getContent();
        $this->assertStringContainsString("\r\nURL:https://phish.example\r\n", $vcf);
    }
}
