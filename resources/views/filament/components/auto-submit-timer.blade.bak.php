<div 
    x-data="{
        secondsLeft: 30,
        timer: null,
        isSubmitting: false,
        init() { this.startTimer() },
        startTimer() {
            this.secondsLeft = 30;
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (!this.isSubmitting) {
                    this.secondsLeft--;
                    if (this.secondsLeft <= 0) {
                        clearInterval(this.timer);
                        this.submitForm();
                    }
                }
            }, 1000);
        },
        resetTimer() {
            if (!this.isSubmitting && this.secondsLeft > 0) {
                this.startTimer();
            }
        },
        async submitForm() {
            this.isSubmitting = true;
            try {
                // Memanggil fungsi create resmi Filament
                await this.$wire.create();
            } catch (error) {
                this.isSubmitting = false;
                console.error('Auto-submit failed:', error);
            }
        }
    }"
    @mousemove.window="resetTimer()"
    @keydown.window="resetTimer()"
    style="position: fixed; bottom: 20px; right: 20px; z-index: 99999; pointer-events: none;"
>
    <div style="
        background: #1f2937; 
        color: white; 
        padding: 8px 16px; 
        border-radius: 50px; 
        display: flex; 
        align-items: center; 
        gap: 10px; 
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
        pointer-events: auto;
        min-width: 180px;
        border: 2px solid #4b5563;
    ">
        <div style="width: 10px; height: 10px; background: #f97316; border-radius: 50%;" 
             :class="isSubmitting ? 'animate-spin' : ''">
        </div>

        <div style="font-family: sans-serif; font-size: 13px; font-weight: 600;">
            <template x-if="!isSubmitting">
                <span>Auto-save: <span x-text="secondsLeft" style="color: #fbbf24;"></span>s</span>
            </template>
            <template x-if="isSubmitting">
                <span>Menyimpan...</span>
            </template>
        </div>
    </div>
</div>