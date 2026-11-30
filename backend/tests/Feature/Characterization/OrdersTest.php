<?php

namespace Tests\Feature\Characterization;

use App\Models\Order;
use App\Models\Product;
use App\Models\Varianse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Orders: public checkout (POST /api/order) and the signed-in order routes. */
class OrdersTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    private Varianse $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $product = Product::create(['name' => 'NFC Card', 'slug' => 'nfc-card', 'description' => 'x']);
        $this->variant = Varianse::create(['product_id' => $product->id, 'price' => 99, 'qty' => 50, 'colors' => 'black']);
    }

    private function order(array $extra = [])
    {
        return $this->postJson('/api/order', $extra + ['varianse_id' => $this->variant->id, 'qty' => 2, 'address' => 'Doha', 'email' => 'Guest@Example.test', 'phone_num' => '+97450000000']);
    }

    public function test_guest_checkout_reserves_stock_and_links_existing_account_by_email(): void
    {
        $user = $this->makeUser(['email' => 'guest@example.test']);

        $this->assertMatchesSnapshot($this->order(), 'orders.created');
        $this->assertSame(48, $this->variant->fresh()->qty);
        $this->assertSame([$user->id, '198.00'], [(int) Order::sole()->user_id, Order::sole()->total_cost]);

        $this->actingAs($user)->getJson('/api/order')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_out_of_stock(): void
    {
        $this->variant->update(['qty' => 3]);

        $this->assertMatchesSnapshot($this->order(['qty' => 4]), 'orders.out-of-stock');
        $this->assertSame(3, $this->variant->fresh()->qty);
    }

    /** FIXED (finding #36): at most 10 items per order. */
    public function test_order_quantity_is_capped(): void
    {
        $this->order(['qty' => 11])->assertUnprocessable()->assertJsonValidationErrors('qty');
    }

    /** FIXED (finding #36): checkout is limited to 5 orders a minute per IP, so stock can't be drained with fake orders. */
    public function test_checkout_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->order(['qty' => 1])->assertCreated();
        }
        $this->order(['qty' => 1])->assertStatus(429);
        $this->assertSame(45, $this->variant->fresh()->qty);
    }

    /** FIXED (finding #37): only pending orders can be changed by the customer; shipped ones can't be cancelled. */
    public function test_customers_change_only_pending_orders(): void
    {
        $user = $this->makeUser(['email' => 'guest@example.test']);
        $this->order();
        $order = Order::sole();
        $this->actingAs($user);

        $this->putJson("/api/order/{$order->id}", ['address' => 'Lusail'])->assertOk();

        $order->update(['status' => 'shipped']);
        $this->putJson("/api/order/{$order->id}", ['qty' => 5])->assertStatus(409);
        $this->deleteJson("/api/order/{$order->id}")->assertStatus(409);
        $this->assertSame([2, 'shipped', 48], [(int) $order->fresh()->qty, $order->fresh()->status, $this->variant->fresh()->qty]);
    }

    /** FIXED (finding #38): guest checkout works for people without an account (was a 500: orders.user_id NOT NULL). */
    public function test_guest_without_account_can_order(): void
    {
        $this->order()->assertCreated();
        $this->assertNull(Order::sole()->user_id);
    }

    /** Orders are kept (unlinked) when the customer deletes their account. */
    public function test_orders_survive_account_deletion(): void
    {
        $user = $this->makeUser(['email' => 'guest@example.test']);
        $this->order();
        $user->delete();

        $this->assertNull(Order::sole()->user_id);
    }

    public function test_customer_cancels_pending_order_and_stock_returns(): void
    {
        $user = $this->makeUser(['email' => 'guest@example.test']);
        $this->order();

        $this->assertMatchesSnapshot($this->actingAs($user)->deleteJson('/api/order/'.Order::sole()->id), 'orders.cancelled');
        $this->assertSame(50, $this->variant->fresh()->qty);
    }

    public function test_strangers_cannot_change_or_cancel_orders(): void
    {
        $this->order();
        $this->actingAs($this->makeUser());

        $this->putJson('/api/order/'.Order::sole()->id, ['address' => 'x'])->assertForbidden();
        $this->deleteJson('/api/order/'.Order::sole()->id)->assertNotFound();
    }
}
