<?php

namespace Tests\Feature\Characterization;

use App\Models\Card;
use App\Models\LinkType;
use App\Models\ProfileLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Characterization: /api/profile/links (ProfileLinksController). */
class ProfileLinksTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    private LinkType $instagram;

    private LinkType $website;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instagram = LinkType::create(['display' => 'Instagram', 'category' => 'social', 'icon' => 'icons/ig.svg', 'base_url' => 'https://instagram.com/']);
        $this->website = LinkType::create(['display' => 'Website', 'category' => 'custom', 'icon' => 'icons/web.svg', 'base_url' => null]);
    }

    public function test_owner_adds_lists_updates_reorders_and_deletes_links(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        $this->actingAs($user);

        $a = $this->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->instagram->id, 'value' => 'mona'])->assertCreated();
        $this->assertMatchesSnapshot($a, 'links.created');
        $b = $this->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'https://mona.dev', 'label' => 'Portfolio'])->json('data.id');

        $this->putJson('/api/profile/links/reorder', ['card_id' => $card->id, 'links' => [$b, $a->json('data.id')]])->assertOk();
        $this->putJson("/api/profile/links/{$b}", ['label' => 'Site', 'is_active' => false])->assertOk();

        $list = $this->getJson("/api/profile/links?card_id={$card->id}")->assertOk();
        $this->assertSame(['Site', 'Instagram'], array_column($list->json('data'), 'label'));
        $this->assertSame('https://instagram.com/mona', $list->json('data.1.url'));

        $this->deleteJson("/api/profile/links/{$b}")->assertOk();
        $this->assertSame(1, ProfileLink::count());
    }

    public function test_strangers_are_refused(): void
    {
        $card = $this->makeCard($this->makeUser());
        $link = ProfileLink::create(['card_id' => $card->id, 'link_type_id' => $this->instagram->id, 'url' => 'https://instagram.com/x', 'order' => 1, 'is_active' => true]);
        $this->actingAs($this->makeUser());

        $this->getJson("/api/profile/links?card_id={$card->id}")->assertForbidden();
        $this->putJson("/api/profile/links/{$link->id}", ['value' => 'evil'])->assertForbidden();
        $this->deleteJson("/api/profile/links/{$link->id}")->assertForbidden();
    }

    public function test_company_account_manages_its_employees_card_links(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $card = Card::create(['user_id' => $employee->user_id, 'company_id' => $company->id, 'full_name' => 'Emp', 'type' => 'EMPLOYEE']);

        $this->actingAs($company)->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->instagram->id, 'value' => 'emp'])->assertCreated();
    }

    /** KNOWN ISSUE: an individual whose user id equals a company id can edit that company's cards' links. */
    public function test_individual_can_edit_links_of_company_with_same_id(): void
    {
        $attacker = $this->makeUser();
        $company = $this->makeCompany();
        $company->forceFill(['id' => $attacker->id])->save();
        $employee = $this->makeEmployee($company);
        $card = Card::create(['user_id' => $employee->user_id, 'company_id' => $company->id, 'full_name' => 'Emp', 'type' => 'EMPLOYEE']);

        $this->actingAs($attacker)->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'https://phish.example'])->assertCreated();
    }

    /** KNOWN ISSUE: a company account counts as owner of the individual user with the same id. */
    public function test_company_can_edit_links_of_user_with_same_id(): void
    {
        $victim = $this->makeUser();
        $card = $this->makeCard($victim);
        $company = $this->makeCompany();
        $company->forceFill(['id' => $victim->id])->save();

        $this->actingAs(\App\Models\Company::find($victim->id))->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'https://phish.example'])->assertCreated();
    }

    /** KNOWN ISSUE: link values aren't checked; script URLs can be saved and shown on public profiles. */
    public function test_script_urls_are_accepted(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);

        $this->actingAs($user)->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'javascript:alert(document.cookie)'])->assertCreated();
    }
}
