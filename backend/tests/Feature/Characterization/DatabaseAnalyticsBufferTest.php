<?php

namespace Tests\Feature\Characterization;

use App\Models\CardHourlyStat;
use App\Models\Lead;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Stevebauman\Location\Facades\Location;
use Tests\Support\LegacyTestData;
use Tests\TestCase;

/** ANALYTICS_BUFFER=database: the full tap/lead -> analytics flow without Redis (cPanel hosting). */
class DatabaseAnalyticsBufferTest extends TestCase
{
    use LegacyTestData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['itap.analytics_buffer' => 'database']);
        $this->app->forgetInstance(\App\Services\Analytics\AnalyticsBuffer::class);
        Location::shouldReceive('get')->andReturn(false);
        Event::fake();
    }

    public function test_taps_and_leads_flow_into_analytics_without_redis(): void
    {
        $user = $this->makeUser(['profile_url_slug' => 'mona']);
        $card = $this->makeCard($user);

        $this->getJson('/api/mona')->assertOk();
        $this->postJson("/api/cards/{$card->id}/leads", ['name' => 'Visitor'])->assertCreated();
        $this->assertSame(2, DB::table('analytics_buffer')->count());

        $this->artisan('analytics:process')->assertSuccessful();

        $this->assertSame(0, DB::table('analytics_buffer')->count());
        $this->assertSame(2, Visit::count());
        $this->assertSame([2, 1], [(int) CardHourlyStat::sole()->taps, (int) CardHourlyStat::sole()->leads]);
        $this->assertSame(1, Lead::count());
    }

    public function test_failed_run_keeps_the_batch_and_retries_it(): void
    {
        $user = $this->makeUser(['profile_url_slug' => 'mona']);
        $this->makeCard($user);
        $this->getJson('/api/mona')->assertOk();

        // Simulate the stats table failing mid-run (the command writes with the query builder).
        $failing = true;
        DB::listen(function ($query) use (&$failing) {
            if ($failing && str_contains($query->sql, 'card_hourly_stats')) {
                throw new \RuntimeException('database hiccup');
            }
        });
        $this->artisan('analytics:process')->assertFailed();
        $this->assertSame(1, DB::table('analytics_buffer')->whereNotNull('batch_id')->count());

        // A new tap during the outage waits for the next batch.
        $this->getJson('/api/mona')->assertOk();

        $failing = false;
        $this->artisan('analytics:process')->assertSuccessful(); // retries the leftover batch
        $this->artisan('analytics:process')->assertSuccessful(); // then the new event
        $this->assertSame(2, Visit::count());
        $this->assertSame(0, DB::table('analytics_buffer')->count());
    }

    public function test_nothing_to_process(): void
    {
        $this->artisan('analytics:process')->assertSuccessful();
        $this->assertSame(0, Visit::count());
    }
}
