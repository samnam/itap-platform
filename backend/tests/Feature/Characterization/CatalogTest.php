<?php

namespace Tests\Feature\Characterization;

use App\Models\LinkType;
use App\Models\Product;
use App\Models\Varianse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\Support\MatchesSnapshots;
use Tests\TestCase;

/** Characterization: public product catalogue and link types (baseline for the Laravel upgrade). */
class CatalogTest extends TestCase
{
    use LegacyTestData, MatchesSnapshots, RefreshDatabase;

    private function product(): Product
    {
        $product = Product::create(['name' => 'iTap NFC Card', 'slug' => 'itap-nfc-card', 'subtitle' => 'Best seller', 'description' => '**Smart card**', 'compatibility' => 'All NFC phones']);
        Varianse::create(['product_id' => $product->id, 'price' => 99, 'qty' => 25, 'colors' => '#000000']);

        return $product;
    }

    public function test_public_product_list_and_detail(): void
    {
        $product = $this->product();

        $this->assertMatchesSnapshot($this->getJson('/api/products'), 'catalog.products.list');
        $this->assertMatchesSnapshot($this->getJson('/api/products/itap-nfc-card'), 'catalog.products.by-slug');
        $this->getJson("/api/products/{$product->id}")->assertOk();
        $this->assertMatchesSnapshot($this->getJson('/api/products/nope'), 'catalog.products.not-found');
    }

    public function test_link_types_for_signed_in_users(): void
    {
        LinkType::create(['display' => 'Instagram', 'category' => 'social', 'icon' => 'icons/ig.svg', 'base_url' => 'https://instagram.com/']);

        $this->getJson('/api/link-types')->assertUnauthorized();
        $this->assertMatchesSnapshot($this->actingAs($this->makeUser())->getJson('/api/link-types'), 'catalog.link-types');
    }
}
