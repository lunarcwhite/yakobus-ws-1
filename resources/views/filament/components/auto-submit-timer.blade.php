<div 
    x-data="{
        idleThreshold: 20, // Waktu tunggu sebelum muncul (detik)
        countdownStart: 30, // Durasi countdown setelah muncul (detik)
        secondsIdle: 0,
        secondsLeft: 30,
        timer: null,
        showTimer: false,
        isSubmitting: false,

        init() { this.startMonitoring() },

        startMonitoring() {
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (!this.isSubmitting) {
                    this.secondsIdle++;

                    // Jika sudah melewati ambang batas idle, mulai tampilkan countdown
                    if (this.secondsIdle >= this.idleThreshold) {
                        this.showTimer = true;
                        this.secondsLeft = this.countdownStart - (this.secondsIdle - this.idleThreshold);
                    }

                    // Jika waktu habis
                    if (this.secondsLeft <= 0) {
                        clearInterval(this.timer);
                        this.submitForm();
                    }
                }
            }, 1000);
        },

        resetEverything() {
            if (!this.isSubmitting) {
                this.secondsIdle = 0;
                this.secondsLeft = this.countdownStart;
                this.showTimer = false;
                // Tidak perlu restart interval, biarkan berjalan di background
            }
        },

        async submitForm() {
            this.isSubmitting = true;
            try {
                await this.$wire.create();
            } catch (error) {
                this.isSubmitting = false;
                this.resetEverything();
            }
        }
    }"
    @mousemove.window="resetEverything()"
    @keydown.window="resetEverything()"
    @click.window="resetEverything()"
    style="position: fixed; bottom: 24px; right: 24px; z-index: 99999; pointer-events: none;"
>
    <div 
        x-show="showTimer || isSubmitting"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform translate-y-4"
        x-transition:enter-end="opacity-100 transform translate-y-0"
        style="
            background: #111827; 
            color: white; 
            padding: 12px 20px; 
            border-radius: 16px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            pointer-events: auto;
            border: 1px solid #374151;
            min-width: 220px;
        "
    >
        <div style="display: flex; align-items: center; justify-content: center;">
            <template x-if="!isSubmitting">
                <div style="width: 12px; height: 12px; background: #ef4444; border-radius: 50%; animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;"></div>
            </template>
            <template x-if="isSubmitting">
                <svg style="animation: spin 1s linear infinite; width: 16px; height: 16px;" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                    <path style="opacity: 0.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </template>
        </div>

        <div style="font-family: system-ui, -apple-system, sans-serif; font-size: 14px;">
            <template x-if="!isSubmitting">
                <span>Sesi idle. Simpan dlm <span x-text="secondsLeft" style="color: #fbbf24; font-weight: 800;"></span>s</span>
            </template>
            <template x-if="isSubmitting">
                <span style="font-weight: 600;">Menyimpan data...</span>
            </template>
        </div>
    </div>

    <style>
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .5; }
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</div>