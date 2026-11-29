<?php

namespace Tests\Support;

use App\Models\Card;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\NfcTag;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\PushNotification;

/** A small, fully-populated dataset so every legacy field has a value to check. */
trait SeedsItapData
{
    protected User $admin;

    protected function seedItap(): void
    {
        $this->admin = User::factory()->superAdmin()->create(['email' => 'admin@example.test', 'mName' => 'M', 'fcm_token' => 'tok-admin']);

        $person = User::factory()->create(['fcm_token' => 'tok-1', 'profile_image' => 'https://example.test/a.jpg']);
        $person->metadata()->create(['device_name' => 'iPhone', 'app_version' => '2.1.0']);

        $company = Company::create([
            'name' => 'Acme', 'email' => 'hello@acme.test', 'email_verified_at' => now(), 'industry' => 'IT',
            'phone_num' => '+97444000000', 'address' => 'Doha', 'description' => 'Test co', 'website' => 'https://acme.test',
            'employees_size' => '50 - 100', 'logo' => 'companies/logos/acme.png', 'slug' => 'acme',
        ]);
        $dept = Department::create(['company_id' => $company->id, 'name' => 'Sales']);
        $staff = User::factory()->create(['type' => 'employee', 'sex' => 'Male', 'age' => '30']);
        Employee::create(['user_id' => $staff->id, 'company_id' => $company->id, 'department_id' => $dept->id, 'position' => 'Rep']);
        Card::create(['user_id' => $staff->id, 'company_id' => $company->id, 'is_primary' => true]);

        $product = Product::create(['name' => 'Card', 'slug' => 'card', 'subtitle' => 'Popular', 'description' => '**x**', 'compatibility' => 'All phones']);
        $variant = $product->variances()->create(['price' => 99, 'images' => ['product_images/a.png'], 'colors' => 'black', 'qty' => 10]);

        Order::create(['user_id' => $person->id, 'varianse_id' => $variant->id, 'email' => $person->email, 'phone_num' => '50000000',
            'qty' => 1, 'total_cost' => 99, 'address' => 'Doha', 'status' => 'completed']);

        NfcTag::create(['variant_id' => $variant->id, 'assigned' => 1, 'status' => 'IN_STOCK', 'batch' => 'B1', 'company_id' => $company->id, 'claimed_slug' => 'acme']);

        $person->notify(new PushNotification('Hello', 'World', ['type' => 'video_ai_failed', 'card_id' => 'abc']));
    }
}
