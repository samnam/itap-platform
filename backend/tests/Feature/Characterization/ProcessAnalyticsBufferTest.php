<?php

namespace Tests\Feature\Characterization;

use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Stevebauman\Location\Facades\Location;
use Stevebauman\Location\Position;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** Characterization: `php artisan analytics:process` turns the Redis buffer into visits and stats. */
class ProcessAnalyticsBufferTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    private function buffer(array $events): void
    {
        $raw = array_map('json_encode', $events);
        Redis::shouldReceive('llen')->with('analytics:buffer')->andReturn(count($raw));
        Redis::shouldReceive('lrange')->with('analytics:buffer', 0, -1)->andReturn($raw);
        Redis::shouldReceive('del')->with('analytics:buffer')->once()->andReturn(1);
    }

    public function test_aggregates_taps_leads_social_and_locations(): void
    {
        $pos = new Position;
        $pos->countryName = 'Qatar';
        $pos->cityName = 'Doha';
        Location::shouldReceive('get')->andReturn($pos);

        $card = $this->makeCard($this->makeUser());
        $ts = strtotime('2026-11-01 10:15:00 UTC');
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        $this->buffer([
            ['type' => 'tap', 'card_id' => $card->id, 'user_id' => null, 'timestamp' => $ts, 'ip' => '1.2.3.4', 'ua' => $iphone, 'meta' => []],
            ['type' => 'tap', 'card_id' => $card->id, 'timestamp' => $ts + 60, 'ip' => '1.2.3.4', 'ua' => $iphone],
            ['type' => 'lead', 'card_id' => $card->id, 'timestamp' => $ts + 120, 'ip' => '1.2.3.4', 'ua' => $iphone],
            ['type' => 'social', 'card_id' => $card->id, 'timestamp' => $ts + 180, 'ip' => '1.2.3.4', 'ua' => $iphone, 'meta' => ['link_type' => 'Instagram']],
            ['type' => 'tap', 'card_id' => '00000000-0000-0000-0000-000000000000', 'timestamp' => $ts, 'ip' => '1.2.3.4', 'ua' => $iphone],
        ]);

        $this->artisan('analytics:process')->assertSuccessful();

        $stat = CardHourlyStat::sole();
        // A lead also counts as a tap; social clicks don't.
        $this->assertSame([$card->id, 10, 3, 1, ['Instagram' => 1]], [$stat->card_id, (int) $stat->hour, (int) $stat->taps, (int) $stat->leads, $stat->social_links_stats]);
        $this->assertSame([['Qatar', 'Doha', 4]], CardLocationStat::all()->map(fn ($l) => [$l->country, $l->city, (int) $l->visit_count])->all());

        // Events for cards that no longer exist are dropped; the rest become visit rows with the owner filled in.
        $visits = Visit::orderBy('id')->get();
        $this->assertCount(4, $visits);
        $this->assertSame($card->user_id, (int) $visits[0]->user_id);
        $this->assertSame(['iPhone', 'iOS', 'Safari'], [$visits[0]->device_type, $visits[0]->platform, $visits[0]->browser]);
    }

    public function test_empty_buffer_does_nothing(): void
    {
        Redis::shouldReceive('llen')->andReturn(0);

        $this->artisan('analytics:process')->assertSuccessful();
        $this->assertSame(0, Visit::count());
    }
}
