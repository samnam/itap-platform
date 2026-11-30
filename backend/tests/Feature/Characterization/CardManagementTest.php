<?php

namespace Tests\Feature\Characterization;

use App\Models\Card;
use App\Models\Company;
use App\Models\NfcInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Characterization: signed-in card management (CardController + IssuesCards trait). */
class CardManagementTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    public function test_my_cards_for_individual_is_a_list(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);

        $this->assertMatchesSnapshot($this->actingAs($user)->getJson('/api/cards/me'), 'cards.me.individual');
    }

    public function test_my_cards_for_company_is_a_single_object_or_404(): void
    {
        $company = $this->makeCompany();
        $this->actingAs($company)->getJson('/api/cards/me')->assertNotFound()->assertExactJson([]);

        Card::create(['company_id' => $company->id, 'full_name' => 'Acme', 'type' => 'COMPANY']);
        $res = $this->actingAs($company)->getJson('/api/cards/me')->assertOk();
        $this->assertSame('Acme', $res->json('full_name'));
    }

    public function test_primary_card_endpoint_returns_a_list(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);

        $this->assertMatchesSnapshot($this->actingAs($user)->getJson('/api/cards/primary'), 'cards.primary.individual');
    }

    public function test_update_profile(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user);

        $res = $this->actingAs($user)->putJson("/api/cards/{$card->id}/profile", ['full_name' => 'Mona A.', 'theme_id' => 'CLASSIC', 'position' => 'CTO']);

        $this->assertMatchesSnapshot($res, 'cards.profile.updated');
        $this->actingAs($user)->putJson("/api/cards/{$card->id}/profile", ['theme_id' => 'NEON'])->assertUnprocessable();
    }

    public function test_employee_card_edits_need_permission(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user, ['type' => 'EMPLOYEE', 'settings' => ['can_employee_edit' => false]]);

        $this->actingAs($user)->putJson("/api/cards/{$card->id}/profile", ['bio' => 'x'])->assertForbidden();
    }

    /** FIXED (finding #10): someone else's (or a missing) card returns 404 (was a 500 crash). */
    public function test_foreign_card_actions_return_404(): void
    {
        $owner = $this->makeUser();
        $card = $this->makeCard($owner);
        $intruder = $this->makeUser();

        $this->assertMatchesSnapshot($this->actingAs($intruder)->putJson("/api/cards/{$card->id}/profile", ['bio' => 'hacked']), 'cards.not-found');
        $this->actingAs($intruder)->patchJson("/api/cards/{$card->id}/primary")->assertNotFound();
        $this->actingAs($intruder)->postJson("/api/cards/{$card->id}/freeze")->assertNotFound();
        $this->actingAs($intruder)->post("/api/cards/{$card->id}/upload-image", [], ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame('Hello from Doha', $card->fresh()->bio);
        $this->assertSame('ACTIVE', $card->fresh()->status);
    }

    public function test_upload_card_image(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();
        $card = $this->makeCard($user);

        $res = $this->actingAs($user)->post("/api/cards/{$card->id}/upload-image", ['image' => UploadedFile::fake()->image('me.jpg'), 'type' => 'cover'], ['Accept' => 'application/json'])->assertOk();

        $this->assertStringStartsWith('covers/', $card->fresh()->cover_image);
        $this->assertSame('Cover image updated successfully', $res->json('message'));
        $this->actingAs($user)->post('/api/cards/00000000-0000-0000-0000-000000000000/upload-image', [], ['Accept' => 'application/json'])->assertNotFound();
    }

    public function test_set_primary_and_freeze(): void
    {
        $user = $this->makeUser();
        $first = $this->makeCard($user);
        $second = $this->makeCard($user, ['force_new' => true, 'full_name' => 'Second', 'is_primary' => false]);
        $this->assertSame([1, true, 2, false], [$first->card_number, $first->is_primary, $second->card_number, $second->is_primary]);

        $this->assertMatchesSnapshot($this->actingAs($user)->patchJson("/api/cards/{$second->id}/primary"), 'cards.primary.set');
        $this->assertSame([false, true], [$first->fresh()->is_primary, $second->fresh()->is_primary]);

        $this->assertMatchesSnapshot($this->actingAs($user)->postJson("/api/cards/{$first->id}/freeze"), 'cards.freeze.frozen');
        $this->assertMatchesSnapshot($this->actingAs($user)->patchJson("/api/cards/{$first->id}/primary"), 'cards.primary.inactive');
        $this->assertMatchesSnapshot($this->actingAs($user)->postJson("/api/cards/{$first->id}/freeze"), 'cards.freeze.unfrozen');
    }

    /** FIXED (finding #3): a company setting its primary card no longer touches the user with the same id. */
    public function test_company_set_primary_only_affects_its_own_cards(): void
    {
        $victim = $this->makeUser();
        $victimCard = $this->makeCard($victim);
        $company = $this->makeCompany();
        $company->forceFill(['id' => $victim->id])->save();
        $companyCard = Card::create(['company_id' => $company->id, 'full_name' => 'Acme', 'type' => 'COMPANY']);

        $this->actingAs(Company::find($victim->id))->patchJson("/api/cards/{$companyCard->id}/primary")->assertOk();

        $this->assertTrue($victimCard->fresh()->is_primary);
        $this->assertTrue($companyCard->fresh()->is_primary);
    }

    public function test_virtual_card_gets_next_number_and_is_not_primary(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);

        $res = $this->actingAs($user)->postJson('/api/cards/virtual', ['email' => 'work@example.test']);

        $this->assertMatchesSnapshot($res, 'cards.virtual.created');
    }

    /** FIXED (finding #11): internal errors are logged, not sent to the client. */
    public function test_virtual_card_failure_hides_internal_error(): void
    {
        $res = $this->actingAs($this->makeCompany())->postJson('/api/cards/virtual');

        $this->assertMatchesSnapshot($res, 'cards.virtual.failed');
        $this->assertStringNotContainsString('SQLSTATE', $res->getContent());
    }

    public function test_claim_links_tag_to_primary_card(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);
        $tag = $this->makeTag();

        $res = $this->actingAs($user)->postJson('/api/cards/claim', ['tagId' => "https://in.itap.qa/{$tag->id}?src=nfc"]);

        $this->assertMatchesSnapshot($res, 'cards.claim.ok');
        $this->assertSame(['CLAIMED', $user->id], [$tag->fresh()->status, (int) $tag->fresh()->user_id]);
    }

    public function test_claim_errors(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);
        $taken = $this->makeTag(['status' => 'CLAIMED', 'assigned' => 1, 'user_id' => $this->makeUser()->id]);

        $this->assertMatchesSnapshot($this->actingAs($user)->postJson('/api/cards/claim', ['tagId' => $taken->id]), 'cards.claim.taken');
        $this->assertMatchesSnapshot($this->actingAs($user)->postJson('/api/cards/claim', ['tagId' => 'nope']), 'cards.claim.invalid');
    }

    /** FIXED (finding #8): blacklisted, lost or suspended tags can't be claimed. */
    public function test_unavailable_tags_cannot_be_claimed(): void
    {
        $user = $this->makeUser();
        $this->makeCard($user);

        foreach (['BLACKLISTED', 'LOST', 'SUSPENDED'] as $status) {
            $tag = $this->makeTag(['status' => $status]);
            $this->assertMatchesSnapshot($this->actingAs($user)->postJson('/api/cards/claim', ['tagId' => $tag->id]), 'cards.claim.unavailable');
            $this->assertSame($status, NfcInventory::find($tag->id)->status);
        }
    }

    /** FIXED (finding #9): deleting a card keeps the other cards' numbers (printed QR links stay valid). */
    public function test_delete_card_keeps_numbers_and_promotes_primary(): void
    {
        $user = $this->makeUser();
        $first = $this->makeCard($user);
        $second = $this->makeCard($user, ['force_new' => true, 'is_primary' => false]);

        $this->assertMatchesSnapshot($this->actingAs($user)->deleteJson("/api/cards/{$first->id}"), 'cards.delete.reordered');
        $this->assertSame([2, true], [$second->fresh()->card_number, $second->fresh()->is_primary]);

        $this->assertMatchesSnapshot($this->actingAs($user)->deleteJson("/api/cards/{$second->id}"), 'cards.delete.recreated-default');
        $this->assertSame(1, $user->cards()->count());
    }
}
