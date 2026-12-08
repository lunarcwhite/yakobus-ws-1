<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Hr\DesignPhaseAssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class HrAssessmentApiController extends Controller
{
    public function __construct(
        protected DesignPhaseAssessmentService $assessmentService
    ) {}

    public function designPhase(Request $request, ?int $organizationId = null): JsonResponse
    {
        $validated = $request->validate([
            'tahun_pelajaran_id' => ['nullable', 'integer', 'min:1'],
            'organization_id' => ['nullable', 'integer', 'min:1'],
            'deadline_mode' => ['nullable', 'string', Rule::in(DesignPhaseAssessmentService::DEADLINE_MODES)],
        ]);

        $resolvedOrgId = $organizationId ?? (isset($validated['organization_id']) ? (int) $validated['organization_id'] : null);
        $tahunPelajaranId = isset($validated['tahun_pelajaran_id']) ? (int) $validated['tahun_pelajaran_id'] : null;
        $deadlineMode = $validated['deadline_mode'] ?? DesignPhaseAssessmentService::DEADLINE_MAY_LAST_WEEK;

        try {
            $result = $this->assessmentService->assess(
                tahunPelajaranId: $tahunPelajaranId,
                organizationId: $resolvedOrgId,
                deadlineMode: $deadlineMode,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'meta' => [
                'tahun_pelajaran_id' => $result['tahun_pelajaran']['id'],
                'tahun_pelajaran' => $result['tahun_pelajaran']['tahun_pelajaran'],
                'deadline_mode' => $result['deadline_mode'],
                'generated_at' => now()->toIso8601String(),
            ],
            'data' => $result['units'],
        ], 200);
    }

    public function designPhaseSeragam(Request $request, ?string $organization = null): JsonResponse
    {
        $validated = $request->validate([
            'organization' => ['nullable', 'string', 'max:255'],
            'organization_id' => ['nullable', 'string', 'max:255'],
            'tahun_pelajaran_id' => ['nullable', 'string', 'max:100'],
            'tahun_pelajaran' => ['nullable', 'string', 'max:100'],
            'deadline_mode' => ['nullable', 'string', Rule::in(DesignPhaseAssessmentService::DEADLINE_MODES)],
        ]);

        $resolvedOrganization = $organization
            ?? $validated['organization']
            ?? $validated['organization_id']
            ?? null;

        if ($resolvedOrganization === null || trim((string) $resolvedOrganization) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Parameter unit/organisasi wajib diisi.',
            ], 422);
        }

        $tahunPelajaran = $validated['tahun_pelajaran_id'] ?? $validated['tahun_pelajaran'] ?? null;
        $deadlineMode = $validated['deadline_mode'] ?? DesignPhaseAssessmentService::DEADLINE_DESIGN_LOCK_DATE;

        try {
            $data = $this->assessmentService->assessUniform(
                organization: $resolvedOrganization,
                tahunPelajaran: $tahunPelajaran,
                deadlineMode: $deadlineMode,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        if ($data === null) {
            return response()->json([
                'success' => false,
                'message' => 'Organisasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'nama' => 'RKT - Fase Design',
            'sistem' => 'WS1',
            'data' => $data,
        ], 200);
    }
}
