<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Last line of defence for every API upload: refuse files that are scripts or executables,
 * judged by BOTH the client filename and the type detected from the content. Laravel's
 * store() names files after the detected type, so a PHP script sent as "photo.png" would
 * otherwise be saved as .php in public storage, where Apache can execute it.
 */
class RejectExecutableUploads
{
    private const BLOCKED = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'inc',
        'html', 'htm', 'xhtml', 'shtml', 'js', 'mjs', 'htaccess', 'htpasswd',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'exe', 'dll', 'bat', 'cmd', 'com', 'msi',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        foreach ($this->files($request->allFiles()) as $field => $file) {
            if ($this->isDangerous($file)) {
                return response()->json([
                    'message' => 'This file type is not allowed.',
                    'errors' => [$field => ['This file type is not allowed.']],
                ], 422);
            }
        }

        return $next($request);
    }

    private function isDangerous(UploadedFile $file): bool
    {
        $name = strtolower($file->getClientOriginalName());
        $clientExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $detectedExt = strtolower((string) $file->guessExtension());
        $mime = strtolower((string) $file->getMimeType());

        return in_array($clientExt, self::BLOCKED, true)
            || in_array($detectedExt, self::BLOCKED, true)
            || str_contains($mime, 'php')
            || str_contains($mime, 'x-executable') || str_contains($mime, 'x-msdownload') || str_contains($mime, 'x-sh')
            || $name === '.htaccess';
    }

    /** @return iterable<string, UploadedFile> */
    private function files(array $files, string $prefix = ''): iterable
    {
        foreach ($files as $key => $value) {
            $field = $prefix === '' ? (string) $key : "$prefix.$key";
            if ($value instanceof UploadedFile) {
                yield $field => $value;
            } elseif (is_array($value)) {
                yield from $this->files($value, $field);
            }
        }
    }
}
