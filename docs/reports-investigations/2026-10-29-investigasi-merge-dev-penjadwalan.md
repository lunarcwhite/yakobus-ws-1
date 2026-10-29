# Integrasi feat/penjadwalan ke dev

- Tanggal: 2026-10-29
- Pemicu: instruksi pengguna untuk checkout dev dan merge branch yang sedang aktif.
- Target sebelum merge: `dev` pada `f56e96a9`.
- Sumber: `feat/penjadwalan` pada `235d1329`.
- Status: selesai / terverifikasi; konflik terselesaikan dan seluruh regresi lulus.

## Ringkasan eksekutif

Working tree bersih sebelum checkout. Merge seluruh branch sumber dilakukan sesuai instruksi pengguna. Konflik ditemukan pada namespace cache `PenjadwalanProjectApiController` dan indeks laporan investigasi. Perubahan dari kedua branch dipertahankan.

## Entitas dan cakupan

API kalender, exporter/importer status warna, Monitoring Event, komponen riwayat output terhapus, dan evaluasi kuartal. Merge ini mengintegrasikan seluruh perubahan branch sumber, termasuk perubahan sebelum dua commit fitur warna/ekspor pada percakapan ini. Tidak ada database produksi yang diakses atau diubah dan tidak ada push remote.

## Kronologi dan audit trail

1. Verifikasi working tree bersih dan branch aktif `feat/penjadwalan`.
2. Checkout `dev`, lalu `git merge feat/penjadwalan`.
3. Selesaikan konflik controller dan indeks tanpa membuang perubahan dari salah satu sisi.
4. Jalankan test integrasi. Fixture lama untuk ACL/tanggal belum memiliki warna; sesuai aturan baru null tidak boleh diteruskan.
5. Isi warna merah pada dua pembangun fixture test ACL/tanggal, lalu ulangi seluruh test API kalender.

## Analisis akar konflik

- Kedua branch menaikkan namespace cache daftar project: dev menggunakan `pic_scope_v3_overlap`, branch sumber menggunakan `red_blue_v1`. Namespace hasil merge menyertakan keduanya untuk menghindari pemakaian hasil cache dari salah satu perilaku lama.
- Kedua branch menambah baris di bagian awal tabel indeks laporan. Semua baris dipertahankan dan separator header tabel tetap tersedia.
- Fixture test ACL/tanggal di dev dibuat tanpa `id_status_warna_kegiatan`. Menambahkan status merah pada fixture mempertahankan fokus pengujian akses/tanggal tanpa melonggarkan aturan aplikasi yang mengecualikan null. Test khusus null tetap dipertahankan.

## Solusi dan verifikasi

- Scope PIC, mode peran, peserta lintas unit, dan overlap tanggal dari dev tetap ada.
- Scope warna merah/biru, detail 404, cache aktivitas, serta ekspor/import status warna dari branch sumber tetap ada.
- Test API kalender: **25 lulus, 209 assertion** setelah penyesuaian fixture.
- Test terarah modul ekspor/import, Monitoring Event PIC, exporter, dashboard evaluasi kuartal, dan helper evaluasi pada eksekusi integrasi awal semuanya lulus; kegagalan saat itu terbatas pada fixture API null yang kemudian diperbaiki.
- Marker konflik telah diperiksa dan `git diff --check` lulus.
- Regresi penuh: **1.973 test lulus, 12.796 assertion, 0 failure, 0 error** (882,01 detik), dicatat pada `storage/framework/testing/merge-dev-penjadwalan-full-suite.log`.
