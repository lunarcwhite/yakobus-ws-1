<?php

use App\Enums\StatusApprovalProposal;
use App\Utils\Budget\BudgetPhaseCalculator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('approval_proposal', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('id_program_kerja');
        $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
        // MySQL boolean is tinyint; SQLite retains the integer enum values.
        $table->boolean('status_approved')->default(0);
    });
});

test('approved planning selects final proposal approvals and excludes pending and rejected statuses', function () {
    foreach (StatusApprovalProposal::cases() as $status) {
        DB::table('approval_proposal')->insert([
            'id_program_kerja' => 1,
            'id_tanggal_pelaksanaan_kegiatan' => 100 + $status->value,
            'status_approved' => $status->value,
        ]);
    }

    expect(BudgetPhaseCalculator::approvedPlanningEventIds()->orderBy('id_tanggal_pelaksanaan_kegiatan')
        ->pluck('id_tanggal_pelaksanaan_kegiatan')->all())->toBe([101, 106, 107]);
});
