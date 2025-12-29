<div 
    x-data="{
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        expiryKey: 'program_kerja_draft_expiry_{{ auth()->id() }}',
        expiryDays: 7, // Draft akan expire dalam 7 hari
        hasDraft: false,
        
        init() {
            // Cek apakah draft sudah expired
            this.checkExpiry();
            
            this.hasDraft = localStorage.getItem(this.storageKey) !== null;
            
            if (this.hasDraft) {
                setTimeout(() => {
                    new FilamentNotification()
                        .title('Draft Ditemukan')
                        .body('Anda memiliki draft yang belum selesai. Data telah dipulihkan.')
                        .success()
                        .send();
                }, 500);
            }
            
            this.loadDraft();
            
            setInterval(() => {
                this.saveDraft();
            }, 10000);
            
            window.addEventListener('beforeunload', () => {
                this.saveDraft();
            });
        },
        
        checkExpiry() {
            const expiry = localStorage.getItem(this.expiryKey);
            if (expiry) {
                const expiryDate = new Date(parseInt(expiry));
                const now = new Date();
                
                if (now > expiryDate) {
                    // Draft sudah expired, hapus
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
                    
                    this.$wire.data = { ...this.$wire.data, ...data };
                    this.$wire.$refresh();
                    
                    console.log('Draft loaded successfully');
                } catch (e) {
                    console.error('Error loading draft:', e);
                }
            }
        },
        
        saveDraft() {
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
                }
            }
        },
        
        clearDraft() {
            localStorage.removeItem(this.storageKey);
            localStorage.removeItem(this.expiryKey);
            this.hasDraft = false;
            console.log('Draft cleared');
        }
    }"
    x-on:clear-draft.window="clearDraft()"
>
</div>