```blade
<x-filament-widgets::widget>
    <x-filament::section>
        {{-- Dropdown --}}
        <div style="margin-bottom: 16px;">
            {{ $this->form }}
        </div>

        @php
        $kelas = $this->kelas;
        @endphp

        <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
            {{-- Responsive simple: kalau mau 3 kolom di layar besar, bisa pakai media query (inline susah).
                 Untuk sekarang tetap 1 kolom; atau kamu bisa set grid-template-columns: repeat(3, 1fr) --}}
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px;">

                {{-- Kiri (Oranye) --}}
                <div style="overflow: hidden; border: 1px solid #e5e7eb; border-radius: 10px;">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr);">
                        <div style="grid-column: span 2; background: #000; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Keterangan
                        </div>

                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Jumlah JP per Minggu
                        </div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">
                            {{ $kelas?->jumlah_jp_per_minggu ?? '-' }}
                        </div>

                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Durasi per JP (Menit)
                        </div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">
                            {{ $kelas?->durasi_per_jp ?? '-' }}
                        </div>
                    </div>
                </div>

                {{-- Tengah (Biru) - placeholder dulu --}}
                <div style="overflow: hidden; border: 1px solid #e5e7eb; border-radius: 10px;">
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr);">
                        <div style="grid-column: span 2; background: #000; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Hasil Kalkulasi
                        </div>

                        <div style="background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Jumlah Hari Efektif
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ $this->kalkulasi['hari_efektif'] }}
                        </div>


                        <div style="background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Jumlah JP Efektif Sekolah
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($this->kalkulasi['jp_total_sekolah'], decimalSeparator: ',', thousandsSeparator: '.') }}
                        </div>

                        <div style="background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Jumlah JP Efektif Pembelajaran
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($this->kalkulasi['jp_total_pembelajaran'], decimalSeparator: ',', thousandsSeparator: '.') }}
                        </div>

                        <div style="background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Sisa JP Sekolah
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ \App\Utils\Formater\FilamentNumberFormatter::formatDecimal($this->kalkulasi['sisa_jp'], decimalSeparator: ',', thousandsSeparator: '.') }}
                        </div>
                    </div>
                </div>

                {{-- Kanan (Oranye jam) --}}
                <div style="overflow: hidden; border: 1px solid #e5e7eb; border-radius: 10px;">
                    <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr;">
                        <div style="grid-column: span 4; background: #000; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Keterangan
                        </div>

                        {{-- Header --}}
                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">Keterangan</div>
                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">Waktu Mulai</div>
                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">Waktu Selesai</div>
                        <div style="background: #f97316; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">Durasi</div>

                        {{-- Jam sekolah --}}
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">Jam sekolah</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $kelas?->jam_mulai_sekolah ?? '-' }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $kelas?->jam_selesai_sekolah ?? '-' }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $this->durasi['sekolah'] ?? '-' }}</div>

                        {{-- Jam efektif pembelajaran --}}
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">Jam efektif pembelajaran</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $kelas?->jam_efektif_mulai_pembelajaran ?? '-' }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $kelas?->jam_efektif_selesai_pembelajaran ?? '-' }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $this->durasi['pembelajaran'] ?? '-' }}</div>

                        {{-- Istirahat --}}
                        @forelse(($this->durasi['istirahat_rows'] ?? []) as $row)
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $row['label'] }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $row['mulai'] }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $row['selesai'] }}</div>
                        <div style="background: #ffedd5; padding: 8px 12px; font-size: 14px;">{{ $row['durasi'] }}</div>
                        @empty
                        <div style="grid-column: span 4; background: #ffedd5; padding: 8px 12px; font-size: 14px;">Tidak ada jam istirahat</div>
                        @endforelse

                        {{-- Hasil biru (durasi bersih) --}}
                        <div style="grid-column: span 3; background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Durasi sekolah per hari (menit)
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ $this->durasi['sekolah_bersih'] ?? '-' }}
                        </div>

                        <div style="grid-column: span 3; background: #2563eb; color: #fff; padding: 8px 12px; font-weight: 600; font-size: 14px;">
                            Durasi pembelajaran per hari (menit)
                        </div>
                        <div style="background: #eff6ff; padding: 8px 12px; font-size: 14px;">
                            {{ $this->durasi['pembelajaran_bersih'] ?? '-' }}
                        </div>
                    </div>
                </div>


            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>