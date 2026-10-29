<?php

namespace App\Http\Controllers\Cetak;

use App\Exports\MonitoringBudgetDetailsExport;
use App\Http\Controllers\Controller;
use App\Services\Budget\MonitoringBudgetDetails;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

final class CetakMonitoringBudgetDetailsController extends Controller
{
    public function __invoke(Request $request, int $record, string $phase, MonitoringBudgetDetails $builder)
    {
        $format = $request->input('format');
        abort_unless(in_array($format, ['pdf', 'excel'], true), 422);
        $data = $builder->build($record, $phase, $request->query());
        $filename = 'Rincian_Budget_'.$record.'_'.$phase;

        if ($format === 'excel') {
            return Excel::download(new MonitoringBudgetDetailsExport($data), $filename.'.xlsx');
        }

        return Pdf::loadView('budget.event-phase-document', ['data' => $data, 'excel' => false])
            ->setPaper('a4', 'landscape')->stream($filename.'.pdf');
    }
}
