<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CardEvent;
use App\Models\Lead;
use App\Models\NfcTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

class CompanyApiTest extends TestCase
{
    use CompanyFixtures, RefreshDatabase;

    private $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        [$this->company, $this->owner] = $this->makeCompany('Acme');
        $this->actingAs($this->owner);
    }

    public function test_update_profile_info(): void
    {
        $this->putJson('/api/company/profile/info', ['name' => 'Acme Qatar', 'website' => 'https://acme.qa', 'employees_size' => '10 - 50'])
            ->assertOk()->assertJsonPath('data.name', 'Acme Qatar');

        $this->putJson('/api/company/profile/info', ['website' => 'not a url'])->assertUnprocessable();
    }

    public function test_create_employee_creates_login_and_primary_card(): void
    {
        $dept = $this->company->departments()->create(['name' => 'Sales']);

        $res = $this->post('/api/company/employees', [
            'fName' => 'Mona', 'lName' => 'Ali', 'email' => 'mona@acme.test', 'position' => 'Rep',
            'department_id' => $dept->id, 'role' => 'employee', 'status' => 'active', 'age' => '26-36', 'slug' => 'mona-ali',
            'profile_image' => UploadedFile::fake()->image('me.jpg', 200, 200)->size(100),
        ], ['Accept' => 'application/json'])->assertCreated();

        $user = User::where('email', 'mona@acme.test')->firstOrFail();
        $this->assertSame('employee', $user->type);
        $this->assertSame('mona-ali', $res->json('data.slug'));
        $this->assertNotNull($res->json('data.card_id'));
        $this->assertTrue(Card::where('user_id', $user->id)->where('is_primary', true)->exists());
        Storage::disk('public')->assertExists($user->profile_image);

        // Slug is now taken; duplicate email rejected.
        $this->getJson('/api/company/employees/slug/check?slug=mona-ali')->assertJson(['available' => false]);
        $this->getJson('/api/company/employees/slug/check?slug=mona-ali&employee_id='.$res->json('data.id'))->assertJson(['available' => true]);
        $this->postJson('/api/company/employees', ['fName' => 'X', 'email' => 'mona@acme.test'])->assertUnprocessable();
    }

    public function test_update_employee_with_legacy_method_spoofing(): void
    {
        $emp = $this->makeEmployee($this->company);

        $this->post("/api/company/employees/{$emp->id}/info", ['_method' => 'PUT', 'position' => 'Manager', 'fName' => 'New'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.position', 'Manager');
        $this->assertSame('New', $emp->user->fresh()->fName);
    }

    public function test_delete_employee_releases_their_tags(): void
    {
        $emp = $this->makeEmployee($this->company);
        $tag = NfcTag::create(['company_id' => $this->company->id, 'user_id' => $emp->user_id, 'status' => 'CLAIMED']);

        $this->deleteJson("/api/company/employees/{$emp->id}")->assertOk();
        $this->assertModelMissing($emp);
        $this->assertSame('IN_STOCK', $tag->fresh()->status);
    }

    public function test_departments_crud_import_export(): void
    {
        $id = $this->postJson('/api/company/departments', ['name' => 'Sales', 'description' => 'Field team', 'status' => 'active'])->assertCreated()->json('data.id');
        $this->postJson('/api/company/departments', ['name' => 'Sales'])->assertUnprocessable(); // unique per company
        $this->putJson("/api/company/departments/$id", ['status' => 'inactive'])->assertOk()->assertJsonPath('data.status', 'inactive');

        $csv = UploadedFile::fake()->createWithContent('d.csv', "name,description,status\nSales,Updated,active\nMarketing,,active\n,,\n");
        $this->post('/api/company/departments/import', ['file' => $csv], ['Accept' => 'application/json'])
            ->assertOk()->assertJson(['created' => 1, 'updated' => 1, 'skipped_lines' => [4]]);

        $export = $this->get('/api/company/departments/export')->assertOk();
        $this->assertStringContainsString('Marketing', $export->streamedContent());

        $this->deleteJson("/api/company/departments/$id")->assertOk();
        $this->assertCount(1, $this->getJson('/api/company/departments')->json('data'));
    }

    public function test_locations_keep_a_single_headquarters(): void
    {
        $first = $this->postJson('/api/company/locations', ['name' => 'Doha', 'headquarters' => true])->json('data.id');
        $this->postJson('/api/company/locations', ['name' => 'Lusail', 'headquarters' => true])->assertCreated();

        $list = collect($this->getJson('/api/company/locations')->json('data'));
        $this->assertSame(['Lusail'], $list->where('headquarters', true)->pluck('name')->all());
        $this->putJson("/api/company/locations/$first", ['name' => 'Doha West'])->assertOk();
        $this->deleteJson("/api/company/locations/$first")->assertOk();
    }

    public function test_services_with_image_and_reorder(): void
    {
        $a = $this->post('/api/company/services', ['name' => 'Design', 'price' => '150', 'is_active' => '1', 'image' => UploadedFile::fake()->image('s.png')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.price', '150.00')->json('data');
        $this->assertNotNull($a['image_url']);
        $b = $this->postJson('/api/company/services', ['name' => 'Build'])->json('data.id');

        $this->postJson('/api/company/services/reorder', ['ids' => [$b, $a['id']]])->assertOk();
        $this->assertSame(['Build', 'Design'], collect($this->getJson('/api/company/services')->json('data'))->pluck('name')->all());

        $this->post("/api/company/services/{$a['id']}", ['name' => 'Design+'], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.name', 'Design+');
        $this->deleteJson("/api/company/services/{$a['id']}")->assertOk();
    }

    public function test_media_upload_grouped_by_type_and_rejects_wrong_files(): void
    {
        $this->post('/api/company/media', ['type' => 'photos', 'files' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]], ['Accept' => 'application/json'])->assertCreated();
        $this->post('/api/company/media', ['type' => 'photo', 'files' => [UploadedFile::fake()->create('x.exe', 10)]], ['Accept' => 'application/json'])->assertUnprocessable();

        $res = $this->getJson('/api/company/media')->assertOk();
        $this->assertCount(2, $res->json('data.photos'));
        $this->assertSame([], $res->json('data.videos'));
        $this->deleteJson('/api/company/media/'.$res->json('data.photos.0.id'))->assertOk();
    }

    public function test_business_hours_replace_the_week(): void
    {
        $this->postJson('/api/company/business-hours', ['hours' => [
            ['day' => 'sunday', 'start_time' => '08:00', 'end_time' => '17:00', 'is_closed' => false],
            ['day' => 'friday', 'start_time' => '08:00', 'end_time' => '12:00', 'is_closed' => true],
        ]])->assertOk();

        $hours = collect($this->getJson('/api/company/business-hours')->json('data'))->keyBy('day');
        $this->assertSame('08:00', $hours['sunday']['start_time']);
        $this->assertNull($hours['friday']['start_time']); // closed days drop times

        $this->postJson('/api/company/business-hours', ['hours' => [['day' => 'funday']]])->assertUnprocessable();
    }

    public function test_branding_and_qr_config(): void
    {
        $this->post('/api/company/settings/branding', ['template' => 'modern', 'primary_color' => '#0D6EFD', 'secondary_color' => '#111111', 'font' => 'Cairo', 'logo' => UploadedFile::fake()->image('l.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.branding.primary_color', '#0D6EFD');
        $this->assertNotNull($this->getJson('/api/company/settings/branding')->json('data.logo_url'));
        $this->post('/api/company/settings/branding', ['primary_color' => 'blue'], ['Accept' => 'application/json'])->assertUnprocessable();

        $cfg = ['width' => 480, 'height' => 480, 'margin' => 4, 'shape' => 'square', 'dotsOptions' => ['color' => '#000000', 'type' => 'rounded']];
        $this->putJson('/api/company/settings/qr-config', $cfg)->assertOk()->assertJsonPath('config.width', 480);
        $this->getJson('/api/company/settings/qr-config')->assertJsonPath('config.dotsOptions.type', 'rounded');
        $this->putJson('/api/company/settings/qr-config', ['width' => 5])->assertStatus(400)->assertJsonStructure(['errors' => ['width']]);
    }

    public function test_lead_notification_settings(): void
    {
        $this->getJson('/api/company/leads/notification-settings')->assertOk()->assertJson(['frequency' => 'instant', 'enabled' => true]);

        $this->putJson('/api/company/leads/notification-settings', ['emails' => ['a@acme.test', 'b@acme.test'], 'frequency' => 'daily', 'daily_time' => '09:30', 'enabled' => true])
            ->assertOk()->assertJson(['emails' => ['a@acme.test', 'b@acme.test'], 'daily_time' => '09:30']);
        $this->putJson('/api/company/leads/notification-settings', ['emails' => ['bad'], 'frequency' => 'daily'])
            ->assertUnprocessable()->assertJsonValidationErrors(['emails.0', 'daily_time']);
        $this->postJson('/api/company/leads/notification-settings/resubscribe')->assertOk()->assertJson(['unsubscribed_at' => null]);
    }

    public function test_nfc_tags_assign_unassign_blacklist(): void
    {
        $emp = $this->makeEmployee($this->company);
        $tag = NfcTag::create(['company_id' => $this->company->id, 'status' => 'IN_STOCK']);

        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tag->id, 'user_id' => $emp->user_id])->assertOk()->assertJsonPath('data.status', 'CLAIMED');
        $this->assertCount(1, $this->getJson('/api/company/nfc-tags?status=CLAIMED')->json('data.data'));
        $this->postJson("/api/company/nfc-tags/{$tag->id}/unassign")->assertOk()->assertJsonPath('data.status', 'IN_STOCK');
        $this->postJson("/api/company/nfc-tags/{$tag->id}/blacklist")->assertOk()->assertJsonPath('data.status', 'BLACKLISTED');
        $this->postJson('/api/company/nfc-tags/assign', ['tag_id' => $tag->id, 'user_id' => $emp->user_id])->assertUnprocessable();
    }

    public function test_analytics_endpoints_return_the_shapes_the_dashboard_parses(): void
    {
        $emp = $this->makeEmployee($this->company, 'employee', ['fName' => 'Top']);
        $card = Card::create(['user_id' => $emp->user_id, 'company_id' => $this->company->id]);
        foreach (['tap', 'tap', 'view', 'save'] as $e) {
            CardEvent::create(['card_id' => $card->id, 'user_id' => $emp->user_id, 'company_id' => $this->company->id, 'event' => $e,
                'device' => 'Mobile', 'browser' => 'Safari', 'platform' => 'iOS', 'city' => 'Doha', 'country' => 'QA']);
        }
        Lead::create(['card_id' => $card->id, 'user_id' => $emp->user_id, 'company_id' => $this->company->id, 'name' => 'L1', 'lat' => 25.2854, 'lng' => 51.531]);
        Lead::create(['company_id' => $this->company->id, 'name' => 'L2']);

        $this->getJson('/api/company/analytics/overview')->assertOk()
            ->assertJson(['employees_count' => 1, 'total_taps' => 3, 'total_leads' => 2, 'analytic_map' => [['country' => 'QA', 'count' => 3]]]);

        $act = $this->getJson('/api/company/analytics/activity?days=7')->assertOk();
        $this->assertCount(7, $act->json('categories'));
        $this->assertSame(3, array_sum($act->json('series.0.data')));

        $this->getJson('/api/company/analytics/devices')->assertOk()
            ->assertJsonPath('platforms.labels', ['iOS'])->assertJsonPath('cities.series', [3]);

        $this->getJson('/api/company/analytics/leads-heatmap')->assertOk()
            ->assertJson(['data' => ['total_leads_included' => 1, 'total_leads_excluded' => 1, 'points' => [['lat' => 25.29, 'lng' => 51.53, 'intensity' => 1]]]]);

        $top = $this->getJson('/api/company/analytics/top-employees')->assertOk();
        $this->assertSame('Top', explode(' ', $top->json('data.0.name'))[0]);
        $this->assertSame(1, $top->json('data.0.rank'));
        $this->assertNotNull($top->json('next_refresh_at'));
    }

    public function test_public_company_profile_shows_only_public_fields(): void
    {
        $emp = $this->makeEmployee($this->company, 'employee', ['email' => 'private@acme.test']);
        $this->company->services()->create(['name' => 'Hidden', 'is_active' => false]);
        $this->company->services()->create(['name' => 'Shown', 'is_active' => true]);

        $res = $this->getJson('/api/company/acme')->assertOk()->assertJsonPath('data.name', 'Acme');

        $this->assertSame(['Shown'], collect($res->json('data.services'))->pluck('name')->all());
        $this->assertCount(1, $res->json('data.team'));
        $this->assertStringNotContainsString('private@acme.test', $res->getContent());
        $this->assertStringNotContainsString('owner_user_id', $res->getContent());
        $this->getJson('/api/company/nope')->assertNotFound();
    }
}
