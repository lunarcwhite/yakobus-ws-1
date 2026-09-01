<?php

namespace App\Livewire\Topbar;

use App\Enums\ReviewNoteStatus;
use App\Models\ApprovalProposal;
use App\Models\ProgramKerja;
use App\Models\ReviewNote;
use App\Models\TanggalFrekuensiPelaksanaanProject;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class UnifiedReviewNotification extends Component
{
    public function getUnreadRepliesProperty()
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return app(\App\Services\ReviewNotes\ReviewNoteService::class)->getUnreadRepliesForUser($user);
    }

    public function getPendingRevisionsProperty()
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return app(\App\Services\ReviewNotes\ReviewNoteService::class)->getPendingRevisionsForUser($user);
    }

    public function getTotalCountProperty(): int
    {
        return $this->unreadReplies->count() + $this->pendingRevisions->count();
    }

    public function markAsRead($id)
    {
        $note = ReviewNote::find($id);
        if ($note) {
            $note->update(['is_unread' => false]);

            Notification::make()
                ->title('Ditandai sebagai dibaca')
                ->success()
                ->send();
        }
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $ids = $this->unreadReplies->pluck('id');
        if ($ids->isNotEmpty()) {
            ReviewNote::whereIn('id', $ids)->update(['is_unread' => false]);
        }

        Notification::make()
            ->title('Semua notifikasi ditandai dibaca')
            ->success()
            ->send();
    }

    public function navigateToNotable($noteId)
    {
        $note = ReviewNote::with('notable')->find($noteId);
        if (! $note || ! $note->notable) {
            return;
        }

        $note->update(['is_unread' => false]);

        $notable = $note->notable;

        if ($notable instanceof ProgramKerja) {
            return redirect()->to(
                \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('view', ['record' => $notable->id])
            );
        }

        if ($notable instanceof ApprovalProposal) {
            return redirect()->to(
                \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', [
                    'record' => $notable->id_tanggal_pelaksanaan_kegiatan,
                ])
            );
        }

        if ($notable instanceof TanggalPelaksanaanKegiatan) {
            return redirect()->to(
                \App\Filament\Resources\TanggalPelaksanaanKegiatans\TanggalPelaksanaanKegiatanResource::getUrl('view', [
                    'record' => $notable->id,
                ])
            );
        }

        if ($notable instanceof TanggalFrekuensiPelaksanaanProject) {
            return redirect()->to(
                \App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\TanggalFrekuensiPelaksanaanProjectResource::getUrl('view-lpj', [
                    'record' => $notable->id,
                ])
            );
        }
    }

    public function render()
    {
        return view('livewire.topbar.unified-review-notification');
    }
}
