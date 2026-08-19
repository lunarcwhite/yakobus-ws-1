@include('filament.components.attachment-preview', [
    'url' => $url ?? null,
    'attachment' => $attachment ?? null,
    'title' => $title ?? null,
    'isImage' => $isImage ?? null,
])