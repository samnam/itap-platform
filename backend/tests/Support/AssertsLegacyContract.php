<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

/**
 * Compares a response against a shape captured from the legacy app.itap.qa API
 * (tests/Fixtures/contract/*.json: field names and types only, no data).
 *
 * Fails when a legacy field is missing, or when both sides are non-null and the types differ.
 * A legacy "null" accepts any type; a null value on our side is accepted (nullable column).
 * Extra fields on our side are allowed (additive changes don't break old app versions).
 */
trait AssertsLegacyContract
{
    protected function assertMatchesLegacy(TestResponse $response, string $fixture): void
    {
        $shape = json_decode(file_get_contents(base_path("tests/Fixtures/contract/$fixture.json")), true);
        $errors = [];
        $this->compareShape($shape, $response->json(), '$', $errors);
        Assert::assertSame([], $errors, "Response differs from legacy contract [$fixture]:\n".implode("\n", $errors));
    }

    private function compareShape(mixed $shape, mixed $actual, string $path, array &$errors): void
    {
        if ($actual === null || $shape === 'null') {
            return;
        }
        if (is_array($shape) && array_is_list($shape)) {
            if (! is_array($actual) || ! array_is_list($actual)) {
                $errors[] = "$path: expected list, got ".get_debug_type($actual);
            } elseif ($shape && $actual) {
                $this->compareShape($shape[0], $actual[0], "{$path}[0]", $errors);
            }

            return;
        }
        if (is_array($shape)) {
            if (! is_array($actual) || (array_is_list($actual) && $actual !== [])) {
                $errors[] = "$path: expected object, got ".get_debug_type($actual);

                return;
            }
            foreach ($shape as $key => $sub) {
                if (! array_key_exists($key, $actual)) {
                    $errors[] = "$path.$key: missing";
                } else {
                    $this->compareShape($sub, $actual[$key], "$path.$key", $errors);
                }
            }

            return;
        }
        $type = match (true) {
            is_bool($actual) => 'bool', is_int($actual) => 'int', is_float($actual) => 'float',
            is_string($actual) => 'string', default => get_debug_type($actual),
        };
        if ($type !== $shape && ! ($shape === 'float' && $type === 'int')) {
            $errors[] = "$path: expected $shape, got $type";
        }
    }
}
