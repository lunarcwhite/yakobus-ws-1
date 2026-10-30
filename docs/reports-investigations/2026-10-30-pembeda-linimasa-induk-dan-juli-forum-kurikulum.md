# Perbedaan gambar linimasa induk dan frekuensi Juli

- Tanggal pemeriksaan: 30 Oktober 2026.
- Pemicu: gambar berisi 24 hasil dan beberapa tugas belum selesai, sedangkan pemeriksaan frekuensi Juli sebelumnya menunjukkan seluruh 22 tugas selesai.
- Database: snapshot production lokal `db_prod_30_okt`; pemeriksaan read-only.
- Status: perbedaan sumber data teridentifikasi. URL halaman gambar tidak disertakan.

## Temuan

| Sumber | Identitas | Jumlah | Status selesai |
|---|---|---:|---:|
| Linimasa event induk | `LinimasaProgramKerja`, `id_tanggal_pelaksanaan_kegiatan=382` | 24 | 6 |
| Linimasa frekuensi Juli | `LinimasaEventFrekuensi`, `id_tgl_frekuensi=19328` | 22 | 22 |

Jumlah 24 dan kombinasi tanggal/status pada gambar cocok dengan linimasa induk. Contoh: tugas materi induk ID 1107 berencana 13 Juni–2 November, aktual 25 Juni, status selesai. Versi Juli ID 533 berencana 13 Juni–9 Juli, aktual 9 Juli, status selesai. Gambar menampilkan nilai versi induk, bukan versi Juli 19328 yang diperiksa sebelumnya.

Tugas induk pemantauan PP 1113, asesmen 1114, dan KSP 1115 berencana 1 Juni–10 Juli, status 0 dan aktual kosong. `updated_at` masing-masing 25 Juni 14:49:10, 14:52:07, 14:53:14. Tugas kirim penyelesaian PP 1117 berencana 13 Juni–2 November, status 0, aktual kosong, terakhir diperbarui 25 Juni 12:38:38. Nilai ini cocok dengan baris merah pada gambar.

Pasangan tugas frekuensi Juli 537/538/539 berstatus 1, aktual 9 Juli, dan terakhir diperbarui 9 Juli. Seluruh 22 tugas frekuensi Juli mempunyai status selesai sekaligus tanggal aktual terisi.

## Riwayat dan batas kesimpulan

Pada snapshot 30 Oktober, baris induk tersebut memang belum selesai dan pembaruan terakhirnya masih Juni. [Command rekonsiliasi](../../app/Console/Commands/ReconcileForumAugustTimeline.php) menulis linimasa frekuensi Agustus 19329 saja, melindungi snapshot induk dan sumber Juli, serta tidak menulis `linimasa_program_kerjas`. Dengan demikian status merah pada gambar bukan hasil reset induk oleh command tersebut.

Pencarian activity log memakai subject model induk dan ID tugas timeline terkait tidak menemukan entri yang tersedia. Tidak dapat memastikan apakah tugas induk pernah selesai lalu dibuka kembali sebelum pembaruan terakhir Juni. Tidak menyimpulkan bahwa tugas tersebut tidak pernah selesai sepanjang sejarah. Kecocokan gambar sangat kuat berdasarkan jumlah dan nilai baris, tetapi URL halaman belum diverifikasi langsung; kondisi production setelah waktu backup tidak dicakup.

## Tindak lanjut dan verifikasi

Untuk memeriksa pelaksanaan Juli, gunakan detail frekuensi `/admin/tanggal-frekuensi-pelaksanaan-projects/19328`. Detail induk `/admin/tanggal-pelaksanaan-kegiatans/382` memuat rencana induk, sehingga tanggal periode yang dimulai Juli tidak menjadikannya data frekuensi Juli.

Tidak ada perubahan aplikasi atau data bisnis. Pemeriksaan memakai Eloquent/database read-only untuk kedua tabel, tanggal aktual, timestamp dan activity log. Suite aplikasi tidak diperlukan untuk audit dokumentasi ini. Tautan lokal dan `git diff --check` diperiksa sebelum commit.
