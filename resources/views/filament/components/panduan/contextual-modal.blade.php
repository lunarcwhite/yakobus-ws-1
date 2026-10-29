<div class="contextual-panduan-modal">
    <style>
        .contextual-panduan-modal {
            --cpm-bg: #f8fafc; --cpm-text: #1e293b; --cpm-muted: #475569;
            --cpm-border: #cbd5e1; --cpm-link: #1d4ed8;
            color: var(--cpm-text); display: flex; flex-direction: column;
            gap: 16px; font-size: 14px; line-height: 1.75; overflow-wrap: anywhere;
        }
        .dark .contextual-panduan-modal {
            --cpm-bg: #18181b; --cpm-text: #f1f5f9; --cpm-muted: #cbd5e1;
            --cpm-border: #475569; --cpm-link: #93c5fd;
        }
        .contextual-panduan-modal h1 { display: none; }
        .contextual-panduan-modal h2 { font-size: 17px; font-weight: 700; margin: 24px 0 10px; }
        .contextual-panduan-modal h3 { font-weight: 700; margin: 16px 0 8px; }
        .contextual-panduan-modal p { margin: 10px 0; }
        .contextual-panduan-modal ol { list-style: decimal; padding-left: 24px; }
        .contextual-panduan-modal ul { list-style: disc; padding-left: 24px; }
        .contextual-panduan-modal li { margin: 8px 0; }
        .contextual-panduan-modal a { color: var(--cpm-link); text-decoration: underline; }
        .contextual-panduan-modal a:focus-visible { outline: 2px solid var(--cpm-link); outline-offset: 3px; }
        .contextual-panduan-modal .cpm-footer {
            background: var(--cpm-bg); border: 1px solid var(--cpm-border);
            padding: 16px; border-radius: 10px; color: var(--cpm-muted);
        }
        .contextual-panduan-modal .cpm-metadata { font-size: 13px; color: var(--cpm-muted); }
        .contextual-panduan-modal .panduan-role-guidance { margin-bottom: 0; }
        .contextual-panduan-modal .panduan-role-guidance h2 { margin-top: 0; }
    </style>

    @include('filament.components.panduan.role-guidance', ['guidance' => $guidance])

    @if(($topic['audience'] ?? null) === 'operasional')
        <div class="cpm-body">{!! $article['html'] !!}</div>
        <p class="cpm-metadata">Ditinjau {{ $topic['verified_at'] }} · {{ $topic['owner'] }}</p>
    @elseif(!empty($topic['quick_takeaways']))
        <div>
            <h2>Aturan utama dan tahapan alur</h2>
            <ul>
                @foreach($topic['quick_takeaways'] as $point)
                    <li>{{ $point }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="cpm-footer">
        <p>Anda dapat menutup panduan untuk melanjutkan pekerjaan di halaman ini.</p>
        <a href="{{ \App\Filament\Pages\Panduan\PanduanSistem::getUrl(['topic' => $topicKey], panel: 'admin') }}"
           target="_blank" rel="noopener">Buka di Pusat Panduan (tab baru)</a>
    </div>
</div>
