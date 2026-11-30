<?php

namespace App\Jobs;

use App\Http\Controllers\AiAutomationController;
use App\Models\AiAutomationRequest;
use App\Models\Card;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAiCardVideoAnimation implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /** Must exceed worst-case Veo HTTP + poll + GCS (see AiAutomationController). */
    public int $timeout = 660;

    public int $tries = 1;

    public function __construct(
        public string $cardId,
        public int $aiRequestId
    ) {}

    public function handle(): void
    {
        // Queue CLI often defaults to 128M–768M; Veo + Guzzle + large JSON can exceed that.
        ini_set('memory_limit', '1536M');

        Log::info('video_ai.job_handle_started', [
            'card_id' => $this->cardId,
            'ai_request_id' => $this->aiRequestId,
            'queue_connection' => config('queue.default'),
        ]);

        $card = Card::find($this->cardId);
        $aiRequest = AiAutomationRequest::find($this->aiRequestId);

        if ($card === null || $aiRequest === null) {
            Log::error('video_ai.job_missing_models', [
                'card_id' => $this->cardId,
                'ai_request_id' => $this->aiRequestId,
                'card_found' => $card !== null,
                'ai_request_found' => $aiRequest !== null,
            ]);

            return;
        }

        $controller = app(AiAutomationController::class);
        $controller->processVideoGeneration($card, $aiRequest);
    }

    public function failed(?\Throwable $e): void
    {
        Log::error('video_ai.job_failed_terminal', [
            'card_id' => $this->cardId,
            'ai_request_id' => $this->aiRequestId,
            'error' => $e?->getMessage(),
            'exception_class' => $e !== null ? $e::class : null,
        ]);

        $row = AiAutomationRequest::where('id', $this->aiRequestId)->where('status', 'processing')->first();
        if ($row === null) {
            return;
        }

        $payload = $e !== null
            ? json_encode([
                'class' => $e::class,
                'message' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : 'Job failed or timed out (no exception)';

        AiAutomationRequest::where('id', $this->aiRequestId)->update([
            'status' => 'failed',
            'error' => $payload,
        ]);
    }
}
