<?php

namespace Tests\Feature\Characterization;

use App\Models\CardHourlyStat;
use App\Models\Company;
use App\Models\Order;
use App\Models\ReviewClaimedUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/**
 * Finding #34: user ids and company ids overlap, so endpoints that look up `user_id = signed-in id`
 * gave company #N the data of user #N. Each test signs in as the company that shares the victim's id.
 */
class AccountTypeIsolationTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    private User $victim;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->victim = $this->makeUser();
        $company = $this->makeCompany();
        $company->forceFill(['id' => $this->victim->id])->save();
        $this->company = Company::find($this->victim->id);
    }

    public function test_statistics_use_the_companys_own_cards(): void
    {
        $card = $this->makeCard($this->victim);
        CardHourlyStat::create(['card_id' => $card->id, 'date' => '2026-11-01', 'hour' => 10, 'taps' => 42, 'leads' => 3]);

        $this->actingAs($this->company)->getJson('/api/statistics')->assertNotFound();
        $this->actingAs($this->company)->getJson('/api/cards/1/statistics')->assertNotFound();
        $this->actingAs($this->victim)->getJson('/api/statistics')->assertOk();
    }

    public function test_wallet_pass_needs_card_ownership(): void
    {
        $card = $this->makeCard($this->victim);

        $this->actingAs($this->company)->getJson("/api/cards/{$card->id}/wallet-pass")->assertForbidden();
    }

    public function test_orders_are_for_individual_accounts_only(): void
    {
        $product = \App\Models\Product::create(['name' => 'Card', 'slug' => 'card', 'description' => 'x']);
        $variant = \App\Models\Varianse::create(['product_id' => $product->id, 'price' => 99, 'qty' => 10]);
        Order::create(['user_id' => $this->victim->id, 'varianse_id' => $variant->id, 'email' => $this->victim->email, 'phone_num' => '+97450000000', 'qty' => 1, 'total_cost' => 99, 'address' => 'Victim home address', 'status' => 'pending']);

        $res = $this->actingAs($this->company)->getJson('/api/order');
        $res->assertForbidden();
        $this->assertStringNotContainsString('Victim home address', $res->getContent());
    }

    public function test_review_redirect_and_ai_and_metadata_are_for_individuals_only(): void
    {
        ReviewClaimedUrl::create(['user_id' => $this->victim->id, 'claimed_url' => 'https://g.page/r/real-review']);

        $this->actingAs($this->company)->getJson('/api/review/claimed-url')->assertForbidden();
        $this->actingAs($this->company)->putJson('/api/review/claimed-url', ['claimed_url' => 'https://phish.example'])->assertForbidden();
        $this->actingAs($this->company)->postJson('/api/ai/remove_animation', ['card_id' => 'x'])->assertForbidden();
        $this->actingAs($this->company)->postJson('/api/metadata', ['device_name' => 'x'])->assertForbidden();

        $this->assertSame('https://g.page/r/real-review', ReviewClaimedUrl::sole()->claimed_url);
    }
}
