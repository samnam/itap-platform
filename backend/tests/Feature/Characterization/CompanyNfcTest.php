<?php

namespace Tests\Feature\Characterization;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Finding #52: company NFC tag issuing and assignment. */
class CompanyNfcTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public function test_company_issues_cards_only_with_its_own_tags(): void
    {
        $company = $this->makeCompany();
        $other = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $ownTag = $this->makeTag(['company_id' => $company->id]);
        $warehouseTag = $this->makeTag();
        $othersTag = $this->makeTag(['company_id' => $other->id]);
        $this->actingAs($company);

        foreach ([$warehouseTag, $othersTag] as $tag) {
            $this->postJson('/api/company/cards/issue', ['user_id' => $employee->user_id, 'tag_id' => $tag->id])->assertNotFound();
            $this->assertSame('IN_STOCK', $tag->fresh()->status);
        }
        $this->postJson('/api/company/cards/issue', ['user_id' => $employee->user_id, 'tag_id' => $ownTag->id])->assertSuccessful();
    }

    public function test_tags_are_assigned_only_to_the_companys_employees(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $outsider = $this->makeUser();
        $tag = $this->makeTag(['company_id' => $company->id]);
        $blacklisted = $this->makeTag(['company_id' => $company->id, 'status' => 'BLACKLISTED']);
        $this->actingAs($company);

        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tag->id, 'user_id' => $outsider->id])->assertUnprocessable();
        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $blacklisted->id, 'user_id' => $employee->user_id])->assertStatus(400);
        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tag->id, 'user_id' => $employee->user_id])->assertOk();
        $this->assertSame([$employee->user_id, 'BLACKLISTED'], [(int) $tag->fresh()->user_id, $blacklisted->fresh()->status]);
    }
}
