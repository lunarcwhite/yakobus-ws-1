<div 
    x-data="{
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        
        init() {
            // Load dari localStorage saat pertama kali
            this.loadDraft();
            
            // Save setiap 2 detik sekali jika ada perubahan
            setInterval(() => {
                this.saveDraft();
            }, 10000);
            
            // Save sebelum user leave page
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
                    
                    // Set data ke Livewire
                    this.$wire.data = { ...this.$wire.data, ...data };
                    
                    // Trigger form fill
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
                    
                    // Tampilkan notifikasi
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
    {{-- Hidden element, hanya untuk JavaScript --}}
</div>