<div
    x-data="{
        storageKey: 'program_kerja_draft_{{ auth()->id() }}',
        expiryKey: 'program_kerja_draft_expiry_{{ auth()->id() }}',
        expiryDays: 7,
        hasDraft: false,
        saveInterval: null,
        isSubmitting: false, // Flag untuk tracking submit status
        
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
            
            // Auto-save setiap 20 detik (hanya jika tidak sedang submit)
            this.saveInterval = setInterval(() => {
                if (!this.isSubmitting) {
                    this.saveDraft();
                }
            }, 20000);
            
            // Save sebelum user meninggalkan halaman (kecuali sedang submit)
            window.addEventListener('beforeunload', (e) => {
                if (!this.isSubmitting) {
                    this.saveDraft();
                }
            });
            
            // Watch untuk form submission
            this.watchFormSubmit();
            
            // Cleanup interval saat component destroy
            this.$watch('$wire.__instance.fingerprint', () => {
                if (this.saveInterval) {
                    clearInterval(this.saveInterval);
                }
            });
        },
        
        watchFormSubmit() {
            // Listen untuk button submit diklik
            document.addEventListener('click', (e) => {
                const submitButton = e.target.closest('button[type=\submit\]');
                if (submitButton) {
                    console.log('🚀 Form submit detected, stopping auto-save...');
                    this.isSubmitting = true;
                    
                    // Stop auto-save interval
                    if (this.saveInterval) {
                        clearInterval(this.saveInterval);
                        console.log('⏹️ Auto-save stopped');
                    }
                    
                    // Clear draft setelah delay singkat (untuk memastikan form submit selesai)
                    setTimeout(() => {
                        this.clearDraft();
                        console.log('✅ Draft cleared after form submit');
                    }, 1000);
                }
            });
            
            // Backup: Listen ke Livewire hook
            this.$wire.$on('record-created', () => {
                console.log('📝 Record created, clearing draft...');
                this.isSubmitting = true;
                
                if (this.saveInterval) {
                    clearInterval(this.saveInterval);
                }
                
                this.clearDraft();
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
            // JANGAN save jika sedang submit
            if (this.isSubmitting) {
                console.log('⏭️ Skipping save - form is being submitted');
                return;
            }
            
            // Hanya save jika ada data
            if (this.$wire.data && Object.keys(this.$wire.data).length > 0) {
                try {
                    localStorage.setItem(this.storageKey, JSON.stringify(this.$wire.data));
                    
                    // Set expiry time
                    const expiryDate = new Date();
                    expiryDate.setDate(expiryDate.getDate() + this.expiryDays);
                    localStorage.setItem(this.expiryKey, expiryDate.getTime().toString());
                    
                    console.log('💾 Draft saved:', this.$wire.data);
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
            // Set flag submit dulu
            this.isSubmitting = true;
            
            // Stop interval jika masih berjalan
            if (this.saveInterval) {
                clearInterval(this.saveInterval);
                this.saveInterval = null;
            }
            
            // Hapus dari localStorage
            localStorage.removeItem(this.storageKey);
            localStorage.removeItem(this.expiryKey);
            this.hasDraft = false;
            
            console.log('🗑️ Draft cleared from localStorage');
            console.log('Auto-save permanently stopped');
            
            // Dispatch event untuk update UI
            this.$dispatch('draft-cleared');
        }
    }"
    {{-- Listen ke event clear-draft dari luar --}}
    x-on:clear-draft.window="clearDraft()">
</div>