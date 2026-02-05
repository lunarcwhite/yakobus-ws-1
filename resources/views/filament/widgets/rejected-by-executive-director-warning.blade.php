<x-filament::widget>
    {{-- Main Container --}}
    <div style="
        position: relative;
        background-color: #fef2f2; 
        border: 1px solid #fecaca; 
        border-left: 6px solid #dc2626; 
        border-radius: 8px; 
        padding: 24px; 
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        display: flex;
        align-items: flex-start;
        gap: 20px;
    ">
        {{-- Icon Wrapper --}}
        <div style="
            flex-shrink: 0;
            background-color: #fee2e2; 
            color: #b91c1c; 
            width: 50px; 
            height: 50px; 
            border-radius: 9999px; 
            display: flex; 
            align-items: center; 
            justify-content: center;
        ">
            {{-- Warning Icon --}}
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 28px; height: 28px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
        </div>

        {{-- Text Content --}}
        <div style="flex: 1;">
            <h2 style="
                font-size: 20px; 
                font-weight: 700; 
                color: #7f1d1d; 
                margin-bottom: 8px; 
                line-height: 1.2;
            ">
                !! Peringatan Penting: Project Direject !!
            </h2>

            <p style="
                font-size: 15px; 
                color: #991b1b; 
                margin-bottom: 20px; 
                line-height: 1.5;
            ">
                Terdapat <strong style="font-weight: 800; font-size: 16px;">{{ $count }}</strong> program kerja yang telah direject oleh Executive Director. Mohon segera periksa dan lakukan revisi.
            </p>

            <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                {{ $this->openNotesAction() }}

                <a href="{{ \App\Filament\Resources\ProgramKerjas\ProgramKerjaResource::getUrl('index') }}" style="
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    background-color: #ec942c;
                    color: white;
                    padding: 8px 16px;
                    border-radius: 6px;
                    font-weight: 600;
                    font-size: 14px;
                    text-decoration: none;
                    transition: background-color 0.2s;
                    border: none;
                    cursor: pointer;
                " onmouseover="this.style.backgroundColor='#b91c1c'" onmouseout="this.style.backgroundColor='#dc2626'">
                    <span>Lihat Daftar Program Kerja</span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 16px; height: 16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament::widget>
