<div 
    x-data="{ 
        hasDraft: false,
        lastSaved: null,
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        expiryKey: 'program_kerja_draft_expiry_{{ auth()->id() }}',
        
        init() {
            this.checkDraft();
            this.loadLastSaved();
        },
        
        checkDraft() {
            this.hasDraft = localStorage.getItem(this.storageKey) !== null;
        },
        
        loadLastSaved() {
            const expiry = localStorage.getItem(this.expiryKey);
            if (expiry) {
                const savedDate = new Date(parseInt(expiry) - (7 * 24 * 60 * 60 * 1000));
                this.lastSaved = savedDate.toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        },
        
        updateDraft() {
            this.checkDraft();
            this.loadLastSaved();
        }
    }"
    x-on:draft-saved.window="updateDraft()"
    x-on:draft-cleared.window="hasDraft = false; lastSaved = null"
    x-show="hasDraft"
    x-transition
    style="position: fixed; top: 24px; right: 24px; z-index: 9999; pointer-events: none;"
>
    <!-- Status Card Draft -->
    <div 
        style="
            background: #fbbf24; 
            color: #78350f; 
            padding: 12px 20px; 
            border-radius: 16px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            pointer-events: auto;
            border: 1px solid #f59e0b;
            min-width: 280px;
        "
    >
        <div style="display: flex; align-items: center; justify-content: center;">
            <!-- Warning Icon -->
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>

        <div style="font-family: system-ui, -apple-system, sans-serif; font-size: 14px; flex: 1;">
            <div style="font-weight: 600;">Draft tersedia</div>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 2px;" x-show="lastSaved">
                <span x-text="'Terakhir: ' + lastSaved"></span>
            </div>
        </div>
        
        <!-- Tombol Hapus -->
        {{-- <button 
            @click="$dispatch('open-clear-draft-modal')"
            type="button"
            style="
                display: flex;
                align-items: center;
                justify-content: center;
                color: #78350f;
                opacity: 0.8;
                transition: opacity 0.2s;
                cursor: pointer;
                background: none;
                border: none;
                padding: 0;
            "
            onmouseover="this.style.opacity='1'"
            onmouseout="this.style.opacity='0.8'"
            title="Hapus Draft"
        >
            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
            </svg>
        </button> --}}
    </div>
</div>