@if($url)
    <div class="space-y-3">
        <div
            style="position: relative; width: 100%; min-height: 60vh; border-radius: 8px; overflow: hidden; border: 1px solid #e5e7eb; background-color: #f9fafb; display: flex; align-items: center; justify-content: center;">
            @if($isImage)
                <img src="{{ $url }}" style="max-width: 100%; max-height: 80vh; object-fit: contain;"
                    alt="Invoice Pembayaran" />
            @else
                <iframe src="{{ $url }}#toolbar=0"
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 80vh; border: none;" frameborder="0"
                    allowfullscreen></iframe>
            @endif
        </div>
    </div>
@endif