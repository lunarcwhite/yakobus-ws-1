<?php

namespace App\Console\Commands;

use App\Services\Sso\SsoNotificationPushService;
use Illuminate\Console\Command;

class SsoSyncNotificationsCommand extends Command
{
    protected $signature = 'sso:sync-notifications
        {--user_id= : Filter ID pengguna lokal tertentu}
        {--limit= : Batasi jumlah notifikasi yang dikirim}
        {--dry-run : Simulasi tanpa mengirim HTTP request atau mengubah database}
        {--sync : Kirim langsung secara sinkron tanpa antrean}
        {--force : Jalankan meskipun SSO_NOTIFICATION_PUSH_ENABLED=false}';

    protected $description = 'Sinkronisasi notifikasi approval & tugas aktif WS1 ke Portal SSO (POST /api/integration/v1/notifications)';

    public function handle(SsoNotificationPushService $pushService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $syncNow = (bool) $this->option('sync');
        $force = (bool) $this->option('force');

        if (! $dryRun && ! $force && ! config('sso.notification_push_enabled', false)) {
            $this->info('Push notifikasi SSO dinonaktifkan (SSO_NOTIFICATION_PUSH_ENABLED=false).');

            return self::SUCCESS;
        }

        $rawUserId = $this->option('user_id');
        $userId = null;
        if ($rawUserId !== null && $rawUserId !== '') {
            if (! ctype_digit((string) $rawUserId) || (int) $rawUserId <= 0) {
                $this->error('Opsi --user_id harus berupa bilangan bulat positif.');

                return self::FAILURE;
            }
            $userId = (int) $rawUserId;
        }

        $rawLimit = $this->option('limit');
        $limit = null;
        if ($rawLimit !== null && $rawLimit !== '') {
            if (! ctype_digit((string) $rawLimit) || (int) $rawLimit <= 0) {
                $this->error('Opsi --limit harus berupa bilangan bulat positif.');

                return self::FAILURE;
            }
            $limit = (int) $rawLimit;
        }

        $stats = $pushService->sync(
            targetUserId: $userId,
            dryRun: $dryRun,
            syncNow: $syncNow,
            limit: $limit
        );

        $mode = $dryRun ? 'DRY-RUN' : ($syncNow ? 'SYNC' : 'QUEUED');
        $this->info("[{$mode}] Sinkronisasi notifikasi SSO selesai.");
        $this->table(
            ['Active', 'Dispatched', 'Skipped', 'Resolved', 'Invalid', 'Failed'],
            [[
                $stats['total_active'],
                $stats['dispatched'],
                $stats['skipped'],
                $stats['resolved'],
                $stats['invalid'],
                $stats['failed'],
            ]]
        );

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
