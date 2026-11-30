<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class QrProxyService
{
    protected string $qrServiceUrl = 'http://localhost:3004/generate-qr';

    protected int $timeout = 15;

    /**
     * Generate QR image by proxying to the external QR service.
     *
     * @param string $url The URL to encode in the QR code
     * @param array|null $config Optional QR config (width, shape, etc.). If null, uses GET with url only.
     */
    public function generate(string $url, ?array $config = null): Response
    {
        if ($config !== null) {
            $body = array_merge(['url' => $url], $config);
            $response = Http::timeout($this->timeout)->post($this->qrServiceUrl, $body);
        } else {
            $response = Http::timeout($this->timeout)->get($this->qrServiceUrl . '?url=' . urlencode($url));
        }

        return response($response->body(), $response->status())
            ->header('Content-Type', $response->header('Content-Type'));
    }
}
