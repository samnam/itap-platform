<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

/**
 * Characterization ("golden master") snapshots for the legacy API.
 *
 * The first run records status + JSON body to tests/Snapshots/<name>.json; later runs fail
 * on any difference. Values that change on every run (ids, uuids, tokens, timestamps,
 * random slugs) are replaced with placeholders so only real behaviour changes show up.
 *
 * To accept an intended change: delete the snapshot file (or run with UPDATE_SNAPSHOTS=1),
 * re-run, review the diff in Git, and log client-facing changes in docs/API_CHANGES.md.
 * Snapshots contain synthetic test data only, never production data.
 */
trait MatchesSnapshots
{
    protected function assertMatchesSnapshot(TestResponse $response, string $name): void
    {
        $actual = [
            'status' => $response->getStatusCode(),
            'body' => $this->normalize($response->json() ?? $response->getContent()),
        ];
        $file = base_path("tests/Snapshots/$name.json");
        $encoded = json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";

        if (! file_exists($file) || getenv('UPDATE_SNAPSHOTS')) {
            file_put_contents($file, $encoded);
            $this->addToAssertionCount(1);

            return;
        }

        Assert::assertSame(file_get_contents($file), $encoded, "Response for [$name] changed from its recorded snapshot.");
    }

    private function normalize(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = $this->normalize($v, is_string($k) ? $k : $key);
            }

            return $out;
        }
        if (! is_string($value) && ! is_int($value)) {
            return $value;
        }
        if ($key === 'id' || ($key !== null && str_ends_with($key, '_id') && is_int($value))) {
            return is_int($value) ? '<int-id>' : (preg_match('/^[0-9a-f-]{36}$/', $value) ? '<uuid>' : $value);
        }
        if (! is_string($value)) {
            return $value;
        }
        if (in_array($key, ['token', 'access_token', 'plainTextToken'], true)) {
            return '<token>';
        }

        return preg_replace(
            [
                '/\b[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b/',
                '/\b\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:?\d{2})?/',
                '/\b\d+\|[A-Za-z0-9]{40}\b/',
            ],
            ['<uuid>', '<datetime>', '<token>'],
            $value
        );
    }
}
