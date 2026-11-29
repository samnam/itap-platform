<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AssertsLegacyContract;
use Tests\Support\SeedsItapData;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use AssertsLegacyContract, RefreshDatabase, SeedsItapData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedItap();
    }

    public static function contractEndpoints(): array
    {
        return [
            'statistics' => ['/api/admin/statistics', 'admin.statistics'],
            'search counts' => ['/api/admin/search/counts', 'admin.search.counts'],
            'individuals' => ['/api/admin/search?type=individuals&per_page=2', 'admin.search.individuals'],
            'companies' => ['/api/admin/search?type=companies&per_page=2', 'admin.search.companies'],
            'employees' => ['/api/admin/search?type=employees&per_page=2', 'admin.search.employees'],
            'orders stats' => ['/api/admin/orders-stats', 'admin.orders-stats'],
            'orders' => ['/api/admin/orders?per_page=2', 'admin.orders'],
            'nfc tags' => ['/api/admin/nfc-tags?per_page=2', 'admin.nfc-tags'],
            'notification history' => ['/api/admin/notifications/history?per_page=2', 'admin.notifications.history'],
            'products' => ['/api/products', 'products'],
        ];
    }

    #[DataProvider('contractEndpoints')]
    public function test_endpoint_matches_legacy_contract(string $url, string $fixture): void
    {
        $res = $this->actingAs($this->admin)->getJson($url)->assertOk();

        $this->assertMatchesLegacy($res, $fixture);
        $this->assertStringNotContainsString('tok-', $res->getContent(), 'push tokens must never be returned');
    }

    public function test_admin_routes_reject_non_admins(): void
    {
        $this->getJson('/api/admin/statistics')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/admin/statistics')->assertForbidden();
    }

    public function test_order_status_update(): void
    {
        $order = Order::first();

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertOk();
        $this->assertSame('shipped', $order->fresh()->status);

        $this->actingAs($this->admin)->putJson("/api/admin/orders/{$order->id}/status", ['status' => 'bogus'])->assertUnprocessable();
    }

    public function test_bulk_delete_never_removes_super_admins(): void
    {
        $victim = User::factory()->create();

        $res = $this->actingAs($this->admin)->postJson('/api/admin/users/bulk-delete', ['ids' => [$victim->id, $this->admin->id]])
            ->assertStatus(207);

        $this->assertSame(1, $res->json('deleted_count'));
        $this->assertModelMissing($victim);
        $this->assertModelExists($this->admin);
    }

    public function test_send_notification_targets_selected_users(): void
    {
        $target = User::factory()->create(['fcm_token' => 'tok-x']);

        $this->actingAs($this->admin)->postJson('/api/admin/notifications/send', ['title' => 'Hi', 'body' => 'There', 'user_ids' => [$target->id]])
            ->assertOk()->assertJsonPath('sent_count', 1);

        $this->assertSame(1, $target->notifications()->count());
    }
}
