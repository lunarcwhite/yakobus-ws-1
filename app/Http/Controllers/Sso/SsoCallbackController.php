<?php

namespace App\Http\Controllers\Sso;

use App\Http\Controllers\Controller;
use App\Models\SsoCallbackEvent;
use App\Models\SsoLinkedAccount;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SsoCallbackController extends Controller
{
    /**
     * Menangani callback penautan akun dari Portal SSO (ACCOUNT_LINKED).
     */
    public function linkCallback(Request $request): JsonResponse
    {
        return $this->handleCallback($request, 'ACCOUNT_LINKED');
    }

    /**
     * Menangani callback pembatalan tautan akun dari Portal SSO (ACCOUNT_UNLINKED).
     */
    public function unlinkCallback(Request $request): JsonResponse
    {
        return $this->handleCallback($request, 'ACCOUNT_UNLINKED');
    }

    /**
     * Menangani callback sinkronisasi akun dari Portal SSO.
     */
    public function syncCallback(Request $request): JsonResponse
    {
        return $this->handleCallback($request, 'ACCOUNT_SYNCED');
    }

    /**
     * Core handler untuk memvalidasi HMAC, menjamin idempotency, dan mengeksekusi payload callback.
     */
    protected function handleCallback(Request $request, string $expectedEventType): JsonResponse
    {
        $rawBody = $request->getContent();
        $secret = config('sso.callback_secret');

        // 1. Verifikasi HMAC Signature jika secret dikonfigurasi
        if (!empty($secret)) {
            $sigHeader = $request->header('X-Portal-Signature', '');
            $verification = $this->verifySignature($sigHeader, $rawBody, $secret);

            if (!$verification['valid']) {
                Log::warning('SSO callback signature verification failed', [
                    'reason' => $verification['error'],
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $verification['error'],
                ], 401);
            }
        }

        $payload = json_decode($rawBody, true) ?: [];
        $eventId = $request->header('X-Event-ID') ?: ($payload['event_id'] ?? null);
        $eventType = $payload['event_type'] ?? $expectedEventType;

        if (!$eventId) {
            return response()->json([
                'success' => false,
                'message' => 'Event ID tidak ditemukan pada header maupun payload.',
            ], 422);
        }

        // 2. Idempotency Check
        $existingEvent = SsoCallbackEvent::where('event_id', $eventId)->first();
        if ($existingEvent && $existingEvent->isProcessed()) {
            return response()->json([
                'success' => true,
                'message' => 'Event telah diproses sebelumnya (Idempotent OK).',
            ]);
        }

        $eventRecord = SsoCallbackEvent::updateOrCreate(
            ['event_id' => $eventId],
            [
                'event_type' => $eventType,
                'payload_hash' => hash('sha256', $rawBody),
                'status' => 'PROCESSING',
                'received_at' => now(),
                'payload' => $payload,
            ]
        );

        // 3. Proses Bisnis Database
        try {
            DB::beginTransaction();

            $this->processEventPayload($eventType, $payload);

            $eventRecord->update([
                'status' => 'PROCESSED',
                'processed_at' => now(),
                'error_message' => null,
            ]);

            DB::commit();

            Log::info("SSO Callback processed: [{$eventType}] Event ID: {$eventId}");

            return response()->json([
                'success' => true,
                'message' => 'Callback berhasil diproses.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            $eventRecord->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage(),
            ]);

            Log::error("SSO Callback processing failed: {$e->getMessage()}", [
                'event_id' => $eventId,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses callback.',
            ], 500);
        }
    }

    /**
     * Memproses logika bisnis per tipe event callback.
     */
    protected function processEventPayload(string $eventType, array $payload): void
    {
        $appCode = $payload['application_code'] ?? config('sso.application_code', 'WS1');
        $localUserId = $payload['local_account']['local_user_id']
            ?? $payload['local_user_id']
            ?? $payload['user_id']
            ?? null;

        if (!$localUserId) {
            throw new \InvalidArgumentException('local_user_id tidak ditemukan pada payload callback.');
        }

        $user = User::findOrFail($localUserId);
        $identity = $payload['identity'] ?? [];
        $linkedAccountId = $payload['linked_account_id'] ?? $payload['sso_id'] ?? null;
        $subject = $identity['subject'] ?? $payload['sso_subject'] ?? null;
        $ssoName = $identity['name'] ?? $payload['sso_name'] ?? $user->name;
        $ssoEmail = $identity['email'] ?? $payload['sso_email'] ?? $user->email;
        $issuer = $identity['issuer'] ?? null;

        if ($eventType === 'ACCOUNT_LINKED') {
            SsoLinkedAccount::updateOrCreate(
                [
                    'application_code' => $appCode,
                    'local_user_id' => $user->id,
                ],
                [
                    'linked_account_id' => $linkedAccountId,
                    'issuer' => $issuer,
                    'subject' => $subject,
                    'sso_name' => $ssoName,
                    'sso_email' => $ssoEmail,
                    'status' => 'ACTIVE',
                    'linked_at' => now(),
                    'unlinked_at' => null,
                    'last_synced_at' => now(),
                    'metadata' => $payload,
                ]
            );
        } elseif ($eventType === 'ACCOUNT_UNLINKED') {
            SsoLinkedAccount::where('application_code', $appCode)
                ->where('local_user_id', $user->id)
                ->update([
                    'status' => 'UNLINKED',
                    'unlinked_at' => now(),
                ]);
        } elseif ($eventType === 'ACCOUNT_SYNCED') {
            SsoLinkedAccount::where('application_code', $appCode)
                ->where('local_user_id', $user->id)
                ->update([
                    'sso_name' => $ssoName,
                    'sso_email' => $ssoEmail,
                    'last_synced_at' => now(),
                    'metadata' => $payload,
                ]);
        }
    }

    /**
     * Memverifikasi tanda tangan HMAC SHA-256 header (format t=...,v1=...).
     */
    protected function verifySignature(string $header, string $rawBody, string $secret): array
    {
        if (empty($header)) {
            return ['valid' => false, 'error' => 'Header X-Portal-Signature tidak ditemukan.'];
        }

        $parts = explode(',', $header);
        $timestamp = null;
        $signature = null;

        foreach ($parts as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                if ($kv[0] === 't') {
                    $timestamp = (int) $kv[1];
                } elseif ($kv[0] === 'v1') {
                    $signature = $kv[1];
                }
            }
        }

        if (!$timestamp || !$signature) {
            return ['valid' => false, 'error' => 'Format X-Portal-Signature tidak valid (harus t=...,v1=...).'];
        }

        // Toleransi timestamp 300 detik (5 menit)
        if (abs(time() - $timestamp) > 300) {
            return ['valid' => false, 'error' => 'Timestamp callback telah kedaluwarsa (> 300 detik).'];
        }

        $signedPayload = $timestamp . '.' . $rawBody;
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return ['valid' => false, 'error' => 'Signature HMAC callback tidak cocok.'];
        }

        return ['valid' => true];
    }
}
