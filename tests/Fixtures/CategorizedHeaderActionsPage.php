<?php

namespace Tests\Fixtures;

use App\Enums\StatusApprovalPencairanAnggaran;
use App\Filament\Resources\PengajuanPencairanAnggarans\Pages\ViewPengajuanPencairanAnggaran;
use App\Models\PengajuanPencairanAnggaran;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Illuminate\Contracts\View\View;
use ReflectionMethod;

/** Renders the real disbursement header without mounting unrelated resource tabs. */
class CategorizedHeaderActionsPage extends Page
{
    public int $approvalStatus = StatusApprovalPencairanAnggaran::DIAJUKAN_KE_FINANCE->value;

    protected function getHeaderActions(): array
    {
        $record = new PengajuanPencairanAnggaran([
            'status_approval' => $this->approvalStatus,
            'jenis_pencairan_anggaran' => 'Transfer Langsung',
        ]);
        $record->id = 42;
        $page = new ViewPengajuanPencairanAnggaran;
        $page->record = $record;
        $actions = (new ReflectionMethod($page, 'getHeaderActions'))->invoke($page);
        foreach ($actions as $action) {
            $action->record($record);
            if ($action instanceof ActionGroup) {
                foreach ($action->getFlatActions() as $child) {
                    $child->record($record);
                }
            }
        }

        return $actions;
    }

    public function render(): View
    {
        return view()->file(__DIR__.'/views/categorized-header-actions.blade.php');
    }
}
