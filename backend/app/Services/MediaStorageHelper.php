<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MediaStorageHelper
{
    /**
     * Delete a file from storage. Handles both local public disk and GCS.
     * Non-blocking: all exceptions are caught and logged so storage failures
     * never abort an HTTP request or queued job.
     *
     * @param string|null $value  File path or full URL
     * @param string      $disk   'public' or 'gcs'
     */
    public static function deleteFromStorage(?string $value, string $disk = 'public'): void
    {
        if (empty($value)) {
            return;
        }

        try {
            if ($disk === 'gcs') {
                static::deleteFromGcs($value);
            } else {
                static::deleteFromPublic($value);
            }
        } catch (\Throwable $e) {
            Log::warning('MediaStorageHelper: unexpected error while deleting file', [
                'value'     => $value,
                'disk'      => $disk,
                'exception' => $e->getMessage(),
                'trace'     => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Delete a file from the public disk.
     * Silently skips external URLs (http/https) such as social-login avatars.
     */
    private static function deleteFromPublic(string $value): void
    {
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            Log::debug('MediaStorageHelper: skipping external URL on public disk', [
                'value' => $value,
            ]);
            return;
        }

        $disk = Storage::disk('public');

        if (!$disk->exists($value)) {
            Log::debug('MediaStorageHelper: file not found on public disk, skipping delete', [
                'path' => $value,
            ]);
            return;
        }

        $deleted = $disk->delete($value);

        if ($deleted) {
            Log::debug('MediaStorageHelper: deleted file from public disk', [
                'path' => $value,
            ]);
        } else {
            Log::warning('MediaStorageHelper: Storage::delete() returned false for public disk', [
                'path' => $value,
            ]);
        }
    }

    /**
     * Delete a file from GCS.
     * Accepts gs://, https://storage.googleapis.com/bucket/path, or bare object paths.
     */
    private static function deleteFromGcs(string $urlOrPath): void
    {
        $bucket = config('filesystems.disks.gcs.bucket');
        $path   = $urlOrPath;

        if (str_starts_with($urlOrPath, 'gs://')) {
            // gs://bucket-name/path/to/file  →  path/to/file
            $withoutScheme = substr($urlOrPath, 5);
            $parts         = explode('/', $withoutScheme, 2);
            $path          = $parts[1] ?? $withoutScheme;

            Log::debug('MediaStorageHelper: resolved gs:// URL to GCS path', [
                'original' => $urlOrPath,
                'resolved' => $path,
            ]);
        } elseif ($bucket && str_starts_with($urlOrPath, "https://storage.googleapis.com/{$bucket}/")) {
            $baseUrl = "https://storage.googleapis.com/{$bucket}/";
            $path    = str_replace($baseUrl, '', $urlOrPath);

            Log::debug('MediaStorageHelper: resolved HTTPS GCS URL to object path', [
                'original' => $urlOrPath,
                'resolved' => $path,
            ]);
        }

        $disk = Storage::disk('gcs');

        if (!$disk->exists($path)) {
            Log::debug('MediaStorageHelper: GCS object not found, skipping delete', [
                'path'   => $path,
                'bucket' => $bucket,
            ]);
            return;
        }

        $deleted = $disk->delete($path);

        if ($deleted) {
            Log::debug('MediaStorageHelper: deleted object from GCS', [
                'path'   => $path,
                'bucket' => $bucket,
            ]);
        } else {
            Log::warning('MediaStorageHelper: Storage::delete() returned false for GCS', [
                'path'   => $path,
                'bucket' => $bucket,
            ]);
        }
    }

    /**
     * Delete multiple file paths/URLs from a given disk.
     * Useful for array attributes such as Varianse.images.
     *
     * @param array  $values
     * @param string $disk
     */
    public static function deleteMultipleFromStorage(array $values, string $disk = 'public'): void
    {
        foreach ($values as $value) {
            if (!empty($value)) {
                static::deleteFromStorage((string) $value, $disk);
            }
        }
    }
}
