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

    /** FIXED (finding #26): an individual can't edit links of the company that shares their id. */
    public function test_individual_cannot_edit_links_of_company_with_same_id(): void
    {
        $attacker = $this->makeUser();
        $company = $this->makeCompany();
        $company->forceFill(['id' => $attacker->id])->save();
        $employee = $this->makeEmployee($company);
        $card = Card::create(['user_id' => $employee->user_id, 'company_id' => $company->id, 'full_name' => 'Emp', 'type' => 'EMPLOYEE']);

        $this->actingAs($attacker)->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'https://phish.example'])->assertForbidden();
        $this->assertSame(0, ProfileLink::count());
    }

    /** FIXED (finding #26): a company can't edit links of the individual who shares its id. */
    public function test_company_cannot_edit_links_of_user_with_same_id(): void
    {
        $victim = $this->makeUser();
        $card = $this->makeCard($victim);
        $company = $this->makeCompany();
        $company->forceFill(['id' => $victim->id])->save();

        $this->actingAs(\App\Models\Company::find($victim->id))->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => 'https://phish.example'])->assertForbidden();
    }

    /** FIXED (finding #28): script-carrying link schemes are refused; app deep links still work. */
    public function test_script_urls_are_refused(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);
        $this->actingAs($user);
        $add = fn ($v) => $this->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->website->id, 'value' => $v]);

        $this->assertMatchesSnapshot($add('javascript:alert(document.cookie)'), 'links.unsafe');
        $add(' JavaScript:alert(1)')->assertUnprocessable();
        $add('data:text/html,<script>alert(1)</script>')->assertUnprocessable();
        $add('whatsapp://send?phone=97450000000')->assertCreated();
        $add('tel:+97450000000')->assertCreated();
    }

    public function test_company_admin_employee_manages_company_card_links(): void
    {
        $company = $this->makeCompany();
        $admin = $this->makeEmployee($company, [], ['role' => 'admin']);
        $staff = $this->makeEmployee($company);
        $card = Card::create(['user_id' => $staff->user_id, 'company_id' => $company->id, 'full_name' => 'Staff', 'type' => 'EMPLOYEE']);

        $this->actingAs($admin->user)->postJson('/api/profile/links', ['card_id' => $card->id, 'link_type_id' => $this->instagram->id, 'value' => 'staff'])->assertCreated();
    }
}
