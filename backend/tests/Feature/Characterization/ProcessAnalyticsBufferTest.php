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

    /** Fake Redis holding $events in the live buffer (or in a leftover processing batch). */
    private function buffer(array $events, bool $leftover = false, bool $expectDelete = true): void
    {
        $raw = array_map('json_encode', $events);
        Redis::shouldReceive('exists')->with('analytics:buffer:processing')->andReturn($leftover ? 1 : 0);
        if ($leftover) {
            Redis::shouldReceive('rename')->never();
        } else {
            Redis::shouldReceive('llen')->with('analytics:buffer')->andReturn(count($raw));
            Redis::shouldReceive('rename')->with('analytics:buffer', 'analytics:buffer:processing')->once()->andReturn(true);
        }
        Redis::shouldReceive('lrange')->with('analytics:buffer:processing', 0, -1)->andReturn($raw);
        Redis::shouldReceive('del')->with('analytics:buffer:processing')->times($expectDelete ? 1 : 0)->andReturn(1);
    }

    private function locateAs(string $country, string $city): void
    {
        $pos = new Position;
        $pos->countryName = $country;
        $pos->cityName = $city;
        Location::shouldReceive('get')->andReturn($pos);
    }

    public function test_aggregates_taps_leads_social_and_locations(): void
    {
        $this->locateAs('Qatar', 'Doha');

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

    /** FIXED (finding #2): a failed save keeps the batch for the next run instead of losing it. */
    public function test_failed_save_keeps_the_batch(): void
    {
        $this->locateAs('Qatar', 'Doha');
        $card = $this->makeCard($this->makeUser());
        $this->buffer([['type' => 'tap', 'card_id' => $card->id, 'timestamp' => time(), 'ip' => '1.2.3.4', 'ua' => 'x']], expectDelete: false);
        CardHourlyStat::saving(fn () => throw new \RuntimeException('database unavailable'));

        $this->artisan('analytics:process')->assertFailed();
        $this->assertSame(0, Visit::count());
    }

    /** FIXED (finding #2): a batch left by a failed run is processed before claiming a new one. */
    public function test_leftover_batch_is_retried_first(): void
    {
        $this->locateAs('Qatar', 'Doha');
        $card = $this->makeCard($this->makeUser());
        $this->buffer([['type' => 'tap', 'card_id' => $card->id, 'timestamp' => time(), 'ip' => '1.2.3.4', 'ua' => 'x']], leftover: true);

        $this->artisan('analytics:process')->assertSuccessful();
        $this->assertSame(1, Visit::count());
    }

    /** FIXED (finding #14): private/local IPs are no longer looked up (or recorded as Egypt). */
    public function test_local_ips_are_not_geolocated(): void
    {
        Location::shouldReceive('get')->never();
        $card = $this->makeCard($this->makeUser());
        $this->buffer([['type' => 'tap', 'card_id' => $card->id, 'timestamp' => time(), 'ip' => '127.0.0.1', 'ua' => 'x']]);

        $this->artisan('analytics:process')->assertSuccessful();
        $this->assertSame(['Unknown', 'Unknown'], [Visit::sole()->country, Visit::sole()->city]);
    }

    public function test_empty_buffer_does_nothing(): void
    {
        Redis::shouldReceive('exists')->andReturn(0);
        Redis::shouldReceive('llen')->andReturn(0);

        $this->artisan('analytics:process')->assertSuccessful();
        $this->assertSame(0, Visit::count());
    }
}
