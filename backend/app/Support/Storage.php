<?php

namespace App\Support;

/** Builds public file URLs the same way the legacy API does (`{APP_URL}/storage/{path}`). */
class Storage
{
    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        return rtrim(config('app.url'), '/').'/storage/'.$path;
    }
}
