# Master Fee Bimbingan Khusus

Master ini menampung nama bimbingan per unit, fee per pertemuan, fee alternate, dan status aktif. Kedua fee disimpan dalam Rupiah dan dapat diubah melalui resource Bimbingan Khusus pada Kelola Master Data. Nilai awal kedua fee untuk record baru adalah Rp0.

```mermaid
flowchart LR
    A[Pengguna berwenang] --> B[Master Fee Bimbingan Khusus]
    B --> C[Unit, kegiatan, fee dan status]
```

Resource membatasi daftar dan akses record berdasarkan unit aktif pengguna, mengikuti mekanisme akses resource master fee. Pemilihan unit juga divalidasi di server. Role lintas unit mengikuti pengecualian akses yang sama dengan master lain.

Tahap ini hanya menyediakan penyimpanan dan pengelolaan master. Belum ada integrasi sinkronisasi, impor kehadiran, perhitungan honor, API, cetak, atau ekspor untuk Bimbingan Khusus; kontrak kanal tersebut belum ditetapkan.
