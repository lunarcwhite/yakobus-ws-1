@php
    $fileUrl = $url ?? ($attachment ? \Illuminate\Support\Facades\Storage::disk('public')->url($attachment) : null);
    $path = parse_url($fileUrl, PHP_URL_PATH) ?? $fileUrl;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
@endphp

@if (in_array($ext, $imageExtensions))
    <div class="flex flex-col items-center justify-center p-2 space-y-3">
        <img src="{{ $fileUrl }}" alt="{{ $title ?? 'Preview' }}" class="max-w-full max-h-[75vh] object-contain rounded-lg shadow-md" />
        <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs text-primary-600 hover:underline flex items-center gap-1 mt-2">
            🔍 Buka Gambar Ukuran Penuh di Tab Baru
        </a>
    </div>
@elseif ($ext === 'pdf' || empty($ext))
    <div class="flex flex-col items-center space-y-3 p-2">
        @if(isset($title))
            <div class="w-full flex justify-between items-center bg-gray-50 dark:bg-gray-800 p-2 px-4 rounded-lg text-sm mb-1">
                <span class="font-medium text-gray-700 dark:text-gray-300">Dokumen PDF</span>
                <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-3 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-xs font-medium rounded transition-colors">
                    Buka di Tab Baru / Download PDF
                </a>
            </div>
        @endif
        <div style="position: relative; width: 100%; height: 75vh; border-radius: 8px; overflow: hidden; border: 1px solid #e5e7eb; background-color: #f9fafb;">
            <iframe src="{{ $fileUrl }}#toolbar=0" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;" frameborder="0" allowfullscreen></iframe>
        </div>
    </div>
@else
    <div class="text-center p-8 space-y-4">
        <div class="text-4xl">📄</div>
        <div>
            <h4 class="text-base font-semibold text-gray-800 dark:text-gray-200">Lampiran Berbentuk File .{{ $ext }}</h4>
            <p class="text-xs text-gray-500 mt-1">File ini tidak dapat ditampilkan langsung di preview browser.</p>
        </div>
        <a href="{{ $fileUrl }}" target="_blank" download rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white text-sm font-medium rounded-lg transition-colors shadow">
            Download / Buka File
        </a>
    </div>
@endif