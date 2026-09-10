@php
    $rawUrl = $url ?? null;
    $attachmentPath = $attachment ?? $path ?? ($state ?? null);

    if (is_array($attachmentPath)) {
        $attachmentPath = reset($attachmentPath) ?: null;
    }

    if (filled($rawUrl) && is_string($rawUrl)) {
        $fileUrl = $rawUrl;
    } elseif (filled($attachmentPath) && is_string($attachmentPath)) {
        $fileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($attachmentPath);
    } else {
        $fileUrl = null;
    }

    $parsedPath = $fileUrl ? (parse_url($fileUrl, PHP_URL_PATH) ?? $fileUrl) : null;
    $ext = $parsedPath ? strtolower(pathinfo($parsedPath, PATHINFO_EXTENSION)) : '';
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'];
    $isImageFile = isset($isImage) ? (bool)$isImage : in_array($ext, $imageExtensions);
@endphp

<style>
    .attachment-preview-wrapper {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 12px;
        font-family: inherit;
        box-sizing: border-box;
    }

    .attachment-preview-wrapper *,
    .attachment-preview-wrapper *::before,
    .attachment-preview-wrapper *::after {
        box-sizing: border-box;
    }

    /* Container */
    .attachment-preview-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
        gap: 10px;
    }

    /* Image Preview */
    .attachment-preview-image-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 8px;
        gap: 12px;
        width: 100%;
    }

    .attachment-preview-image {
        max-width: 100%;
        max-height: 75vh;
        object-fit: contain;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
        background-color: #f9fafb;
    }

    .dark .attachment-preview-image {
        border-color: #374151;
        background-color: #1f2937;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    /* Links */
    .attachment-preview-link {
        font-size: 13px;
        color: #2563eb;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
        transition: color 0.15s ease, text-decoration 0.15s ease;
    }

    .attachment-preview-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }

    .dark .attachment-preview-link {
        color: #60a5fa;
    }

    .dark .attachment-preview-link:hover {
        color: #93c5fd;
    }

    .attachment-preview-footer {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 100%;
        padding-top: 4px;
    }

    /* Header Bar */
    .attachment-preview-header {
        width: 100%;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 14px;
    }

    .dark .attachment-preview-header {
        background-color: #1f2937;
        border-color: #374151;
    }

    .attachment-preview-header-title {
        font-weight: 600;
        color: #374151;
    }

    .dark .attachment-preview-header-title {
        color: #d1d5db;
    }

    /* Action Buttons */
    .attachment-preview-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        background-color: #2563eb;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 500;
        border-radius: 6px;
        text-decoration: none;
        transition: background-color 0.15s ease, box-shadow 0.15s ease;
        border: none;
        cursor: pointer;
        line-height: 1.4;
    }

    .attachment-preview-btn:hover {
        background-color: #1d4ed8;
        color: #ffffff !important;
        text-decoration: none;
    }

    .attachment-preview-btn-lg {
        padding: 8px 16px;
        font-size: 14px;
        border-radius: 8px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
    }

    .attachment-preview-btn-lg:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    /* Iframe Container */
    .attachment-preview-iframe-box {
        position: relative;
        width: 100%;
        height: 75vh;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        background-color: #f9fafb;
    }

    .dark .attachment-preview-iframe-box {
        border-color: #374151;
        background-color: #111827;
    }

    .attachment-preview-iframe {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border: none;
    }

    /* Fallback / Other File Types / Empty State */
    .attachment-preview-fallback {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 32px 16px;
        gap: 14px;
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        width: 100%;
    }

    .dark .attachment-preview-fallback {
        background-color: #1f2937;
        border-color: #374151;
    }

    .attachment-preview-fallback-icon {
        font-size: 48px;
        line-height: 1;
    }

    .attachment-preview-fallback-title {
        font-size: 16px;
        font-weight: 600;
        color: #1f2937;
        margin: 0 0 4px 0;
    }

    .dark .attachment-preview-fallback-title {
        color: #f3f4f6;
    }

    .attachment-preview-fallback-desc {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
    }

    .dark .attachment-preview-fallback-desc {
        color: #9ca3af;
    }
</style>

<div class="attachment-preview-wrapper">
    @if (empty($fileUrl))
        <div class="attachment-preview-fallback">
            <div class="attachment-preview-fallback-icon">📁</div>
            <div>
                <h4 class="attachment-preview-fallback-title">Tidak Ada Lampiran</h4>
                <p class="attachment-preview-fallback-desc">Belum ada file lampiran yang diunggah untuk item ini.</p>
            </div>
        </div>
    @elseif ($isImageFile)
        <div class="attachment-preview-image-container">
            <img src="{{ $fileUrl }}" alt="{{ $title ?? 'Preview Lampiran' }}" class="attachment-preview-image" />
            <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="attachment-preview-link">
                🔍 Buka Gambar Ukuran Penuh di Tab Baru
            </a>
        </div>
    @elseif ($ext === 'pdf' || empty($ext))
        <div class="attachment-preview-container">
            @if(isset($title))
                <div class="attachment-preview-header">
                    <span class="attachment-preview-header-title">{{ $title }}</span>
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="attachment-preview-btn">
                        Buka di Tab Baru / Download PDF
                    </a>
                </div>
            @endif
            <div class="attachment-preview-iframe-box">
                <iframe src="{{ $fileUrl }}#toolbar=0" class="attachment-preview-iframe" frameborder="0" allowfullscreen></iframe>
            </div>
            <div class="attachment-preview-footer">
                <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="attachment-preview-link">
                    🔍 Buka PDF Ukuran Penuh di Tab Baru
                </a>
            </div>
        </div>
    @else
        <div class="attachment-preview-fallback">
            <div class="attachment-preview-fallback-icon">📄</div>
            <div>
                <h4 class="attachment-preview-fallback-title">Lampiran Berbentuk File .{{ strtoupper($ext) }}</h4>
                <p class="attachment-preview-fallback-desc">File ini tidak dapat ditampilkan langsung di preview browser.</p>
            </div>
            <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="attachment-preview-btn attachment-preview-btn-lg">
                Buka File di Tab Baru / Download
            </a>
            <div class="attachment-preview-footer">
                <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="attachment-preview-link">
                    🔍 Buka / Unduh File di Tab Baru
                </a>
            </div>
        </div>
    @endif
</div>
