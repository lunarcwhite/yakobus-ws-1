<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Services\Export\ProjectReportCsvExportService;
use App\Utils\Database\QueryUtils;
use Illuminate\Http\Request;

class ExportProjectReportCsvController extends Controller
{
    public function __construct(
        protected ProjectReportCsvExportService $exportService
    ) {}

    /**
     * Export a single project report to CSV with Anti-IDOR check.
     */
    public function exportSingle($id)
    {
        $query = ProgramKerja::query();
        $query = QueryUtils::applyAccessControl($query);
        $query = ProjectReportCsvExportService::eagerLoadRelations($query);

        $record = $query->where('id', $id)->firstOrFail();

        return $this->exportService->downloadSingleProject($record);
    }

    /**
     * Export all accessible project reports to CSV with Anti-IDOR check and chunking.
     */
    public function exportAll(Request $request)
    {
        $user = auth()->user();
        $orgId = $request->query('id_organization');

        // Validasi Anti-IDOR: Non-admin tidak boleh sembarang query organisasi lain
        if ($orgId && $user && ! $user->hasRole(['SUPER_ADMIN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            if (! in_array((int) $orgId, array_map('intval', $user->organizationIds()))) {
                $orgId = $user->organizationId();
            }
        }

        $query = ProgramKerja::query();
        QueryUtils::applyAccessControl($query);

        if ($orgId) {
            $query->where('id_organization', $orgId);
        }

        $unitLabel = 'Seluruh-Unit';
        if ($orgId) {
            $org = Organization::find($orgId);
            if ($org) {
                $unitLabel = str_replace([' ', '/', '\\'], '-', $org->nama_organization);
            }
        }

        $filename = "Laporan-Konsolidasi-Project-{$unitLabel}-" . date('Ymd-His') . '.csv';

        return $this->exportService->downloadMultipleProjects($query, $filename);
    }
}
