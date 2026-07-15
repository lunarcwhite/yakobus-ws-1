<div>
    <div x-data="{
        formattedTime: '{{ $text }}',
        updateTime() {
            const now = new Date();
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            
            const dayName = days[now.getDay()];
            const date = String(now.getDate()).padStart(2, '0');
            const monthName = months[now.getMonth()];
            const year = now.getFullYear();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            this.formattedTime = `${dayName}, ${date} ${monthName} ${year}, ${hours}:${minutes}`;
        }
    }"
    x-init="
        updateTime();
        setInterval(() => { updateTime() }, 1000);
    " class="px-4">
        <span class="">
            <span x-text="formattedTime"></span>
        </span>
    </div>
</div>
