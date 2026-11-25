<?php

namespace App\Jobs;

use App\Models\SsoNotificationPush;
use App\Services\Sso\SsoPortalClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushSsoNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 15;

    /**
     * @var list<int>
     */
    public array $backoff = [15, 60, 180];

    public function __construct(
        public readonly string $externalId,
        public readonly array $payload,
        public readonly string $payloadHash,
        public readonly int $version = 1
    ) {}

    public function handle(SsoPortalClient $ssoClient): void
    {
        $result = $ssoClient->pushNotification($this->payload);

        $pushRecord = SsoNotificationPush::where('external_id', $this->externalId)->first();

        if ($result['success'] ?? false) {
            if ($pushRecord) {
                $pushRecord->update([
                    'application_code' => (string) ($this->payload['application_code'] ?? config('sso.application_code', 'WS1')),
                    'notification_type' => (string) ($this->payload['notification_type'] ?? 'approval'),
                    'payload_hash' => $this->payloadHash,
                    'status' => SsoNotificationPush::STATUS_SENT,
                    'version' => $this->version,
                    'attempts' => ((int) $pushRecord->attempts) + 1,
                    'last_pushed_at' => now(),
                    'resolved_at' => null,
                    'last_error' => null,
                    'last_response' => $result['data'] ?? null,
                ]);
            }

            return;
        }

        $statusCode = (int) ($result['status'] ?? 0);
        $message = (string) ($result['message'] ?? 'Gagal mengirim notifikasi ke Portal SSO.');

        if ($pushRecord) {
            $pushRecord->update([
                'status' => SsoNotificationPush::STATUS_FAILED,
                'attempts' => ((int) $pushRecord->attempts) + 1,
                'last_error' => $message,
                'last_response' => $result['data'] ?? null,
            ]);
        }

        Log::warning('PushSsoNotificationJob failed', [
            'external_id' => $this->externalId,
            'http_status' => $statusCode,
            'error_code' => $result['error_code'] ?? null,
            'message' => $message,
        ]);

        // Client/validation/auth errors (4xx kecuali 429) atau missing token tidak perlu di-retry
        $isNonRetryable = ($statusCode === 0 && str_contains($message, 'belum diisi'))
            || ($statusCode >= 400 && $statusCode < 500 && $statusCode !== 429);

        if ($isNonRetryable) {
            if ($this->job) {
                $this->fail(new \RuntimeException($message));

                return;
            }
        }

        throw new \RuntimeException($message);
    }
}
