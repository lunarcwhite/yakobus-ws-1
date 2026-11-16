<x-filament-panels::page>
    <style>
        .event-submission-errors {
            --event-error-bg: #fff1f2;
            --event-error-text: #9f1239;
            --event-error-border: #fda4af;
            margin-top: 1.5rem;
            padding: 1rem;
            border: 1px solid var(--event-error-border);
            border-radius: 0.75rem;
            background: var(--event-error-bg);
            color: var(--event-error-text);
        }
        .dark .event-submission-errors {
            --event-error-bg: #3b1320;
            --event-error-text: #fecdd3;
            --event-error-border: #9f1239;
        }
        .event-submission-errors ul { margin: 0.5rem 0 0; padding-left: 1.25rem; list-style: disc; }
    </style>
    <form wire:submit="save">
        {{ $this->form }}
        @if ($errors->any())
            <div class="event-submission-errors" role="alert">
                <strong>Pengajuan belum tersimpan</strong>
                <p>Periksa bagian berikut. Isian Anda tetap tersedia.</p>
                <ul>
                    @foreach (array_unique($errors->all()) as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div style="margin-top: 1.5rem; display: flex; flex-wrap: wrap; gap: 0.75rem;">
            @foreach ($this->getFormActions() as $action)
                {{ $action }}
            @endforeach
        </div>
    </form>
</x-filament-panels::page>
