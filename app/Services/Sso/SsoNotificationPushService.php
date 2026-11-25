<?php

namespace App\Services\Sso;

use App\Jobs\PushSsoNotificationJob;
use App\Models\SsoNotificationPush;
use Illuminate\Support\Facades\Log;

class SsoNotificationPushService
{
    public function __construct(
        protected SsoNotificationService $notificationService
    ) {}

    /**
     * Menghitung notifikasi aktif WS1 dan mengirim pembaruan ke Portal SSO secara idempoten.
     *
     * @return array{total_active:int,dispatched:int,skipped:int,resolved:int,invalid:int,failed:int}
     */
    public function sync(
        ?int $targetUserId = null,
        bool $dryRun = false,
        bool $syncNow = false,
        ?int $limit = null
    ): array {
        $activeNotifications = $this->notificationService->getActiveNotifications($targetUserId);

        $stats = [
            'total_active' => count($activeNotifications),
            'dispatched' => 0,
            'skipped' => 0,
            'resolved' => 0,
            'invalid' => 0,
            'failed' => 0,
        ];

        $existingQuery = SsoNotificationPush::query();
        if ($targetUserId !== null) {
            $existingQuery->where('recipient_user_id', $targetUserId);
        }
        $existingRecords = $existingQuery->get()->keyBy('external_id');

        $activeExternalIds = [];

        foreach ($activeNotifications as $payload) {
            if (! $this->isValidPayload($payload)) {
                $stats['invalid']++;
                Log::warning('Melewati notifikasi SSO dengan payload tidak memenuhi syarat', [
                    'external_id' => $payload['external_id'] ?? null,
                    'notification_type' => $payload['notification_type'] ?? null,
                ]);
                continue;
            }

            $externalId = (string) $payload['external_id'];
            $activeExternalIds[] = $externalId;

            $payloadHash = $this->hashPayload($payload);
            /** @var SsoNotificationPush|null $existing */
            $existing = $existingRecords->get($externalId);

            if (
                $existing !== null
                && $existing->status === SsoNotificationPush::STATUS_SENT
                && hash_equals($existing->payload_hash, $payloadHash)
            ) {
                $stats['skipped']++;
                continue;
            }

            if ($limit !== null && $stats['dispatched'] >= $limit) {
                continue;
            }

            $version = $this->resolveNextVersion($existing);
            $outboundPayload = $payload;
            if ($version > 1) {
                $outboundPayload['version'] = $version;
            }

            $recipientUserId = isset($payload['recipient']['local_user_id']) && is_numeric($payload['recipient']['local_user_id'])
                ? (int) $payload['recipient']['local_user_id']
                : null;

            if (! $dryRun) {
                SsoNotificationPush::updateOrCreate(
                    ['external_id' => $externalId],
                    [
                        'application_code' => (string) ($payload['application_code'] ?? config('sso.application_code', 'WS1')),
                        'notification_type' => (string) $payload['notification_type'],
                        'recipient_user_id' => $recipientUserId,
                        'payload_hash' => $existing ? $existing->payload_hash : $payloadHash,
                        'status' => SsoNotificationPush::STATUS_PENDING,
                        'version' => $version,
                        'resolved_at' => null,
                    ]
                );

                try {
                    if ($syncNow) {
                        PushSsoNotificationJob::dispatchSync($externalId, $outboundPayload, $payloadHash, $version);
                    } else {
                        PushSsoNotificationJob::dispatch($externalId, $outboundPayload, $payloadHash, $version);
                    }
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    Log::error("Sinkronisasi notifikasi SSO gagal untuk {$externalId}: {$e->getMessage()}");
                    continue;
                }

                if ($syncNow || config('queue.default') === 'sync') {
                    $statusAfter = SsoNotificationPush::where('external_id', $externalId)->value('status');
                    if ($statusAfter === SsoNotificationPush::STATUS_FAILED) {
                        $stats['failed']++;
                        continue;
                    }
                }
            }

            $stats['dispatched']++;
        }

        if ($targetUserId === null && $limit === null) {
            $staleQuery = SsoNotificationPush::query()
                ->whereIn('status', [
                    SsoNotificationPush::STATUS_SENT,
                    SsoNotificationPush::STATUS_PENDING,
                    SsoNotificationPush::STATUS_FAILED,
                ]);

            if ($activeExternalIds !== []) {
                $staleQuery->whereNotIn('external_id', $activeExternalIds);
            }

            $staleCount = (clone $staleQuery)->count();
            $stats['resolved'] = $staleCount;

            if (! $dryRun && $staleCount > 0) {
                $staleQuery->update([
                    'status' => SsoNotificationPush::STATUS_RESOLVED,
                    'resolved_at' => now(),
                ]);
            }
        }

        return $stats;
    }

    protected function resolveNextVersion(?SsoNotificationPush $existing): int
    {
        if ($existing === null) {
            return 1;
        }

        if ($existing->status === SsoNotificationPush::STATUS_FAILED) {
            return max(1, (int) $existing->version);
        }

        return max(1, (int) $existing->version) + 1;
    }

    protected function isValidPayload(mixed $payload): bool
    {
        if (! is_array($payload) || array_is_list($payload)) {
            return false;
        }

        $externalId = trim((string) ($payload['external_id'] ?? ''));
        $type = strtolower(trim((string) ($payload['notification_type'] ?? '')));
        $title = trim((string) ($payload['content']['title'] ?? ''));
        $recipient = $payload['recipient'] ?? null;

        if ($externalId === '' || $title === '' || ! in_array($type, SsoNotificationService::SUPPORTED_TYPES, true)) {
            return false;
        }

        if (! is_array($recipient)) {
            return false;
        }

        return ! blank($recipient['sso_subject'] ?? null)
            || ! blank($recipient['employee_id'] ?? null)
            || ! blank($recipient['local_user_id'] ?? null);
    }

    protected function hashPayload(array $payload): string
    {
        unset($payload['version']);

        return hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
