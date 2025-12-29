<div 
    x-data="{
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        expiryKey: 'program_kerja_draft_expiry_{{ auth()->id() }}',
        expiryDays: 7,
        hasDraft: false,
        saveInterval: null,
        
        init() {
            // Cek apakah draft sudah expired
            this.checkExpiry();
            
            // Cek apakah ada draft tersimpan
            this.hasDraft = localStorage.getItem(this.storageKey) !== null;
            
            // Tampilkan notifikasi jika ada draft
            if (this.hasDraft) {
                setTimeout(() => {
                    new FilamentNotification()
                        .title('Draft Ditemukan')
                        .body('Anda memiliki draft yang belum selesai. Data telah dipulihkan.')
                        .success()
                        .send();
                }, 500);
            }
            
            // Load draft
            this.loadDraft();
            
            // Auto-save setiap 2 detik
            this.saveInterval = setInterval(() => {
                this.saveDraft();
            }, 20000);
            
            // Save sebelum user meninggalkan halaman
            window.addEventListener('beforeunload', () => {
                this.saveDraft();
            });
            
            // Cleanup interval saat component destroy
            this.$watch('$wire.__instance.fingerprint', () => {
                if (this.saveInterval) {
                    clearInterval(this.saveInterval);
                }
            });
        },
        
        checkExpiry() {
            const expiry = localStorage.getItem(this.expiryKey);
            if (expiry) {
                const expiryDate = new Date(parseInt(expiry));
                const now = new Date();
                
                if (now > expiryDate) {
                    localStorage.removeItem(this.storageKey);
                    localStorage.removeItem(this.expiryKey);
                    console.log('Draft expired and removed');
                }
            }
        },
        
        loadDraft() {
            const saved = localStorage.getItem(this.storageKey);
            if (saved) {
                try {
                    const data = JSON.parse(saved);
                    console.log('Loading draft:', data);
                    
                    // Merge dengan data yang ada (jika ada)
                    this.$wire.data = { ...this.$wire.data, ...data };
                    this.$wire.$refresh();
                    
                    console.log('Draft loaded successfully');
                } catch (e) {
                    console.error('Error loading draft:', e);
                    // Jika error, hapus draft yang corrupt
                    localStorage.removeItem(this.storageKey);
                    localStorage.removeItem(this.expiryKey);
                }
            }
        },
        
        saveDraft() {
            // Hanya save jika ada data
            if (this.$wire.data && Object.keys(this.$wire.data).length > 0) {
                try {
                    localStorage.setItem(this.storageKey, JSON.stringify(this.$wire.data));
                    
                    // Set expiry time
                    const expiryDate = new Date();
                    expiryDate.setDate(expiryDate.getDate() + this.expiryDays);
                    localStorage.setItem(this.expiryKey, expiryDate.getTime().toString());
                    
                    console.log('Draft saved:', this.$wire.data);
                    this.$dispatch('draft-saved');
                } catch (e) {
                    console.error('Error saving draft:', e);
                    
                    // Jika localStorage penuh, coba hapus draft lama
                    if (e.name === 'QuotaExceededError') {
                        this.clearDraft();
                        console.log('LocalStorage full, draft cleared');
                    }
                }
            }
        },
        
        clearDraft() {
            localStorage.removeItem(this.storageKey);
            localStorage.removeItem(this.expiryKey);
            this.hasDraft = false;
            console.log('Draft cleared from localStorage');
            
            // Dispatch event untuk update UI
            this.$dispatch('draft-cleared');
        }
    }"
    {{-- Listen ke event dari Livewire --}}
>
</div>