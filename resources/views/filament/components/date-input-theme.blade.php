<style>
    /* Mode Terang (Default): Kalender native browser berlatar belakang terang */
    input[type="date"] {
        color-scheme: light;
    }

    /* Mode Gelap (Filament .dark): Kalender native browser otomatis mengikuti tema gelap aplikasi */
    .dark input[type="date"],
    html.dark input[type="date"] {
        color-scheme: dark;
    }

    /* Kursor pointer dan estetika indikator picker */
    input[type="date"]::-webkit-calendar-picker-indicator {
        cursor: pointer;
        opacity: 0.8;
        transition: opacity 0.2s ease;
    }

    input[type="date"]::-webkit-calendar-picker-indicator:hover {
        opacity: 1;
    }
</style>
