# Implementasi status minggu berdasarkan event pengganggu merah

- Tanggal: 2026-10-29
- Pemicu: pengguna menyetujui tindak lanjut [laporan aturan status minggu](2026-10-29-investigasi-rule-warna-minggu-status.md).
- Status: selesai / terverifikasi; test terarah dan regresi penuh lulus.
- Modul: JpCalculator, API status minggu, monitoring JP mingguan dan tooltip.

## Ringkasan eksekutif

Hanya event MERAH - Blocking dari priority 2/3/4 yang sekarang dapat menambah demand mingguan atau menghasilkan flag gangguan pembelajaran. Supply/baseline priority 1 tetap memakai rumus semula. Formula akhir oranye/hijau dan kontrak payload API tidak berubah.

## Entitas dan verifikasi schema

Perubahan query memakai FK status kegiatan `id_status_warna_kegiatan`, kolom master `status`, aktivitas `is_active`, relasi sasaran peserta `id_tgl_event`/`id_jenjang`, FK pengecualian `id_tanggal_pelaksanaan_kegiatan`, dan jalur kategori program `id_kategori_outcome` → `id_pj_categories` → `priority`.

Nama kolom/divergensi FK diperiksa melalui migration pembentukan dan migration lanjutannya, termasuk migration FK status Oktober 2026, kategori Januari/Februari 2026, pergantian sasaran peserta ke kegiatan Februari 2026, serta perubahan pengecualian ke kegiatan/custom JP Juni 2026. Fixture test memakai migration produksi, bukan kolom buatan.

## Kronologi dan audit trail

Baseline sebelum perubahan: 7 test terkait lulus dengan 27 assertion. Tidak ada akses/mutasi database produksi atau log aktivitas produksi. Data pengujian dibuat pada SQLite in-memory dengan waktu tetap 19 Oktober 2026; state waktu dan unguard dikembalikan setelah test.

## Akar masalah dan solusi

1. Dua jalur independen menentukan oranye: demand berlebih dan flag gangguan. Pembatasan warna diterapkan pada keduanya, bukan hanya pada flag.
2. Filter terpadu merah/aktif/jenjang/pengecualian dipakai pada `whereHas` dan eager loading. Skenario kegiatan saudara salah jenjang/warna diuji agar tidak ikut dinilai.
3. Tooltip sekarang berisi nama kegiatan merah yang benar-benar beririsan. Sebelumnya detail membaca atribut `nama_kegiatan` dari program kerja; sumber nama diperbaiki ke kegiatan yang sedang dievaluasi.
4. Cache demand, flag, dan detail memakai namespace baru serta versi project. Test import null → merah → biru membuktikan hasil berubah walaupun versi cache organisasi tetap sama.
5. Perubahan terpusat di JpCalculator diteruskan ke API status minggu dan closure widget. Tidak ada perubahan rumus supply, hitungan tahunan/bulanan, PDF/Excel, atau algoritma batas minggu/ekspansi jadwal.

## Hasil verifikasi

```text
php artisan test tests/Feature/Api/MingguStatusRedEventsTest.php tests/Unit/JpCalculatorTest.php tests/Feature/Scorecard/PenjadwalanScorecardDashboardTest.php --compact
19 passed (113 assertions)
```

Pengujian mencakup data database nyata untuk semua warna/null, baseline biru, prioritas pengganggu 2/3/4, peserta, waktu/jam batas, sesi nonaktif, pengecualian, cache setelah import, endpoint API dengan autentikasi, serta closure state/tooltip widget tanpa mock JpCalculator.

`php -l app/Utils/Penjadwalan/JpCalculator.php` dan pemeriksaan whitespace lulus. Regresi penuh: **2.009 test lulus, 13.031 assertion, 0 failure, 0 error** (920,19 detik), dengan log `storage/framework/testing/minggu-status-red-full-suite.log`. Spesifikasi OpenAPI berhasil diparse melalui Symfony YAML sebagai OpenAPI 3.0.3 dan tautan dokumentasi lokal valid.

Dokumentasi bisnis: [Status minggu pembelajaran](../alur-phase/alur_status_minggu_pembelajaran.md). Tidak ada perubahan stylesheet atau presentasi layout; verifikasi widget dalam sesi ini melalui evaluasi closure asli, bukan pemeriksaan browser interaktif.
