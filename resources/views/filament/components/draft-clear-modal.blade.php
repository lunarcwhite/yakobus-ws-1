<div 
    x-data="{ 
        showModal: false,
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        expiryKey: 'program_kerja_draft_expiry_{{ auth()->id() }}',
        
        clearDraft() {
            localStorage.removeItem(this.storageKey);
            localStorage.removeItem(this.expiryKey);
            
            this.showModal = false;
            
            // Dispatch event
            window.dispatchEvent(new CustomEvent('clear-draft'));
            
            console.log('✅ Draft cleared via modal');
            
            // Show success notification
            setTimeout(() => {
                new FilamentNotification()
                    .title('Draft Dihapus')
                    .body('Draft telah berhasil dihapus.')
                    .success()
                    .send();
            }, 300);
        }
    }"
    x-on:open-clear-draft-modal.window="showModal = true"
    x-show="showModal"
    x-cloak
    style="position: fixed; inset: 0; z-index: 99999; display: flex; align-items: center; justify-content: center;"
>
    <!-- Backdrop -->
    <div 
        @click="showModal = false"
        x-show="showModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="position: absolute; inset: 0; background: rgba(0, 0, 0, 0.5);"
    ></div>
    
    <!-- Modal -->
    <div 
        x-show="showModal"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform scale-95"
        x-transition:enter-end="opacity-100 transform scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform scale-100"
        x-transition:leave-end="opacity-0 transform scale-95"
        style="
            position: relative;
            background: white;
            border-radius: 16px;
            padding: 24px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        "
        @click.stop
    >
        <!-- Icon Warning -->
        <div style="display: flex; justify-content: center; margin-bottom: 16px;">
            <div style="
                background: #fef3c7;
                border-radius: 50%;
                width: 48px;
                height: 48px;
                display: flex;
                align-items: center;
                justify-content: center;
            ">
                <svg style="width: 24px; height: 24px; color: #f59e0b;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
        </div>
        
        <!-- Title -->
        <h3 style="
            font-size: 18px;
            font-weight: 600;
            text-align: center;
            color: #111827;
            margin-bottom: 8px;
        ">
            Hapus Draft?
        </h3>
        
        <!-- Description -->
        <p style="
            font-size: 14px;
            color: #6b7280;
            text-align: center;
            margin-bottom: 24px;
        ">
            Apakah Anda yakin ingin menghapus draft ini? Semua data yang belum disimpan akan hilang.
        </p>
        
        <!-- Buttons -->
        <div style="display: flex; gap: 12px;">
            <button 
                @click="showModal = false"
                type="button"
                style="
                    flex: 1;
                    padding: 10px 16px;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 500;
                    background: #f3f4f6;
                    color: #374151;
                    border: none;
                    cursor: pointer;
                    transition: background 0.2s;
                "
                onmouseover="this.style.background='#e5e7eb'"
                onmouseout="this.style.background='#f3f4f6'"
            >
                Batal
            </button>
            
            <button 
                @click="clearDraft()"
                type="button"
                style="
                    flex: 1;
                    padding: 10px 16px;
                    border-radius: 8px;
                    font-size: 14px;
                    font-weight: 500;
                    background: #ef4444;
                    color: white;
                    border: none;
                    cursor: pointer;
                    transition: background 0.2s;
                "
                onmouseover="this.style.background='#dc2626'"
                onmouseout="this.style.background='#ef4444'"
            >
                Ya, Hapus
            </button>
        </div>
    </div>
    
    <style>
        [x-cloak] { display: none !important; }
    </style>
</div>