<?php

namespace App\Services;

use App\Models\Card;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class WalletPassService
{
    /**
     * Generate a signed Apple Wallet pass bundle for the provided card.
     *
     * @throws \RuntimeException
     */
    public function create(Card $card): string
    {
        $card->loadMissing(['user', 'company']);
        $this->assertConfiguration();

        $workingDir = $this->prepareWorkingDirectory($card);

        try {
            $this->writePassAssets($workingDir, $card);
            $fileNames = ['pass.json', 'icon.png', 'icon@2x.png', 'logo.png', 'logo@2x.png', 'strip.png', 'strip@2x.png', 'strip@3x.png'];
            $manifest = $this->buildManifestHashes($workingDir, $fileNames);
            File::put("{$workingDir}/manifest.json", json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $this->signManifest($workingDir);

            return $this->packagePass($workingDir, $card, $fileNames);
        } finally {
            File::deleteDirectory($workingDir);
        }
    }

    /**
     * Ensure required configuration values for Apple Wallet passes exist.
     */
    protected function assertConfiguration(): void
    {
        if (!config('services.apple.wallet_certificate')) {
            throw new RuntimeException('Missing Apple Wallet certificate path (APPLE_WALLET_CERTIFICATE).');
        }

        if (!config('services.apple.wallet_pass_type_identifier')) {
            throw new RuntimeException('Missing Apple Wallet pass type identifier (APPLE_WALLET_PASS_TYPE_IDENTIFIER).');
        }

        if (!config('services.apple.wallet_pass_wwdr_certificate')) {
            throw new RuntimeException('Missing Apple WWDR certificate path (APPLE_WALLET_WWDR_CERTIFICATE).');
        }
    }

    protected function prepareWorkingDirectory(Card $card): string
    {
        $tmpDir = storage_path('app/wallet_passes/tmp/' . $card->id . '-' . Str::random(6));
        File::ensureDirectoryExists($tmpDir);
        return $tmpDir;
    }

    protected function writePassAssets(string $workingDir, Card $card): void
    {
        File::put("{$workingDir}/pass.json", $this->buildPassJson($card));
        File::put("{$workingDir}/icon.png", $this->renderSymbol($card, 29));
        File::put("{$workingDir}/icon@2x.png", $this->renderSymbol($card, 58));
        File::put("{$workingDir}/logo.png", $this->renderBlackImage(160, 50));
        File::put("{$workingDir}/logo@2x.png", $this->renderBlackImage(320, 100));
        // Apple store card strip dimensions - use exact sizes so full image shows (fit contain)
        File::put("{$workingDir}/strip.png", $this->renderStripImage($card, 375, 123 * 1.16));
        File::put("{$workingDir}/strip@2x.png", $this->renderStripImage($card, 750, 246 * 1.16));
        File::put("{$workingDir}/strip@3x.png", $this->renderStripImage($card, 1125, 369 * 1.16));
    }

    protected function buildPassJson(Card $card): string
    {
        $payload = $this->buildPassPayload($card);
        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function buildPassPayload(Card $card): array
    {
        $user = $card->user;

        if (!$user) {
            throw new RuntimeException('Unable to build wallet pass without card owner.');
        }

        $cardUrl = $this->buildCardUrl($card, $user);
        $companyName = $card->company_name ?: $card->company?->name;

        return array_filter([
            'formatVersion' => 1,
            'passTypeIdentifier' => config('services.apple.wallet_pass_type_identifier'),
            'serialNumber' => $this->buildSerialNumber($card),
            'teamIdentifier' => config('services.apple.team_id'),
            'organizationName' => config('app.name', 'iTap'),
            'description' => 'Digital profile for ' . $this->userFullName($card, $user),
            'foregroundColor' => '#ffffff',
            'backgroundColor' => '#000000',
            'labelColor' => '#8E8E93',
            'storeCard' => [
                'primaryFields' => [],
                'secondaryFields' => [],
                'auxiliaryFields' => [],
                'backFields' => $this->filterFields([
                    $this->buildField('bio', 'Bio', $card->bio),
                    $this->buildField('profile', 'Profile Link', $cardUrl),
                ]),
            ],
        ]);
    }

    protected function buildManifestHashes(string $dir, array $files): array
    {
        $manifest = [];

        foreach ($files as $file) {
            $filePath = "{$dir}/{$file}";
            if (!file_exists($filePath)) {
                throw new RuntimeException("Pass file missing: {$file}");
            }
            $hash = sha1_file($filePath);
            if ($hash === false) {
                throw new RuntimeException("Unable to hash pass file: {$file}");
            }
            $manifest[$file] = $hash;
        }

        return $manifest;
    }

    protected function signManifest(string $workingDir): void
    {
        $values = $this->extractCertificateValues();
        $certPath = $values['cert'];
        $keyPath = $values['pkey'];

        $wwdrCert = $this->resolvePath(config('services.apple.wallet_pass_wwdr_certificate'));

        if (!file_exists($wwdrCert)) {
            throw new RuntimeException('Apple WWDR certificate not found at ' . $wwdrCert);
        }

        $process = new Process([
            'openssl',
            'smime',
            '-binary',
            '-sign',
            '-certfile',
            $wwdrCert,
            '-signer',
            $certPath,
            '-inkey',
            $keyPath,
            '-in',
            "{$workingDir}/manifest.json",
            '-out',
            "{$workingDir}/signature",
            '-outform',
            'DER',
        ]);

        $process->run();

        @unlink($certPath);
        @unlink($keyPath);

        if (!$process->isSuccessful()) {
            throw new RuntimeException('Failed to sign manifest: ' . $process->getErrorOutput());
        }
    }

    protected function extractCertificateValues(): array
    {
        $p12Path = $this->resolvePath(config('services.apple.wallet_certificate'));
        $password = config('services.apple.wallet_certificate_password', '');

        $fileExists = file_exists($p12Path);

        if (!$fileExists) {
            throw new RuntimeException('Apple Wallet certificate (.p12) not found at ' . $p12Path);
        }

        $certs = [];
        $pemResp = $this->extractPemFromP12($p12Path, $password);


        return [
            'cert' => $pemResp['cert'],
            'pkey' => $pemResp['pkey'],
        ];
    }

    protected function writeTempFile(string $contents, string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);
        file_put_contents($path, $contents);
        return $path;
    }

    protected function extractPemFromP12(string $p12Path, string $password): array
    {
        $logData = [];
        // Pass the password via an environment variable, not the command line (visible in process lists).
        $passArg = 'env:ITAP_WALLET_P12_PASSWORD';

        $certPath = tempnam(sys_get_temp_dir(), 'pass-cert-');
        $keyPath = tempnam(sys_get_temp_dir(), 'pass-key-');

        $commands = [
            'cert' => [
                'args' => [
                    'openssl',
                    'pkcs12',
                    '-in',
                    $p12Path,
                    '-passin',
                    $passArg,
                    '-nokeys',
                    '-out',
                    $certPath,
                    '-legacy',
                    '-nodes',
                ],
                'description' => 'extract certificate',
            ],
            'key' => [
                'args' => [
                    'openssl',
                    'pkcs12',
                    '-in',
                    $p12Path,
                    '-passin',
                    $passArg,
                    '-nocerts',
                    '-nodes',
                    '-out',
                    $keyPath,
                    '-legacy',
                ],
                'description' => 'extract private key',
            ],
        ];

        foreach ($commands as $type => $command) {
            $process = new Process($command['args'], null, ['ITAP_WALLET_P12_PASSWORD' => $password]);
            $process->run();

            $logData[$type] = [
                'description' => $command['description'],
                'successful' => $process->isSuccessful(),
                'stderr' => trim($process->getErrorOutput()),
            ];

            if (!$process->isSuccessful()) {
                throw new RuntimeException(sprintf(
                    'OpenSSL failed to %s: %s',
                    $command['description'],
                    $logData[$type]['stderr']
                ));
            }
        }

        return [
            'cert' => $certPath,
            'pkey' => $keyPath,
            'logs' => $logData,
        ];
    }

    protected function resolvePath(?string $path): string
    {
        if (!$path) {
            throw new RuntimeException('Expected a filesystem path but none was provided.');
        }

        if (str_starts_with($path, 'file://')) {
            return substr($path, 7);
        }

        return $path;
    }

    protected function buildCardUrl(Card $card, $user): string
    {
        $baseUrl = rtrim(config('app.url', ''), '/');
        $slug = $user->profile_url_slug ?? $user->id;
        return $baseUrl . '/' . $card->card_number . '/' . $slug;
    }

    protected function userFullName(Card $card, $user): string
    {
        if ($card->full_name) {
            return $card->full_name;
        }

        $parts = array_filter([
            $user->fName ?? null,
            $user->mName ?? null,
            $user->lName ?? null,
        ]);

        return $parts ? implode(' ', $parts) : 'Digital Card';
    }

    protected function buildSerialNumber(Card $card): string
    {
        return 'card-' . strtoupper(Str::substr($card->id, 0, 8)) . '-' . $card->card_number;
    }

    protected function buildField(string $key, string $label, $value): ?array
    {
        if ($value === null) {
            return null;
        }

        $formatted = trim((string) $value);

        if ($formatted === '') {
            return null;
        }

        return [
            'key' => $key,
            'label' => $label,
            'value' => $formatted,
        ];
    }

    protected function filterFields(array $fields): array
    {
        return array_values(array_filter($fields));
    }

    protected function renderSymbol(Card $card, int $size): string
    {
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        // [$r, $g, $b] = $this->resolveColorFromId($card->id);
        // Use black background to match the card style
        $background = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $background);

        $textColor = imagecolorallocate($image, 255, 255, 255);
        $text = mb_strtoupper(mb_substr($this->userFullName($card, $card->user), 0, 1));
        $font = 5;
        $textWidth = imagefontwidth($font) * mb_strlen($text);
        $textHeight = imagefontheight($font);
        $x = (int) (($size - $textWidth) / 2);
        $y = (int) (($size - $textHeight) / 2);

        imagestring($image, $font, $x, $y, $text ?: 'I', $textColor);

        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return $content ?: '';
    }

    protected function getStripFontPath(): ?string
    {
        $paths = [
            config('services.wallet_pass.font_path'),
            base_path('resources/fonts/Inter-Regular.ttf'),
            base_path('public/fonts/Inter-Regular.ttf'),
            storage_path('app/fonts/Inter-Regular.ttf'),
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
        ];

        foreach ($paths as $path) {
            if ($path && file_exists($path)) {
                return $path;
            }
        }

        $cachedFont = storage_path('app/fonts/Inter-Regular.ttf');
        if ($this->ensureCachedFont($cachedFont)) {
            return $cachedFont;
        }

        return null;
    }

    protected function ensureCachedFont(string $path): bool
    {
        if (file_exists($path)) {
            return true;
        }

        File::ensureDirectoryExists(dirname($path));
        $url = 'https://raw.githubusercontent.com/rsms/inter/master/docs/fonts/Inter-Regular.ttf';
        try {
            $response = Http::timeout(10)->get($url);
            if ($response->successful()) {
                File::put($path, $response->body());
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore
        }

        return false;
    }

    protected function renderBlackImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            return '';
        }
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $black);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);
        return $content ?: '';
    }

    /**
     * Generate a custom strip image for the Apple Wallet pass.
     * Layout: [QR code on left] | [DigitalHands logo, name/position, iTap logo on right] - same line.
     */
    protected function renderStripImage(Card $card, int $width, int $height): string
    {
        $user = $card->user;
        if (!$user) {
            throw new RuntimeException('Unable to render strip without card owner.');
        }

        $cardUrl = $this->buildCardUrl($card, $user);
        $scale = $width / 750;
        $heightScale = $height / 123;

        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new RuntimeException('Unable to create strip image.');
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        $black = imagecolorallocate($image, 0, 0, 0);
        $white = imagecolorallocate($image, 255, 255, 255);
        $grey = imagecolorallocate($image, 0x8E, 0x8E, 0x93);

        imagefill($image, 0, 0, $black);

        // Light grey border (1-2px)
        $borderWidth = max(1, (int) round(2 * $scale));
        for ($i = 0; $i < $borderWidth; $i++) {
            imagerectangle($image, $i, $i, $width - 1 - $i, $height - 1 - $i, $grey);
        }

        // Left: QR code on white square - size to fit within strip with margin (fully visible)
        $qrPad = (int) (8 * $scale);
        $qrWidth = (int) ($height * 0.72);
        $qrSize = $qrWidth - 2 * $qrPad;
        $qrY = (int) (($height - $qrWidth) / 2);

        $qrBase = rtrim(config('services.wallet_pass.qr_service_url', 'http://itap.qa:3005/generate-qr'), '/');
        $qrUrl = $qrBase . '?url=' . urlencode($cardUrl);
        $qrBg = config('services.wallet_pass.qr_background');
        if ($qrBg) {
            $qrUrl .= '&bg=' . ltrim($qrBg, '#');
        }

        $response = Http::timeout(15)->get($qrUrl);
        if (!$response->successful()) {
            imagedestroy($image);
            throw new RuntimeException('QR code service failed: ' . $response->status() . ' ' . $response->body());
        }

        $qrImage = @imagecreatefromstring($response->body());
        if ($qrImage === false) {
            imagedestroy($image);
            throw new RuntimeException('Invalid QR code image from service.');
        }

        imagefilledrectangle($image, $qrPad, $qrY, $qrWidth - $qrPad - 1, $qrY + $qrWidth - 1, $white);

        // Enable alpha blending so transparent areas of QR show white (black QR on transparent bg)
        imagealphablending($image, true);
        imagesavealpha($qrImage, true);
        $qrSrcW = imagesx($qrImage);
        $qrSrcH = imagesy($qrImage);
        imagecopyresampled($image, $qrImage, $qrPad, $qrY + $qrPad, 0, 0, $qrSize, $qrSize, $qrSrcW, $qrSrcH);
        imagealphablending($image, false);
        imagedestroy($qrImage);

        $contentLeft = $qrWidth;

        $pad = (int) (10 * $scale);
        $lineSpacing = (int) (12 * $heightScale);

        // Right: DigitalHands logo (top)
        $digitalHandsBottom = $pad;
        $digitalHandsPath = public_path(config('services.wallet_pass.logo_digital_hands', 'images/wallet-pass/digital-hands-logo.png'));
        if (file_exists($digitalHandsPath)) {
            $digitalHands = @imagecreatefrompng($digitalHandsPath);
            if ($digitalHands !== false) {
                $dhW = imagesx($digitalHands);
                $dhH = imagesy($digitalHands);
                $maxDhW = (int) (112 * 1.5 * $scale);
                $maxDhH = (int) (8.754385948181152 * 1.5 *$heightScale);
                $dstW = $maxDhW;
                $dstH = $maxDhH;
                imagecopyresampled($image, $digitalHands, $contentLeft + $pad, $pad, 0, 0, $dstW, $dstH, $dhW, $dhH);
                $digitalHandsBottom = $pad + $dstH;
                imagedestroy($digitalHands);
            }
        }

        $fontPath = $this->getStripFontPath();
        $fontSize = (int) (14 * $heightScale);
        $posFontSize = max(10, (int) ($fontSize * 0.85));

        // Right: Name and position (center) - more line spacing
        $name = $this->userFullName($card, $user);
        $position = $card->position ?? '';

        $contentTop = $digitalHandsBottom + $lineSpacing;
        $nameX = $contentLeft + $pad;
        $nameY = max($contentTop, (int) (($height - 50) / 2) - $lineSpacing);
        $posY = $nameY + $fontSize + $lineSpacing;

        if ($fontPath && function_exists('imagettftext')) {
            imagettftext($image, $fontSize, 0, $nameX, $nameY + $fontSize, $white, $fontPath, $name ?: 'Digital Card');
            if ($position !== '') {
                imagettftext($image, $posFontSize, 0, $nameX, $posY + $posFontSize, $grey, $fontPath, $position);
            }
        } else {
            imagestring($image, 5, $nameX, $nameY, $name ?: 'Digital Card', $white);
            if ($position !== '') {
                imagestring($image, 5, $nameX, $posY, $position, $grey);
            }
        }

        // Right: iTap logo (bottom-right) - larger
        $itapPath = public_path(config('services.wallet_pass.logo_itap', 'images/wallet-pass/itap-logo.png'));
        if (file_exists($itapPath)) {
            $itapLogo = @imagecreatefrompng($itapPath);
            if ($itapLogo !== false) {
                $itapW = imagesx($itapLogo);
                $itapH = imagesy($itapLogo);
                $maxItapW = (int) (84.76542663574219 * $scale);
                $maxItapH = (int) (14.629640579223633 * $heightScale);
                $dstW = $maxItapW;
                $dstH = $maxItapH;
                $dstX = $width - $dstW - $pad;
                $dstY = $height - $dstH - $pad;
                imagecopyresampled($image, $itapLogo, $dstX, $dstY, 0, 0, $dstW, $dstH, $itapW, $itapH);
                imagedestroy($itapLogo);
            }
        }

        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);

        // Debug: save rendered strip image for inspection
        if ($content !== '') {
            $debugDir = storage_path('app/debug/wallet_strip');
            File::ensureDirectoryExists($debugDir);
            $filename = sprintf('strip-%s-%dx%d-%s.png', $card->id, $width, $height, Str::random(4));
            File::put("{$debugDir}/{$filename}", $content);
        }

        return $content ?: '';
    }

    protected function resolveColorFromId(string $id): array
    {
        $hash = substr(md5($id), 0, 6);
        return [
            hexdec(substr($hash, 0, 2)),
            hexdec(substr($hash, 2, 2)),
            hexdec(substr($hash, 4, 2)),
        ];
    }

    protected function packagePass(string $workingDir, Card $card, array $files): string
    {
        $outputDir = storage_path('app/wallet_passes/outgoing');
        File::ensureDirectoryExists($outputDir);

        $fileName = 'wallet-pass-' . $card->id . '-' . Str::random(6) . '.pkpass';
        $pkpass = "{$outputDir}/{$fileName}";

        $zip = new ZipArchive();
        if ($zip->open($pkpass, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create .pkpass archive');
        }

        foreach (array_merge($files, ['manifest.json', 'signature']) as $file) {
            $zip->addFile("{$workingDir}/{$file}", $file);
        }

        $zip->close();

        return $pkpass;
    }
}

