<?php

namespace App\Http\Controllers\Cetak;

use App\Exports\PreparationBudgetExport;
use App\Http\Controllers\Controller;
use App\Services\Budget\PreparationBudgetReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CetakPreparationController extends Controller
{
    public function __invoke(Request $request, PreparationBudgetReport $builder)
    {
        PreparationBudgetReport::authorize();
        $request->validate(['format' => ['required', 'in:pdf,excel']]);
        try {
            $report = $builder->build($request->query());
        } catch (\DomainException $error) {
            throw \Illuminate\Validation\ValidationException::withMessages(['report' => $error->getMessage()]);
        }
        if ($request->query('format') === 'excel') {
            $binder = \PhpOffice\PhpSpreadsheet\Cell\Cell::getValueBinder();
            try {
                return Excel::download(new PreparationBudgetExport($report), 'Dashboard_Preparation.xlsx');
            } finally {
                \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder($binder);
            }
        }

        return Pdf::loadView('pdf.dashboard-preparation', ['report' => $report])->setPaper('a4', 'landscape')->stream('Dashboard_Preparation.pdf');
    }
}
