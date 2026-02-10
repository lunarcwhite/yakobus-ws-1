@php
$draftConfig = $this->getDraftConfig();
@endphp

<div x-data="{
    // --- Data Logic (Auto-Save) ---
   prefix: '{{ $draftConfig['prefix'] }}',
    expirySuffix: '{{ $draftConfig['expirySuffix'] }}',

    storageKey: null,
    expiryKey: null,

    expiryDays: 7,
    saveInterval: null,
    isSubmitting: false,

    showNotif: false,
    lastSaved: null,

    init() {
        // FULL URL termasuk query string
        var fullUrl = window.location.href || '';

        var urlKey = fullUrl
            .toLowerCase()
            .replace(/^https?:\/\//, '')
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');

        this.storageKey = this.prefix + '_' + urlKey;
        this.expiryKey  = this.storageKey + this.expirySuffix;

        this.checkExpiry();
        this.loadDraft();

        this.saveInterval = setInterval(() => {
            if (!this.isSubmitting) this.saveDraft();
        }, 7000);

        window.addEventListener('beforeunload', () => {
            if (!this.isSubmitting) this.saveDraft();
        });

        this.watchFormSubmit();
    },

    watchFormSubmit() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('button[type=\'submit\']');
            if (btn) {
                this.isSubmitting = true;
                clearInterval(this.saveInterval);
                setTimeout(() => this.clearDraft(), 1000);
            }
        });

        this.$wire.$on('record-created', () => {
            this.isSubmitting = true;
            clearInterval(this.saveInterval);
            this.clearDraft();
        });
    },

    checkExpiry() {
        const expiry = localStorage.getItem(this.expiryKey);
        if (expiry && new Date() > new Date(parseInt(expiry))) {
            this.clearDraft();
        }
    },

    loadDraft() {
        const saved = localStorage.getItem(this.storageKey);
        if (saved) {
            try {
                this.$wire.data = { ...this.$wire.data, ...JSON.parse(saved) };
                this.$wire.$refresh();

                new FilamentNotification()
                    .title('Draft Dipulihkan')
                    .success()
                    .send();
            } catch (e) { this.clearDraft(); }
        }
    },

    saveDraft() {
        if (this.isSubmitting || !this.$wire.data || Object.keys(this.$wire.data).length === 0) return;

        try {
            localStorage.setItem(this.storageKey, JSON.stringify(this.$wire.data));

            // Set Expiry
            const exp = new Date();
            exp.setDate(exp.getDate() + this.expiryDays);
            localStorage.setItem(this.expiryKey, exp.getTime().toString());

            // Trigger Notification UI
            this.showNotification();
            this.$dispatch('draft-saved');
        } catch (e) { console.error('Save failed', e); }
    },

    showNotification() {
        this.showNotif = true;
        this.lastSaved = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        setTimeout(() => { this.showNotif = false; }, 3000);
    },

    clearDraft() {
        this.isSubmitting = true;
        clearInterval(this.saveInterval);
        localStorage.removeItem(this.storageKey);
        localStorage.removeItem(this.expiryKey);
        this.showNotif = false;
        this.$dispatch('draft-cleared');
    }
}" x-on:clear-draft.window="clearDraft()">

    <div style="position: fixed; bottom: 24px; left: 24px; z-index: 99999; pointer-events: none;">
        <div x-show="showNotif" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 transform translate-y-4"
            x-transition:enter-end="opacity-100 transform translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            style="background: #10b981; color: white; padding: 12px 20px; border-radius: 16px; display: flex; align-items: center; gap: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3); pointer-events: auto; border: 1px solid #059669;">
            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <div style="font-family: sans-serif; font-size: 14px;">
                <div style="font-weight: 600;">Draft Tersimpan</div>
                <div style="opacity: 0.8; font-size: 11px;">Pukul <span x-text="lastSaved"></span></div>
            </div>
        </div>
    </div>
</div>