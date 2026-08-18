<?php

namespace App\Filament\Actions;

use App\Models\RevisiProgramKerja;
use Filament\Actions\Action;
use Filament\Actions\Action as HeaderAction;

class ExecutiveDirectorNotesAction
{
    /**
     * Karena Action ini bisa dipanggil di Header (Halaman List/View) 
     * atau di Baris Tabel, kita buat logic-nya fleksibel.
     */
    public static function make(string $type = 'table'): mixed
    {
        // Mendukung dua tipe action Filament
        $action = $type === 'header' ? HeaderAction::make('executive_director_notes') : Action::make('executive_director_notes');

        return $action
            ->label('Catatan dari Pelaksana Harian (ED)')
            ->icon('heroicon-m-clipboard-document-list')
            ->color('gray')
            ->visible(function (): bool {
                $user = auth()->user();
                if (!$user || !$user->organizationId()) return false;

                return RevisiProgramKerja::query()
                    ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                    ->whereHas('programKerja', function ($q) use ($user) {
                        $q->whereIn('id_organization', $user->organizationIds());
                    })
                    ->exists();
            })
            ->modalHeading('Catatan dari Pelaksana Harian (ED)')
            ->modalSubmitAction(false)
            ->modalCancelAction(fn($action) => $action->label('Tutup'))
            ->modalContent(function () {
                $organizationIds = auth()->user()->organizationIds();

                $revisions = RevisiProgramKerja::query()
                    ->with('user')
                    ->where('bagian_yang_perlu_direvisi', 'catatan dari Executive Director')
                    ->whereHas('programKerja', function ($q) use ($organizationIds) {
                        $q->whereIn('id_organization', $organizationIds);
                    })
                    ->latest()
                    ->get()
                    ->unique('keterangan_revisi');

                return view('filament.components.project-executive-notes', [
                    'revisions' => $revisions,
                ]);
            });
    }
}
