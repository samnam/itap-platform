<?php

namespace Tests\Feature\Characterization;

use App\Models\CompanySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Finding #54: company secrets in API responses. */
class CompanySecretsTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public function test_company_secrets_are_never_returned(): void
    {
        $company = $this->makeCompany();
        CompanySetting::create(['company_id' => $company->id, 'google_business_api_key' => 'AIza-secret-key', 'lead_notification_unsubscribe_token' => 'unsub-secret-token']);
        $staff = $this->makeEmployee($company);

        $asStaff = $this->actingAs($staff->user)->getJson('/api/user')->assertOk()->getContent();
        $asOwner = $this->actingAs($company)->getJson('/api/company/settings')->assertOk();

        foreach ([$asStaff, $asOwner->getContent()] as $body) {
            $this->assertStringNotContainsString('AIza-secret-key', $body);
            $this->assertStringNotContainsString('unsub-secret-token', $body);
        }
        $asOwner->assertJsonPath('settings.google_business_api_key_set', true);
    }

    public function test_saving_settings_without_the_key_keeps_it(): void
    {
        $company = $this->makeCompany();
        CompanySetting::create(['company_id' => $company->id, 'google_business_api_key' => 'AIza-secret-key']);
        $this->actingAs($company);

        $this->postJson('/api/company/settings', ['meta_title' => 'Acme', 'google_business_enabled' => false, 'linkedin_enabled' => false])->assertSuccessful();
        $this->assertSame('AIza-secret-key', CompanySetting::sole()->google_business_api_key);

        $this->postJson('/api/company/settings', ['remove_google_business_api_key' => true, 'google_business_enabled' => false, 'linkedin_enabled' => false])->assertSuccessful();
        $this->assertNull(CompanySetting::sole()->google_business_api_key);
    }
}
