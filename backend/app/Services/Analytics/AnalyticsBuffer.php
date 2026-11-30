<?php

namespace App\Services\Analytics;

/**
 * Short-lived queue of raw analytics events (taps, leads, link clicks) between the request
 * that records them and `php artisan analytics:process`, which aggregates them.
 *
 * Contract: a claimed batch stays claimed until complete() is called after a successful save;
 * if processing fails, the next claim() returns the same batch again, so nothing is lost.
 */
interface AnalyticsBuffer
{
    /** Queue one event. Callers treat this as best-effort. */
    public function push(array $event): void;

    /**
     * The batch to process: a leftover batch from a failed run first, otherwise all queued
     * events claimed atomically. Null when there is nothing to do.
     *
     * @return array{id: string, events: list<string>}|null  events are JSON strings
     */
    public function claim(): ?array;

    /** Delete a batch after its events have been saved. */
    public function complete(string $batchId): void;
}
