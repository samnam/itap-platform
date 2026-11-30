<?php

namespace App\Traits;

use App\Services\MediaStorageHelper;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

/**
 * Automatically deletes storage files when media attributes are replaced or the model is deleted.
 *
 * Usage in a model:
 *
 *   use DeletesMediaOnChange;
 *
 *   // Simple: attribute => disk
 *   protected static array $mediaAttributes = [
 *       'profile_image' => 'public',
 *       'video_url'     => 'gcs',
 *   ];
 *
 *   // Array attribute (e.g. images JSON column): attribute => ['disk' => '...', 'array' => true]
 *   protected static array $mediaAttributes = [
 *       'images' => ['disk' => 'public', 'array' => true],
 *   ];
 */
trait DeletesMediaOnChange
{
    public static function bootDeletesMediaOnChange(): void
    {
        // On update: delete old file when a media attribute value changes.
        static::updating(function ($model) {
            $modelClass = get_class($model);
            $modelId    = $model->getKey() ?? 'unknown';

            foreach (static::resolvedMediaAttributes() as $attr => $config) {
                if (!$model->isDirty($attr)) {
                    continue;
                }

                $oldValue = $model->getRawOriginal($attr);

                if (empty($oldValue)) {
                    Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: attribute [{$attr}] is dirty but had no previous value, nothing to delete.");
                    continue;
                }

                if ($config['array']) {
                    static::deleteRemovedArrayPaths($model, $attr, $config, $oldValue, $modelClass, $modelId);
                } else {
                    Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: deleting old [{$attr}] from disk [{$config['disk']}]", [
                        'old_value' => $oldValue,
                        'new_value' => $model->getRawOriginal($attr) !== $model->getAttribute($attr)
                            ? '(changed)'
                            : '(same)',
                    ]);

                    MediaStorageHelper::deleteFromStorage($oldValue, $config['disk']);
                }
            }
        });

        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive(static::class));

        if ($usesSoftDeletes) {
            // For soft-deletable models, only remove files on permanent (force) delete.
            static::forceDeleting(function ($model) {
                $modelClass = get_class($model);
                $modelId    = $model->getKey() ?? 'unknown';
                Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: force-deleting model, cleaning up all media.");
                static::deleteAllMediaFor($model);
            });
        } else {
            static::deleting(function ($model) {
                $modelClass = get_class($model);
                $modelId    = $model->getKey() ?? 'unknown';
                Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: deleting model, cleaning up all media.");
                static::deleteAllMediaFor($model);
            });
        }
    }

    /**
     * Delete array-attribute paths that were removed between old and new values.
     */
    private static function deleteRemovedArrayPaths($model, string $attr, array $config, mixed $oldValue, string $modelClass, mixed $modelId): void
    {
        $oldPaths = static::decodeArrayAttribute($oldValue);
        $newPaths = static::decodeArrayAttribute($model->getAttribute($attr));

        // Normalize new paths: strip full URLs back to relative paths for comparison.
        $normalizedNew = array_map(fn ($p) => static::normalizePath($p), $newPaths);

        $removed = [];
        foreach ($oldPaths as $oldPath) {
            $normalizedOld = static::normalizePath($oldPath);
            if (!in_array($normalizedOld, $normalizedNew, true)) {
                $removed[] = $normalizedOld;
                MediaStorageHelper::deleteFromStorage($normalizedOld, $config['disk']);
            }
        }

        if (!empty($removed)) {
            Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: deleted {count} removed path(s) from array attribute [{$attr}]", [
                'count'   => count($removed),
                'removed' => $removed,
                'disk'    => $config['disk'],
            ]);
        }
    }

    /**
     * Delete all media files for the given model instance.
     */
    private static function deleteAllMediaFor($model): void
    {
        $modelClass = get_class($model);
        $modelId    = $model->getKey() ?? 'unknown';

        foreach (static::resolvedMediaAttributes() as $attr => $config) {
            $value = $model->getRawOriginal($attr) ?? $model->getAttributeValue($attr);

            if (empty($value)) {
                continue;
            }

            if ($config['array']) {
                $paths = static::decodeArrayAttribute($value);

                if (!empty($paths)) {
                    Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: deleting {count} file(s) for array attribute [{$attr}] on model delete", [
                        'count' => count($paths),
                        'disk'  => $config['disk'],
                    ]);
                }

                foreach ($paths as $path) {
                    MediaStorageHelper::deleteFromStorage(static::normalizePath($path), $config['disk']);
                }
            } else {
                Log::debug("DeletesMediaOnChange [{$modelClass}#{$modelId}]: deleting [{$attr}] on model delete", [
                    'value' => $value,
                    'disk'  => $config['disk'],
                ]);

                MediaStorageHelper::deleteFromStorage((string) $value, $config['disk']);
            }
        }
    }

    /**
     * Normalise the $mediaAttributes definition into a consistent
     * ['disk' => string, 'array' => bool] format.
     *
     * @return array<string, array{disk: string, array: bool}>
     */
    private static function resolvedMediaAttributes(): array
    {
        $raw    = static::$mediaAttributes ?? [];
        $result = [];

        foreach ($raw as $attr => $config) {
            if (is_string($config)) {
                // Simple format: 'attribute' => 'disk'
                $result[$attr] = ['disk' => $config, 'array' => false];
            } else {
                // Extended format: 'attribute' => ['disk' => '...', 'array' => true]
                $result[$attr] = [
                    'disk'  => $config['disk'] ?? 'public',
                    'array' => (bool) ($config['array'] ?? false),
                ];
            }
        }

        return $result;
    }

    /**
     * Decode a JSON array attribute from either a raw JSON string or a PHP array.
     */
    private static function decodeArrayAttribute(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, fn ($v) => !empty($v)));
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('DeletesMediaOnChange: failed to JSON-decode array attribute', [
                    'raw_value'  => substr($value, 0, 200),
                    'json_error' => json_last_error_msg(),
                ]);
                return [];
            }

            return is_array($decoded)
                ? array_values(array_filter($decoded, fn ($v) => !empty($v)))
                : [];
        }

        return [];
    }

    /**
     * Strip any full storage URL prefix, leaving a bare relative path.
     * e.g. "https://app.itap.qa/storage/product_images/foo.jpg" -> "product_images/foo.jpg"
     * External URLs that are not storage paths are returned as-is (MediaStorageHelper will skip them).
     */
    private static function normalizePath(string $value): string
    {
        if (!str_starts_with($value, 'http://') && !str_starts_with($value, 'https://')) {
            return $value;
        }

        // Extract relative path from a local storage URL: /storage/{path}
        if (preg_match('#/storage/(.+)$#', $value, $matches)) {
            return $matches[1];
        }

        // External URL with no /storage/ segment — return as-is; helper will skip it.
        return $value;
    }
}
