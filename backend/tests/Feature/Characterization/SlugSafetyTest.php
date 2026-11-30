<?php

namespace Tests\Feature\Characterization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Finding #56: profile slugs are built from names and end up in the NFC landing page script. */
class SlugSafetyTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    public function test_landing_page_escapes_the_redirect_url(): void
    {
        $user = $this->makeUser(['profile_url_slug' => 'Eve";alert(document.domain);//-12345']);
        $this->makeCard($user);
        $tag = $this->makeTag(['user_id' => $user->id, 'status' => 'CLAIMED', 'assigned' => 1]);

        $html = $this->get("/api/tag/{$tag->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString('Eve";alert(document.domain)', $html);
    }

    public function test_new_slugs_contain_only_letters_and_digits(): void
    {
        $this->postJson('/api/in.register', [
            'fName' => 'Eve";alert(1);//', 'lName' => 'O\'Brien <b>', 'email' => 'eve@example.test',
            'password' => 'Secret123!', 'phone_num' => '+97450012345',
        ])->assertCreated();

        $this->assertMatchesRegularExpression('/^[\p{L}\p{N}]+-\d{5}(-\d+)?$/u', User::where('email', 'eve@example.test')->value('profile_url_slug'));
    }

    public function test_arabic_names_still_make_readable_slugs(): void
    {
        $this->postJson('/api/in.register', ['fName' => 'سارة', 'lName' => 'القحطاني', 'email' => 'sara@example.test', 'password' => 'Secret123!', 'phone_num' => '+97450012345'])->assertCreated();

        $this->assertSame('سارةالقحطاني-12345', User::where('email', 'sara@example.test')->value('profile_url_slug'));
    }

    public function test_profile_name_change_makes_a_safe_slug(): void
    {
        $user = $this->makeUser(['phone_num' => '+97450012345']);

        $this->actingAs($user)->putJson('/api/profile/info', ['fName' => 'New";x', 'lName' => 'Name/../'])->assertOk();

        $this->assertMatchesRegularExpression('/^[\p{L}\p{N}]+-\d{5}(-\d+)?$/u', $user->fresh()->profile_url_slug);
    }
}
