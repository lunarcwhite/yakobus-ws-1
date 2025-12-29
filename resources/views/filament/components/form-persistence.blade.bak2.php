<div 
    x-data="{
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        hasDraft: false,
        
        init() {
            // Cek apakah ada draft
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
            
            this.loadDraft();
            
            setInterval(() => {
                this.saveDraft();
            }, 2000);
            
            window.addEventListener('beforeunload', () => {
                this.saveDraft();
            });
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
                    console.log('Draft saved:', this.$wire.data);
                    this.$dispatch('draft-saved');
                } catch (e) {
                    console.error('Error saving draft:', e);
                }
            }
        },
        
        clearDraft() {
            localStorage.removeItem(this.storageKey);
            console.log('Draft cleared');
        }
    }"
    x-on:draft-saved.window="
        $dispatch('notify', {
            message: 'Draft tersimpan otomatis',
            type: 'success'
        })
    "
>
</div>