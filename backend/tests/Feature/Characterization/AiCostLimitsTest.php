<?php

namespace Tests\Feature\Characterization;

use App\Jobs\ProcessAiCardVideoAnimation;
use App\Models\AiAutomationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Finding #53: paid AI video generation had no limits. */
class AiCostLimitsTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_one_animation_at_a_time_per_card(): void
    {
        $user = $this->makeUser();
        $card = $this->makeCard($user, ['profile_image' => 'avatars/me.jpg']);
        $this->actingAs($user);

        $this->postJson('/api/ai/animate_card_image', ['card_id' => $card->id])->assertOk();
        $this->postJson('/api/ai/animate_card_image', ['card_id' => $card->id])->assertStatus(409);

        Queue::assertPushed(ProcessAiCardVideoAnimation::class, 1);
    }

    public function test_daily_animation_limit_per_user(): void
    {
        config(['itap.ai.animations_per_day' => 2]);
        $user = $this->makeUser();
        $this->actingAs($user);

        for ($i = 0; $i < 3; $i++) {
            $card = $this->makeCard($user, ['force_new' => true, 'is_primary' => false, 'profile_image' => "avatars/$i.jpg"]);
            $res = $this->postJson('/api/ai/animate_card_image', ['card_id' => $card->id]);
            AiAutomationRequest::query()->update(['status' => 'completed']);
        }

        $res->assertStatus(429);
        Queue::assertPushed(ProcessAiCardVideoAnimation::class, 2);
    }
}
