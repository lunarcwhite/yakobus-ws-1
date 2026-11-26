<?php

use App\Utils\Event\EventDataSyncHelper;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        EventDataSyncHelper::syncAllApprovedFirstFrequencies();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: backfilled approved first frequency records should not be reverted on rollback
    }
};
