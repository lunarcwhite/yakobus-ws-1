@include('filament.components.attachment-preview', [
    'url' => $url ?? null,
    'attachment' => $attachment ?? null,
    'title' => $title ?? 'Invoice / Bukti Pembayaran',
    'isImage' => $isImage ?? null,
])