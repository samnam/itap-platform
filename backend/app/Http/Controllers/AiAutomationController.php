<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAiCardVideoAnimation;
use App\Models\AiAutomationRequest;
use App\Models\Card;
use App\Models\LinkType;
use App\Notifications\PushNotification;
use App\Services\MediaStorageHelper;
use App\Services\PushNotificationService;
use Google\ApiCore\ApiException;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Cloud\AIPlatform\V1\Blob;
use Google\Cloud\AIPlatform\V1\Client\PredictionServiceClient;
use Google\Cloud\AIPlatform\V1\Content;
use Google\Cloud\AIPlatform\V1\GenerateContentRequest;
use Google\Cloud\AIPlatform\V1\GenerateContentResponse;
use Google\Cloud\AIPlatform\V1\GenerationConfig;
use Google\Cloud\AIPlatform\V1\Part;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class AiAutomationController extends Controller
{
    private string $modelId = 'gemini-3-flash-preview';
    private string $veoModelId = 'veo-3.1-fast-generate-preview';
    private int $maxOutputTokensPerRequest = 65535;
    private int $maxRequestsPerType = 10;

    /** Headers to reduce "automated queries" blocks from Google */
    private function googleApiHeaders(): array
    {
        return [
            'User-Agent' => 'Google-Cloud-PHP-Client/1.0 (gzip)',
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /** Detect if response body is Google's anti-automation HTML block */
    private function isGoogleBlockedResponse(string $body): bool
    {
        return str_contains($body, '<html') && (
            str_contains($body, 'automated queries') ||
            str_contains($body, "We're sorry") ||
            str_contains($body, 'Sorry...')
        );
    }

    private ?PredictionServiceClient $predictionServiceClientInstance = null;

    private ?Client $googleAuthedGuzzleInstance = null;

    /** In-memory OAuth access token cache for plain Guzzle calls (avoids AuthTokenMiddleware + huge bodies). */
    private ?string $googleAccessTokenCache = null;

    private int $googleAccessTokenExpiresAt = 0;

    /**
     * Absolute path to the service account JSON used for Vertex AI and GCS.
     */
    private function googleServiceAccountKeyPath(): string
    {
        $credentialsPath = config(
            'filesystems.disks.gcs.key_file_path',
            'storage/app/itap-mobile-firebase-adminsdk-fbsvc-ef6636b3c8.json'
        );
        $resolved = str_starts_with($credentialsPath, '/') ? $credentialsPath : base_path($credentialsPath);
        if (!is_readable($resolved)) {
            throw new \RuntimeException('Google Cloud credentials not configured or not readable: ' . $resolved);
        }

        return $resolved;
    }

    private function vertexPredictionClient(): PredictionServiceClient
    {
        if ($this->predictionServiceClientInstance instanceof PredictionServiceClient) {
            return $this->predictionServiceClientInstance;
        }

        $project = config('services.google.cloud_project');
        if ($project === null || $project === '') {
            throw new \RuntimeException('GOOGLE_CLOUD_PROJECT_ID is not configured');
        }

        $location = config('services.google.cloud_location', 'us-central1');
        $scopes = ['https://www.googleapis.com/auth/cloud-platform'];
        $creds = new ServiceAccountCredentials($scopes, $this->googleServiceAccountKeyPath());

        $this->predictionServiceClientInstance = new PredictionServiceClient([
            'credentials' => $creds,
            'apiEndpoint' => sprintf('%s-aiplatform.googleapis.com:443', $location),
            'transport' => 'rest',
        ]);

        return $this->predictionServiceClientInstance;
    }

    /**
     * OAuth access token for cloud-platform scope (no AuthTokenMiddleware — that path merges metrics into
     * request headers and can concatenate against multi-megabyte `x-goog-api-client` values, exhausting memory).
     */
    private function googleCloudAccessToken(): string
    {
        if ($this->googleAccessTokenCache !== null && time() < $this->googleAccessTokenExpiresAt) {
            return $this->googleAccessTokenCache;
        }

        $scopes = ['https://www.googleapis.com/auth/cloud-platform'];
        $creds = new ServiceAccountCredentials($scopes, $this->googleServiceAccountKeyPath());
        $tok = $creds->fetchAuthToken();
        if (!isset($tok['access_token']) || !is_string($tok['access_token'])) {
            throw new \RuntimeException('Google service account token response missing access_token');
        }

        $this->googleAccessTokenCache = $tok['access_token'];
        $ttl = (int) ($tok['expires_in'] ?? 3600);
        $this->googleAccessTokenExpiresAt = time() + max(120, $ttl - 120);

        return $this->googleAccessTokenCache;
    }

    /**
     * Plain Guzzle client; pass {@see googleCloudAccessToken()} as Authorization on each request.
     */
    private function googleCloudHttpClient(): Client
    {
        if ($this->googleAuthedGuzzleInstance instanceof Client) {
            return $this->googleAuthedGuzzleInstance;
        }

        $this->googleAuthedGuzzleInstance = new Client([
            'http_errors' => false,
            'headers' => [
                'User-Agent' => 'google-cloud-php-aiplatform/' . $this->googleCloudAiPlatformLibraryVersion() . ' gl-php/' . PHP_VERSION,
                'Accept' => 'application/json',
            ],
        ]);

        return $this->googleAuthedGuzzleInstance;
    }

    private function googleCloudAiPlatformLibraryVersion(): string
    {
        static $v = null;
        if ($v !== null) {
            return $v;
        }
        $path = base_path('vendor/google/cloud-ai-platform/VERSION');

        return $v = (is_readable($path) ? trim((string) file_get_contents($path)) : 'unknown');
    }

    /**
     * Headers for Vertex REST from PHP (quota project + client id hint). Does not fix bad egress IPs but matches typical GCP client traffic.
     *
     * @return array<string, string>
     */
    private function vertexRestHeaders(string $accessToken, bool $jsonBody): array
    {
        $project = config('services.google.cloud_project');
        $lib = $this->googleCloudAiPlatformLibraryVersion();
        $headers = [
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
            'User-Agent' => sprintf('google-cloud-php-aiplatform/%s gl-php/%s', $lib, PHP_VERSION),
            'x-goog-api-client' => sprintf('gl-php/%s gccl/%s', PHP_VERSION, $lib),
        ];
        if ($jsonBody) {
            $headers['Content-Type'] = 'application/json';
        }
        if ($project !== null && $project !== '') {
            $headers['X-Goog-User-Project'] = $project;
        }

        return $headers;
    }

    /**
     * JSON for ai_automation_requests.error: exception chain, file/line, stack trace (MySQL TEXT-safe).
     */
    private function formatThrowableChainForStorage(\Throwable $e): string
    {
        $exceptions = [];
        $current = $e;
        for ($depth = 0; $current !== null && $depth < 8; $depth++, $current = $current->getPrevious()) {
            $exceptions[] = [
                'class' => $current::class,
                'message' => $current->getMessage(),
                'code' => $current->getCode(),
                'file' => $current->getFile(),
                'line' => $current->getLine(),
            ];
        }

        $maxBytes = 65000;
        $trace = $e->getTraceAsString();
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        for ($attempt = 0; $attempt < 24; $attempt++) {
            $encoded = json_encode(['exceptions' => $exceptions, 'trace' => $trace], $flags);
            if ($encoded === false) {
                return $e::class . ': ' . $e->getMessage();
            }
            if (strlen($encoded) <= $maxBytes) {
                return $encoded;
            }
            $trace = substr($trace, 0, (int) max(200, strlen($trace) * 3 / 4)) . "\n...[trace truncated]";
        }

        $fallback = json_encode(['exceptions' => $exceptions, 'trace' => 'omitted: payload exceeded max size'], $flags);

        return $fallback !== false && strlen($fallback) <= $maxBytes
            ? $fallback
            : substr($fallback !== false ? $fallback : $e::class . ': ' . $e->getMessage(), 0, $maxBytes);
    }

    /**
     * Persist failure on ai_automation_requests (query update so it works after queue/serialization).
     */
    private function persistAiAutomationFailure(?AiAutomationRequest $aiRequest, \Throwable $e): void
    {
        if ($aiRequest === null) {
            return;
        }

        AiAutomationRequest::where('id', $aiRequest->id)->update([
            'status' => 'failed',
            'error' => $this->formatThrowableChainForStorage($e),
        ]);
    }

    // TODO: HANDLE DELATION FOR OLD REQUESTS

    /**
     * Extract card info from business card image and update card
     */
    public function extract_card_info_from_image(Request $request)
    {
        // Allow the script to continue running even if the user disconnects,
        // and remove the maximum execution time limit for long-running AI processing
        ignore_user_abort(true);
        set_time_limit(0);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:10240'], // Max 10MB
            'card_id' => ['required', 'string'],
        ]);
        $user = $request->user();

        // Verify user owns this card
        $card = Card::where('id', $request->card_id)->where('user_id', $user->id)->first();
        
        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found or you do not have permission to access it.',
            ], 404);
        }

        try {
            // 1. Check if there's already a request processing or if limit reached
            $existingRequests = AiAutomationRequest::where('card_id', $card->id)
                ->where('type', 'extraction')
                ->get();

            if ($existingRequests->where('status', 'processing')->first()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An extraction request is already in progress for this card.',
                ], 429);
            }

            if ($existingRequests->count() >= $this->maxRequestsPerType) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maximum number of AI extraction requests reached for this card.',
                ], 429);
            }

            // 2. Log the AI request
            $aiRequest = AiAutomationRequest::create([
                'card_id' => $card->id,
                'type' => 'extraction',
                'status' => 'processing',
            ]);

            // 3. Get link types
            $linkTypes = LinkType::all();

            // 3. Convert uploaded image to base64
            $imageFile = $request->file('image');
            $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));
            $mimeType = $imageFile->getMimeType();

            // 4. Extract info via Vertex (Gemini) — PredictionServiceClient
            $extractionResult = $this->extractCardInfoFromImage(
                $base64Image,
                $mimeType,
                $linkTypes
            );
            $extractedData = $extractionResult['data'];
            $usageMetadata = $extractionResult['usage'] ?? null;

            // 5. Update card with extracted data
            $cardData = $this->buildCardDataFromExtracted($extractedData);

            // 6. Set the AI extraction flag
            $cardData['is_used_ai_extracted'] = true;

            if (!empty($cardData)) {
                $card->update($cardData);
            }

            // 7. Update AI request status with usage and cost
            $updateData = [
                'status' => 'completed',
                'response' => $extractedData,
            ];
            if ($usageMetadata) {
                $updateData['tokens_used'] = $usageMetadata['totalTokenCount'] ?? $usageMetadata['total_token_count'] ?? null;
                $updateData['cost'] = $this->calculateGeminiCost($usageMetadata);
            }
            $aiRequest->update($updateData);

            // 8. Return updated card with fresh data
            $updatedCard = $card->fresh(['links.type']);

            return response()->json([
                'success' => true,
                'data' => $updatedCard,
                'extracted' => $extractedData,
            ]);
        } catch (\Throwable $e) {
            if (isset($aiRequest)) {
                $this->persistAiAutomationFailure($aiRequest, $e);
            }

            \Log::error('AI extraction failed', [
                'card_id' => $card->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to extract and update card: ' . Str::limit($e->getMessage(), 500),
            ], 500);
        }
    }

    /**
     * Extract contact info from business card image for mobile app
     * Returns contact data in a format suitable for phone contacts
     */
    public function extract_contact_from_image(Request $request)
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif'], // Max 10MB
        ]);

        try {
            // 1. Convert uploaded image to base64
            $imageFile = $request->file('image');
            $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));
            $mimeType = $imageFile->getMimeType();

            // 2. Extract contact info via Vertex (Gemini)
            $extractedContact = $this->extractContactFromImage($base64Image, $mimeType);

            return response()->json([
                'success' => true,
                'data' => $extractedContact,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to extract contact information: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Animate card image - returns immediately while processing in background
     */
    public function animate_card_image(Request $request)
    {
        $request->validate([
            'card_id' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Verify user owns this card
        $card = Card::where('id', $request->card_id)->where('user_id', $user->id)->first();
        
        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found or you do not have permission to access it.',
            ], 404);
        }

        // Check if card has an image
        if (empty($card->profile_image)) {
            return response()->json([
                'success' => false,
                'message' => 'Card does not have an image to animate.',
            ], 400);
        }

        // Check if there's already a request processing or if limit reached
        // Cost controls: video generation is billed per second of output.
        if (AiAutomationRequest::where('card_id', $card->id)->where('type', 'animation')->where('status', 'processing')->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'An animation for this card is already being created.',
            ], 409);
        }

        $todayForUser = AiAutomationRequest::where('type', 'animation')
            ->where('created_at', '>=', now()->startOfDay())
            ->whereIn('card_id', \Illuminate\Support\Facades\DB::table('cards')->where('user_id', $user->id)->select('id'))
            ->count();
        if ($todayForUser >= (int) config('itap.ai.animations_per_day', 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Daily animation limit reached. Please try again tomorrow.',
            ], 429);
        }

        // if ($existingRequests->where('status', 'processing')->first()) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'An animation request is already in progress for this card.',
        //     ], 429);
        // }

        // if ($existingRequests->count() >= $this->maxRequestsPerType) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Maximum number of AI animation requests reached for this card.',
        //     ], 429);
        // }

        // Create AI request record
        $aiRequest = AiAutomationRequest::create([
            'card_id' => $card->id,
            'type' => 'animation',
            'status' => 'processing',
        ]);

        // Dispatch background job for video generation
        Log::info('video_ai.queued', [
            'card_id' => $card->id,
            'ai_request_id' => $aiRequest->id,
            'user_id' => $user->id,
        ]);

        // Run in a queue worker — not in the HTTP worker after the response. PHP-FPM often
        // terminates the process right after sending the response, which cuts off mid–HTTP
        // to Vertex and produces no further logs.
        ProcessAiCardVideoAnimation::dispatch($card->id, $aiRequest->id);

        if (config('queue.default') === 'sync') {
            Log::warning('video_ai.queue_sync_driver', [
                'card_id' => $card->id,
                'ai_request_id' => $aiRequest->id,
                'hint' => 'Set QUEUE_CONNECTION=database (or redis), run php artisan migrate && php artisan queue:work --timeout=660',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Animation processing started.',
            'ai_request_id' => $aiRequest->id,
        ]);
    }

    /**
     * Upload a video to be used as card video_url
     */
    public function upload_card_video(Request $request)
    {
        $request->validate([
            'card_id' => ['required', 'string'],
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/quicktime', 'max:3072'], // Max 3MB
        ]);

        $user = $request->user();
        $card = Card::where('id', $request->card_id)->where('user_id', $user->id)->first();

        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found or you do not have permission to access it.',
            ], 404);
        }

        try {
            // 1. Upload new video to GCS
            // (Old video_url is automatically cleaned up by the Card model trait on update)
            $videoFile = $request->file('video');
            $fileName = $card->id . '_video_' . time() . '.' . $videoFile->getClientOriginalExtension();
            $disk = Storage::disk('gcs');
            
            $disk->put($fileName, file_get_contents($videoFile->getRealPath()));
            $disk->setVisibility($fileName, 'public');
            $videoUrl = $disk->url($fileName);

            // 2. Update Card record (trait deletes old video_url from GCS automatically)
            $card->update([
                'video_url' => $videoUrl,
                'is_used_ai_animated_image' => false,
            ]);

            // 3. Cleanup AI animation requests for this card as it's now replaced by manual upload
            AiAutomationRequest::where('card_id', $card->id)
                ->where('type', 'animation')
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Video uploaded successfully.',
                'video_url' => $videoUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload video: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove animated image from card and GCS, and cleanup request records
     */
    public function remove_animation(Request $request)
    {
        $request->validate([
            'card_id' => ['required', 'string'],
        ]);

        $user = $request->user();
        $card = Card::where('id', $request->card_id)->where('user_id', $user->id)->first();

        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found or you do not have permission to access it.',
            ], 404);
        }

        try {
            // 1. Update Card record (trait deletes old video_url from GCS automatically)
            $card->update([
                'video_url' => null,
                'is_used_ai_animated_image' => false,
            ]);

            // 2. Cleanup AI animation requests for this card from database
            AiAutomationRequest::where('card_id', $card->id)
                ->where('type', 'animation')
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Video removed and database cleaned up successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove video: ' . $e->getMessage(),
            ], 500);
        }
    }


    /**
     * Upload video buffer to cloud storage
     */
    private function uploadVideoToCloud(string $cardId, string $videoBuffer): array
    {
        $bytes = strlen($videoBuffer);
        Log::info('video_ai.gcs_upload_start', [
            'card_id' => $cardId,
            'video_bytes' => $bytes,
        ]);

        try {
            $file_name = $cardId . '_animated_' . time() . '.mp4';
            $disk = Storage::disk('gcs');

            $disk->put($file_name, $videoBuffer);
            $disk->setVisibility($file_name, 'public');

            $url = $disk->url($file_name);
            unset($videoBuffer);
        } catch (\Throwable $e) {
            Log::error('video_ai.gcs_upload_failed', [
                'card_id' => $cardId,
                'video_bytes' => $bytes,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('GCS video upload failed: ' . $e->getMessage(), 0, $e);
        }

        Log::info('video_ai.gcs_upload_done', [
            'card_id' => $cardId,
            'path' => $file_name,
            'video_bytes' => $bytes,
        ]);

        return [
            'url' => $url,
            'path' => $file_name,
        ];
    }

    /**
     * Process video generation (invoked from {@see ProcessAiCardVideoAnimation} queue job).
     */
    public function processVideoGeneration(Card $card, AiAutomationRequest $aiRequest): void
    {
        $ctx = [
            'card_id' => $card->id,
            'ai_request_id' => $aiRequest->id,
        ];

        Log::info('video_ai.worker_started', $ctx);

        // Same as extract flow: afterResponse() still runs in this PHP worker; without this,
        // max_execution_time can kill the process during long Veo HTTP calls with no log after request.
        ignore_user_abort(true);
        set_time_limit(0);

        try {
            // Load image content - prefer storage to avoid HTTP fetch (reduces Google blocks)
            $imageContent = $this->loadCardImageContent($card);
            if ($imageContent === false) {
                throw new \RuntimeException(
                    'Failed to load card image. card_id=' . $card->id
                    . ' profile_image=' . ($card->profile_image ?? 'null')
                    . ' profile_image_url=' . ($card->profile_image_url ?? 'null')
                );
            }

            Log::info('video_ai.image_loaded', array_merge($ctx, [
                'image_bytes' => strlen($imageContent),
                'profile_image_path' => $card->profile_image,
            ]));

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($imageContent) ?: 'image/jpeg';
            $base64Image = base64_encode($imageContent);
            unset($imageContent);

            // Generate video using Veo API (4 seconds duration)
            $videoDurationSeconds = 4;
            Log::info('video_ai.veo_predict_starting', array_merge($ctx, [
                'mime_type' => $mimeType,
                'model' => $this->veoModelId,
                'location' => config('services.google.cloud_location', 'us-central1'),
            ]));

            $videoResult = $this->generateVideoFromImage($card->id, $base64Image, $mimeType, $aiRequest->id);
            unset($base64Image);

            // Refresh the card model to get the latest data before updating
            $card->refresh();

            // Update card with animated image URL (trait deletes old video_url from GCS automatically)
            $card->video_url = $videoResult['url'];
            $card->is_used_ai_animated_image = true;
            $card->save();

            // Calculate video cost (Veo: per-second pricing)
            $costPerSecond = config('services.veo.cost_per_second', 0.15);
            $videoCost = round($videoDurationSeconds * $costPerSecond, 6);

            // Update AI request status with cost
            $aiRequest->update([
                'status' => 'completed',
                'response' => $videoResult,
                'cost' => $videoCost,
            ]);

            Log::info('video_ai.completed', array_merge($ctx, [
                'video_url' => $videoResult['url'] ?? null,
                'path' => $videoResult['path'] ?? null,
                'cost' => $videoCost,
            ]));

            // Send push notification only after new URL is saved and process is complete
            (new PushNotificationService())->send(
                $card->user,
                'Video AI Ready!',
                'Your business card animation is now ready to view.',
                'video_ai_complete',
                ['card_id' => $card->id]
            );

        } catch (\Throwable $e) {
            Log::error('video_ai.failed', [
                'card_id' => $card->id,
                'ai_request_id' => $aiRequest->id,
                'error' => $e->getMessage(),
                'exception_class' => $e::class,
                'trace' => $e->getTraceAsString(),
            ]);

            $this->persistAiAutomationFailure($aiRequest, $e);

            // Send failure notification
            (new PushNotificationService())->send(
                $card->user,
                'Video AI Failed',
                'We encountered an error while animating your card. Please try again.',
                'video_ai_failed',
                ['card_id' => $card->id]
            );
        }
    }

    /**
     * Generate video from image using Veo API (predictLongRunning)
     */
    private function generateVideoFromImage(string $cardId, string $base64Image, string $mimeType, ?int $aiRequestId = null): array
    {
        $logCtx = array_filter([
            'card_id' => $cardId,
            'ai_request_id' => $aiRequestId,
        ]);

        $project = config('services.google.cloud_project');
        $location = config('services.google.cloud_location', 'us-central1');
        
        $endpoint = "https://{$location}-aiplatform.googleapis.com/v1/projects/{$project}/locations/{$location}/publishers/google/models/{$this->veoModelId}:predictLongRunning";

        $prompt = 'A cinematic, high-quality video of the person in the image giving a friendly, gentle hand wave to the camera. The movement is natural and localized to the arm. The person maintains a warm, steady smile and a friendly gaze. The background and lighting remain consistent with the original photo. Smooth motion, 4k, realistic textures, no black background, auto generated fill.';

        $requestBody = [
            'instances' => [
                [
                    'prompt' => $prompt,
                    'image' => [
                        'bytesBase64Encoded' => $base64Image,
                        'mimeType' => $mimeType,
                    ],
                ],
            ],
            'parameters' => [
                'aspectRatio' => '9:16',
                'durationSeconds' => 4,
                'resolution' => '720p',
                'generateAudio' => false,
                'personGeneration' => 'allow_adult',
                'sampleCount' => 1,
            ],
        ];

        $jsonPayload = json_encode($requestBody, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        unset($requestBody, $base64Image);

        $http = $this->googleCloudHttpClient();
        $accessToken = $this->googleCloudAccessToken();

        // Start video generation operation (with retry for transient WAF blocks)
        $maxRetries = 2;
        $lastStatus = 0;
        $lastBody = '';

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            Log::info('video_ai.predict_long_running_request', array_merge($logCtx, [
                'attempt' => $attempt,
                'endpoint_host' => parse_url($endpoint, PHP_URL_HOST),
                'payload_bytes' => strlen($jsonPayload),
            ]));

            $t0 = microtime(true);
            try {
                $response = $http->post($endpoint, [
                    'body' => $jsonPayload,
                    'headers' => $this->vertexRestHeaders($accessToken, true),
                    'timeout' => 180,
                    'connect_timeout' => 60,
                    'read_timeout' => 180,
                ]);
            } catch (\Throwable $httpEx) {
                $elapsedMs = (int) round((microtime(true) - $t0) * 1000);
                Log::error('video_ai.predict_long_running_http_exception', array_merge($logCtx, [
                    'attempt' => $attempt,
                    'elapsed_ms' => $elapsedMs,
                    'exception_class' => $httpEx::class,
                    'error' => $httpEx->getMessage(),
                ]));
                throw new \RuntimeException(
                    'predictLongRunning HTTP client error: ' . $httpEx->getMessage(),
                    0,
                    $httpEx
                );
            }

            $lastStatus = $response->getStatusCode();
            $lastBody = (string) $response->getBody();
            $elapsedMs = (int) round((microtime(true) - $t0) * 1000);

            Log::info('video_ai.predict_long_running_response', array_merge($logCtx, [
                'attempt' => $attempt,
                'http_status' => $lastStatus,
                'elapsed_ms' => $elapsedMs,
                'body_preview' => Str::limit(str_replace(["\n", "\r", "\t"], ' ', $lastBody), 500),
            ]));

            if ($lastStatus >= 200 && $lastStatus < 300) {
                break;
            }

            if ($this->isGoogleBlockedResponse($lastBody) && $attempt < $maxRetries) {
                Log::warning('video_ai.predict_long_running_retry_backoff', array_merge($logCtx, [
                    'attempt' => $attempt,
                    'sleep_seconds' => $attempt * 15,
                    'reason' => 'google_blocked_html',
                ]));
                sleep($attempt * 15); // 15s, 30s, … backoff for transient edge blocks
                continue;
            }

            if ($this->isGoogleBlockedResponse($lastBody)) {
                throw new \RuntimeException(
                    'Video generation HTTP error: Google edge blocked this server (anti-automation HTML). status='
                    . $lastStatus
                    . '. Hint: run the queue worker from GCP or a clean egress IP, or contact Google Cloud Support. body_preview='
                    . Str::limit(str_replace(["\n", "\r", "\t"], ' ', $lastBody), 400)
                );
            }

            throw new \RuntimeException(
                'Video generation HTTP error: status=' . $lastStatus . ' body=' . $lastBody
            );
        }

        unset($jsonPayload);

        $operationData = json_decode($lastBody, true);
        if (!is_array($operationData)) {
            throw new \RuntimeException(
                'Invalid JSON in video generation response. status=' . $lastStatus . ' body=' . $lastBody
            );
        }

        $operationName = $operationData['name'] ?? null;

        if (!$operationName) {
            throw new \RuntimeException(
                'No operation name in video generation response. status=' . $lastStatus
                . ' body=' . $lastBody
            );
        }

        Log::info('video_ai.operation_created', array_merge($logCtx, [
            'operation_name' => $operationName,
        ]));

        // Poll for completion using fetchPredictOperation
        $videoResult = $this->pollVideoOperation($operationName, $cardId, $location, $aiRequestId);

        return $videoResult;
    }

    /**
     * Poll video generation operation until complete using fetchPredictOperation
     */
    private function pollVideoOperation(string $operationName, string $cardId, string $location, ?int $aiRequestId = null): array
    {
        $logCtx = array_filter([
            'card_id' => $cardId,
            'ai_request_id' => $aiRequestId,
            'operation_name' => $operationName,
        ]);

        $project = config('services.google.cloud_project');
        $maxAttempts = 120; // 10 minutes with 5 second intervals
        $pollIntervalSeconds = 5;
        $attempts = 0;

        // Build the fetchPredictOperation endpoint
        $fetchEndpoint = "https://{$location}-aiplatform.googleapis.com/v1/projects/{$project}/locations/{$location}/publishers/google/models/{$this->veoModelId}:fetchPredictOperation";

        $lastOperation = null;
        $http = $this->googleCloudHttpClient();
        $accessToken = $this->googleCloudAccessToken();
        $pollStartedAt = microtime(true);

        Log::info('video_ai.poll_started', array_merge($logCtx, [
            'max_attempts' => $maxAttempts,
            'interval_seconds' => $pollIntervalSeconds,
            'max_wait_minutes' => (int) round(($maxAttempts * $pollIntervalSeconds) / 60),
            'fetch_host' => parse_url($fetchEndpoint, PHP_URL_HOST),
        ]));

        while ($attempts < $maxAttempts) {
            sleep($pollIntervalSeconds);
            $attempts++;

            $t0 = microtime(true);
            $response = $http->post($fetchEndpoint, [
                'json' => ['operationName' => $operationName],
                'headers' => $this->vertexRestHeaders($accessToken, true),
                'timeout' => 30,
            ]);

            $status = $response->getStatusCode();
            $body = (string) $response->getBody();
            $requestMs = (int) round((microtime(true) - $t0) * 1000);

            if ($status < 200 || $status >= 300) {
                Log::warning('video_ai.poll_http_error', array_merge($logCtx, [
                    'poll_attempt' => $attempts,
                    'http_status' => $status,
                    'elapsed_since_poll_start_sec' => (int) round(microtime(true) - $pollStartedAt),
                    'body_preview' => Str::limit(str_replace(["\n", "\r", "\t"], ' ', $body), 400),
                ]));
                if ($this->isGoogleBlockedResponse($body)) {
                    throw new \RuntimeException(
                        'fetchPredictOperation HTTP error: anti-automation HTML response. status=' . $status . ' body=' . $body
                    );
                }
                throw new \RuntimeException(
                    'fetchPredictOperation HTTP error: status=' . $status . ' body=' . $body
                );
            }

            $operation = json_decode($body, true);
            if (!is_array($operation)) {
                throw new \RuntimeException(
                    'fetchPredictOperation: invalid JSON. status=' . $status . ' body=' . $body
                );
            }
            $lastOperation = $operation;

            $done = !empty($operation['done']);
            $elapsedSec = (int) round(microtime(true) - $pollStartedAt);
            Log::info('video_ai.poll_tick', array_merge($logCtx, [
                'poll_attempt' => $attempts,
                'done' => $done,
                'elapsed_since_poll_start_sec' => $elapsedSec,
                'request_ms' => $requestMs,
                'operation_keys' => array_keys($operation),
                'has_error' => isset($operation['error']),
                'has_metadata' => isset($operation['metadata']),
                'has_response' => isset($operation['response']),
            ]));

            if (isset($operation['done']) && $operation['done']) {
                Log::info('video_ai.operation_done', array_merge($logCtx, [
                    'poll_attempt' => $attempts,
                    'elapsed_since_poll_start_sec' => $elapsedSec,
                ]));

                if (isset($operation['error'])) {
                    Log::error('video_ai.operation_error_from_api', array_merge($logCtx, [
                        'error' => $operation['error'],
                    ]));
                    throw new \RuntimeException(
                        'Video generation operation error: ' . json_encode($operation['error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                }

                $operationResponse = $operation['response'] ?? [];

                // Check for videos in the response (new format)
                $videos = $operationResponse['videos'] ?? [];

                // Also check for generateVideoResponse format (legacy)
                if (empty($videos)) {
                    $generatedVideos = $operationResponse['generateVideoResponse']['generatedVideos'] ?? [];
                    if (!empty($generatedVideos)) {
                        $video = $generatedVideos[0]['video'] ?? null;
                        if ($video) {
                            if (isset($video['bytesBase64Encoded'])) {
                                $videoBuffer = base64_decode($video['bytesBase64Encoded']);

                                return $this->uploadVideoToCloud($cardId, $videoBuffer);
                            } elseif (isset($video['gcsUri'])) {
                                return [
                                    'url' => $video['gcsUri'],
                                    'path' => $video['gcsUri'],
                                ];
                            }
                        }
                    }
                }

                if (empty($videos)) {
                    throw new \RuntimeException(
                        'No videos in operation response. operation='
                        . json_encode($operation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                }

                $video = $videos[0] ?? null;

                if (!$video) {
                    throw new \RuntimeException(
                        'Video object not found in response. operation='
                        . json_encode($operation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                }

                if (isset($video['gcsUri'])) {
                    // Video stored in GCS - download and upload to our bucket
                    $gcsUri = $video['gcsUri'];

                    // Download video from GCS URI
                    $videoContent = $this->downloadFromGcsUri($gcsUri);

                    if ($videoContent === false) {
                        // If we can't download, return the GCS URI directly
                        return [
                            'url' => $gcsUri,
                            'path' => $gcsUri,
                        ];
                    }

                    return $this->uploadVideoToCloud($cardId, $videoContent);
                } elseif (isset($video['bytesBase64Encoded'])) {
                    // Video returned as base64 - upload to GCS
                    $videoBuffer = base64_decode($video['bytesBase64Encoded']);

                    return $this->uploadVideoToCloud($cardId, $videoBuffer);
                } else {
                    throw new \RuntimeException(
                        'Video entry has no gcsUri or bytesBase64Encoded. video='
                        . json_encode($video, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        . ' operation='
                        . json_encode($operation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    );
                }
            }
        }

        Log::error('video_ai.poll_timeout', array_merge($logCtx, [
            'poll_attempts' => $attempts,
            'last_operation_preview' => $lastOperation !== null
                ? Str::limit(json_encode($lastOperation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 2000)
                : null,
        ]));

        throw new \RuntimeException(
            'Video generation timed out after ' . $maxAttempts . ' polls. last_operation='
            . json_encode($lastOperation, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Load card image content - prefer storage to avoid HTTP fetch (reduces Google blocks).
     * Falls back to HTTP only when image is an external URL.
     */
    private function loadCardImageContent(Card $card): string|false
    {
        $profileImage = $card->profile_image;
        if (!$profileImage) {
            return false;
        }

        // If stored as path (avatars/xxx.jpg), read from storage directly
        $isExternalUrl = str_starts_with($profileImage, 'http://') || str_starts_with($profileImage, 'https://');
        if (!$isExternalUrl) {
            foreach (['public', 'gcs'] as $disk) {
                try {
                    if (Storage::disk($disk)->exists($profileImage)) {
                        return Storage::disk($disk)->get($profileImage);
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }

        // External URL - use Http client with proper headers to reduce blocks
        $imageUrl = $card->profile_image_url;
        $response = Http::withHeaders($this->googleApiHeaders())
            ->timeout(30)
            ->get($imageUrl);

        return $response->successful() ? $response->body() : false;
    }

    /**
     * Download video content from GCS URI
     */
    private function downloadFromGcsUri(string $gcsUri): string|false
    {
        try {
            // Parse gs://bucket/path format
            if (!str_starts_with($gcsUri, 'gs://')) {
                return false;
            }

            $path = substr($gcsUri, 5); // Remove 'gs://'
            $parts = explode('/', $path, 2);
            
            if (count($parts) < 2) {
                return false;
            }

            $bucket = $parts[0];
            $objectPath = $parts[1];

            // Use Google Cloud Storage JSON API to download
            $url = "https://storage.googleapis.com/storage/v1/b/{$bucket}/o/" . urlencode($objectPath) . "?alt=media";

            $response = $this->googleCloudHttpClient()->get($url, [
                'headers' => $this->vertexRestHeaders($this->googleCloudAccessToken(), false),
                'timeout' => 60,
            ]);

            $status = $response->getStatusCode();
            if ($status < 200 || $status >= 300) {
                return false;
            }

            return (string) $response->getBody();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Delete a file from GCS.
     * Delegates to MediaStorageHelper for centralised URL/path parsing logic.
     */
    private function deleteFileFromGcs(string $urlOrPath): void
    {
        MediaStorageHelper::deleteFromStorage($urlOrPath, 'gcs');
    }

    /**
     * Build card data array from extracted data
     */
    private function buildCardDataFromExtracted(array $extractedData): array
    {
        $cardData = [];
        
        $fields = ['full_name', 'email', 'phone_num', 'bio', 'company_name', 'position'];
        
        foreach ($fields as $field) {
            if (!empty($extractedData[$field])) {
                $cardData[$field] = $extractedData[$field];
            }
        }

        return $cardData;
    }

    /**
     * @return array<string, mixed> Decoded JSON matching prior REST generateContent shape (camelCase keys).
     */
    private function generateContentResponseToArray(GenerateContentResponse $response): array
    {
        $json = $response->serializeToJsonString();
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Vertex generateContent via official PredictionServiceClient (REST transport).
     */
    private function callVertexGenerateContent(GenerateContentRequest $request): array
    {
        try {
            $response = $this->vertexPredictionClient()->generateContent($request);
        } catch (ApiException $e) {
            $meta = $e->getMetadata();
            $details = $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';

            throw new \RuntimeException(
                'Vertex generateContent error: ' . $e->getMessage() . ($details !== '' ? ' details=' . $details : ''),
                0,
                $e
            );
        }

        return $this->generateContentResponseToArray($response);
    }

    /**
     * Build GenerateContentRequest for image + system prompt (same semantics as former REST body).
     */
    private function buildVertexGenerateContentRequest(
        string $base64Image,
        string $mimeType,
        string $systemPrompt,
        array $generationConfigOverrides = []
    ): GenerateContentRequest {
        $rawImage = base64_decode($base64Image, true);
        if ($rawImage === false) {
            throw new \RuntimeException('Invalid base64 image payload for Vertex generateContent');
        }

        $project = config('services.google.cloud_project');
        if ($project === null || $project === '') {
            throw new \RuntimeException('GOOGLE_CLOUD_PROJECT_ID is not configured');
        }

        $location = config('services.google.cloud_location', 'us-central1');
        $model = PredictionServiceClient::projectLocationPublisherModelName(
            $project,
            $location,
            'google',
            $this->modelId
        );

        $blob = new Blob([
            'mime_type' => $mimeType,
            'data' => $rawImage,
        ]);
        $userPart = new Part(['inline_data' => $blob]);
        $userContent = new Content([
            'role' => 'user',
            'parts' => [$userPart],
        ]);

        $systemContent = new Content([
            'parts' => [new Part(['text' => $systemPrompt])],
        ]);

        $defaultGen = [
            'temperature' => 0.1,
            'response_mime_type' => 'application/json',
            'max_output_tokens' => $this->maxOutputTokensPerRequest,
        ];
        $generationConfig = new GenerationConfig(array_merge($defaultGen, $generationConfigOverrides));

        return (new GenerateContentRequest())
            ->setModel($model)
            ->setContents([$userContent])
            ->setSystemInstruction($systemContent)
            ->setGenerationConfig($generationConfig);
    }

    /**
     * Extract card info from image using Gemini API
     * Returns ['data' => extractedData, 'usage' => usageMetadata]
     */
    private function extractCardInfoFromImage(string $base64Image, string $mimeType, $linkTypes): array
    {
        $linkTypesInfo = $linkTypes->map(function ($type) {
            return "- ID: {$type->id}, Display: {$type->display}, Base URL: {$type->base_url}";
        })->join("\n");

        $systemPrompt = "Your knowledge cutoff date is January 2025.
Using the given image, extract the contact information and return it in the specified JSON format.

Available Link Types:
{$linkTypesInfo}

Instructions:
1. Extract name, email, phone, bio, company, and position.
2. For social links or websites, match them against the \"Available Link Types\" list.
3. If a match is found, include it in the \"links\" array with the correct \"link_type_id\" and the value (e.g., username or full URL if no base URL).
4. If you find a social link that doesn't match any type, ignore it.
5. For the value field in \"links\", if a base_url is provided for that type, only provide the part that comes after the base_url.
6. Return only a JSON object matching the schema below.

JSON Schema:
{
  \"full_name\": \"String\",
  \"email\": \"String\",
  \"phone_num\": \"String\",
  \"bio\": \"String\",
  \"company_name\": \"String\",
  \"position\": \"String\",
  \"links\": [
    {
      \"link_type_id\": number,
      \"value\": \"String\"
    }
  ]
}";

        $vertexRequest = $this->buildVertexGenerateContentRequest($base64Image, $mimeType, $systemPrompt);
        $responseData = $this->callVertexGenerateContent($vertexRequest);

        $usageMetadata = $responseData['usageMetadata'] ?? null;

        return [
            'data' => $this->parseGeminiResponse($responseData),
            'usage' => $usageMetadata,
        ];
    }

    /**
     * Extract contact info from image for mobile contacts
     */
    private function extractContactFromImage(string $base64Image, string $mimeType): array
    {
        $systemPrompt = "Your knowledge cutoff date is January 2025.
Using the given image extract the contact info and return it in the specified JSON format.

JSON Schema:
{
  \"newContact\": {
    \"name\": {
      \"first\": \"String\",
      \"last\": \"String\"
    },
    \"phones\": [
      {
        \"number\": \"String\"
      }
    ],
    \"emails\": [
      {
        \"address\": \"String\"
      }
    ],
    \"notes\": [
      {
        \"content\": \"String (Any details remaining from the business card)\"
      }
    ]
  }
}

Instructions:
1. Extract the first and last name from the business card.
2. Extract all phone numbers found.
3. Extract all email addresses found.
4. Any additional information (company, position, address, website, etc.) should be added to notes.
5. Return only a JSON object matching the schema above.";


        $vertexRequest = $this->buildVertexGenerateContentRequest($base64Image, $mimeType, $systemPrompt);
        $responseData = $this->callVertexGenerateContent($vertexRequest);

        return $this->parseContactResponse($responseData);
    }

    /**
     * Parse Gemini response for card extraction
     */
    private function parseGeminiResponse(array $responseData): array
    {
        $jsonText = $this->extractTextFromGeminiResponse($responseData);
        return json_decode($jsonText, true);
    }

    /**
     * Parse Gemini response for contact extraction
     */
    private function parseContactResponse(array $responseData): array
    {
        $jsonText = $this->extractTextFromGeminiResponse($responseData);
        $parsedData = json_decode($jsonText, true);

        if (!isset($parsedData['newContact'])) {
            throw new \Exception('No contact data found in response');
        }

        return $parsedData['newContact'];
    }

    /**
     * Extract text content from Gemini API response
     */
    private function extractTextFromGeminiResponse(array $responseData): string
    {
        $jsonText = '';

        if (isset($responseData['candidates']) && !empty($responseData['candidates'])) {
            $content = $responseData['candidates'][0]['content'] ?? null;
            $parts = $content['parts'] ?? null;
            if ($parts && !empty($parts)) {
                $jsonText = $parts[0]['text'] ?? '';
            }
        }

        if (empty($jsonText)) {
            throw new \Exception('No content in Gemini response');
        }

        // Clean potential markdown code blocks if Gemini didn't return pure JSON
        $jsonText = $this->cleanJsonFromMarkdown($jsonText);

        return $jsonText;
    }

    /**
     * Calculate cost from Gemini usage metadata (pricing per 1M tokens)
     */
    private function calculateGeminiCost(?array $usageMetadata): ?float
    {
        try {
            if (!$usageMetadata) {
                return null;
            }

            $promptTokens = $usageMetadata['promptTokenCount'] ?? $usageMetadata['prompt_token_count'] ?? 0;
            $outputTokens = $usageMetadata['candidatesTokenCount'] ?? $usageMetadata['candidates_token_count'] ?? 0;

            if ($promptTokens === 0 && $outputTokens === 0) {
                return null;
            }

            $inputPrice = config('services.gemini.input_price_per_million', 0.30);
            $outputPrice = config('services.gemini.output_price_per_million', 2.50);

            $inputCost = ($promptTokens / 1_000_000) * $inputPrice;
            $outputCost = ($outputTokens / 1_000_000) * $outputPrice;

            return round($inputCost + $outputCost, 6);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Clean JSON text from markdown code blocks
     */
    private function cleanJsonFromMarkdown(string $jsonText): string
    {
        if (str_contains($jsonText, '```json')) {
            $jsonText = explode('```json', $jsonText)[1];
            $jsonText = explode('```', $jsonText)[0];
            $jsonText = trim($jsonText);
        } elseif (str_contains($jsonText, '```')) {
            $jsonText = explode('```', $jsonText)[1];
            $jsonText = explode('```', $jsonText)[0];
            $jsonText = trim($jsonText);
        }

        return $jsonText;
    }

}
