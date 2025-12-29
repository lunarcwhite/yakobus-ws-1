<div 
    x-data="{ 
        show: false,
        lastSaved: null,
        countdown: 5, // countdown untuk auto-save berikutnya
        countdownInterval: null,
        
        init() {
            // Start countdown
            this.startCountdown();
        },
        
        startCountdown() {
            this.countdown = 5;
            
            if (this.countdownInterval) {
                clearInterval(this.countdownInterval);
            }
            
            this.countdownInterval = setInterval(() => {
                this.countdown--;
                
                if (this.countdown <= 0) {
                    this.countdown = 5;
                }
            }, 1000);
        },
        
        showNotification() {
            this.show = true;
            this.lastSaved = new Date().toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            
            // Reset countdown
            this.startCountdown();
            
            // Hide setelah 3 detik
            setTimeout(() => { 
                this.show = false;
            }, 3000);
        },
        
        cleanup() {
            if (this.countdownInterval) {
                clearInterval(this.countdownInterval);
            }
        }
    }"
    x-on:draft-saved.window="showNotification()"
    x-on:draft-cleared.window="cleanup()"
    style="position: fixed; bottom: 24px; left: 24px; z-index: 99999; pointer-events: none;"
>
    <!-- Notifikasi Draft Tersimpan -->
    <div 
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform translate-y-4"
        x-transition:enter-end="opacity-100 transform translate-y-0"
        style="
            background: #10b981; 
            color: white; 
            padding: 12px 20px; 
            border-radius: 16px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            pointer-events: auto;
            border: 1px solid #059669;
            min-width: 220px;
        "
    >
        <div style="display: flex; align-items: center; justify-content: center;">
            <!-- Checkmark Icon -->
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>

        <div style="font-family: system-ui, -apple-system, sans-serif; font-size: 14px;">
            <span style="font-weight: 600;">Draft tersimpan</span>
            <span style="opacity: 0.9; margin-left: 4px;" x-text="lastSaved"></span>
        </div>
    </div>
</style>
</div>