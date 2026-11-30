# File Storage

Source: https://laravel.com/docs/master/filesystem

Raw: https://raw.githubusercontent.com/laravel/docs/master/filesystem.md

Official warning: `/docs/master` is the upcoming-release branch. Features can still change.

## When to use

- Store, read, delete, or stream files on local disk, SFTP, or S3-compatible object storage.
- Serve public uploads via the `public` disk + `storage:link`.
- Issue temporary download/upload URLs (local + S3).
- Fake disks in tests (`Storage::fake`).

## Core API / commands

Config: `config/filesystems.php`. Default disk methods on `Storage` go to the default disk; otherwise `Storage::disk('s3')`. On-demand: `Storage::build(['driver' => 'local', 'root' => …])`.

| Area | Methods |
| --- | --- |
| Read | `get`, `json`, `exists`, `missing`, `download` |
| URLs | `url`, `temporaryUrl`, `temporaryUploadUrl` (s3 + local only) |
| Write | `put`, `putFile`, `putFileAs`, `prepend`, `append`, `copy`, `move` |
| Uploads | `$request->file('avatar')->store('avatars')` / `storeAs` |
| Visibility | `put(..., 'public')`, `setVisibility`, `getVisibility` |
| Delete | `delete`, `deleteDirectory` |
| Dirs | `files`, `allFiles`, `directories`, `allDirectories`, `makeDirectory` |
| Meta | `size`, `lastModified`, `mimeType`, `path` |

Commands: `php artisan storage:link` (and `storage:unlink`). Extra links live under `filesystems.links`.

Drivers: `local` (default root `storage/app/private`), `public` (`storage/app/public`), `s3`, `sftp`, `ftp` (FTP/SFTP need extra Flysystem packages). S3-compatible (R2, Spaces, …): same `s3` disk + `AWS_ENDPOINT`. Scoped prefix: `driver => scoped`. Read-only: `'read-only' => true`.

S3 package: `composer require league/flysystem-aws-s3-v3 "^3.0" --with-all-dependencies`.

## Usage

```php
Storage::disk('local')->put('example.txt', 'Contents');
Storage::put('avatars/1', $content); // default disk

$path = $request->file('avatar')->store('avatars');
$path = Storage::putFile('avatars', $request->file('avatar'));

$url = Storage::url('file.jpg');
$url = Storage::temporaryUrl('file.jpg', now()->plus(minutes: 5));

['url' => $url, 'headers' => $headers] = Storage::temporaryUploadUrl(
    'file.jpg', now()->plus(minutes: 5)
);
```

Failed writes return `false` unless the disk has `'throw' => true` (`League\Flysystem\UnableToWriteFile`).

Visibility is `public` or `private` (S3 ACLs; local maps to chmod, overridable in disk `permissions`). `storePublicly` / `storePubliclyAs` write uploads as public. Pass a disk name as the last argument: `store('avatars', 's3')`.

```php
Storage::files($dir);          // files in directory
Storage::allFiles($dir);       // recursive
Storage::makeDirectory($dir);
Storage::deleteDirectory($dir);
```

Temporary S3 downloads accept extra request params (`ResponseContentDisposition`, …). Customize URL creation with `Storage::disk('local')->buildTemporaryUrlsUsing(...)`.

Tests:

```php
Storage::fake('photos');
$file = UploadedFile::fake()->image('photo1.jpg');
Storage::disk('photos')->assertExists('photo1.jpg');
Storage::disk('photos')->assertMissing('missing.jpg');
Storage::disk('photos')->assertCount('/wallpapers', 2);
```

`fake()` wipes the temp directory; `persistentFake()` keeps files. `UploadedFile::fake()->image()` needs the GD extension.

## Tips and tricks

- `store` / `putFile` take a **directory**, generate a unique filename from MIME type, and return the stored path — persist that path.
- Stream large files with `putFile` / `putFileAs` instead of loading into memory.
- Public local files: `public` disk + `storage:link` + `asset('storage/file.txt')`.
- Local temporary URLs: set `'serve' => true` on the `local` disk if the app predates that option.
- Multiple disks can share a driver. Scoped disks prefix every path.
- S3-compatible services usually only need credentials + `endpoint`.

## Pitfalls

- Local `url()` is **not URL-encoded**. Store filenames that make valid URLs.
- `temporaryUploadUrl` is **s3 and local only**.
- Unprintable / invalid unicode is stripped from paths (`WhitespacePathNormalizer`). Sanitize first.
- Default `local` root is `storage/app/private`, not `public`. Public files belong on the `public` disk.
- `Storage::url` on local is a relative `/storage/...` path; S3 returns a full remote URL.
- `image()` fakes require GD. `fake()` deletes existing fake-disk files.

## Short examples

```php
if (! Storage::put('file.jpg', $contents, 'public')) {
    // write failed
}

Storage::copy('old/file.jpg', 'new/file.jpg');
Storage::delete(['file.jpg', 'file2.jpg']);

php artisan storage:link
```
