# Pemeriksaan PIC Event Tambahan pada Perencanaan

> Pembaruan: setelah pemeriksaan ini, pengguna meminta pilihan PIC dihapus dari pengajuan. Implementasi kini tidak menetapkan PIC atau memberi peran saat ED menyetujui. Temuan di bawah mencatat perilaku sebelum perubahan; alur Perencanaan tetap utuh.

## Metadata
- Tanggal: 2026-11-16.
- Pemicu: pengguna meminta pemeriksaan kode atas dampak pemilihan PIC Event pada pengajuan tambahan.
- Status: penelusuran kode selesai; perilaku penggantian PIC saat tarik linimasa perlu diperhatikan. Tidak ada perubahan aplikasi pada pemeriksaan ini.
- Modul: Pengajuan Event Tambahan dan Perencanaan Event.

## Ringkasan
Pemilihan PIC lebih awal diterapkan ke event dan jadwal setelah ED menyetujui. Namun persetujuan belum membuat linimasa. Aksi tarik linimasa memiliki toggle penggantian PIC yang aktif secara default; memilih pegawai lain dapat mengganti PIC event dari snapshot pengajuan.

## Entitas
PengajuanEventTambahan.data_event.id_employee, Employee.user, TanggalPelaksanaanKegiatan.id_employee, TanggalFrekuensiPelaksanaanProject.id_employee dan LinimasaProgramKerja.id_employee. Tidak memeriksa record produksi tertentu.

## Kronologi dan jejak aktivitas
Penelusuran statis pada 16 November 2026; tidak membaca atau mengubah database pengguna dan log aktivitas. Tidak ada kesimpulan mengenai kejadian penggantian PIC yang sudah berlangsung.

## Analisis kode
- PengajuanEventTambahanService::reviewEd: validasi akun PIC, assignRole PIC_EVENT, membuat event dengan data pengajuan lalu generate jadwal dalam transaksi. Tidak memanggil SyncLinimasa.
- GenerateOccuranceDatesProject::updateOrCreateFrequencies: jadwal baru menyalin id_employee event. Pembaruan jadwal yang sudah ada hanya mengubah tanggal/jam pada cabang pembaruan tersebut, bukan PIC.
- ViewTanggalPelaksanaanKegiatan: empty state linimasa menyediakan Tarik data linimasa event dengan PIC Linimasa Default dan toggle make_pic_event bernilai default true.
- SyncLinimasa::execute: jika toggle aktif, record event diperbarui ke employeeId yang dipilih. Method ini tidak menyinkronkan id_employee seluruh jadwal existing; akibatnya PIC event dan PIC jadwal dapat berbeda bila dipilih orang lain. PIC linimasa dapat berbeda secara sengaja ketika toggle dimatikan.
- TanggalPelaksanaanKegiatan::getSubmitBlockReason menolak pengajuan proposal bila linimasa kosong, data rencana/PIC linimasa belum lengkap, atau Planning belum selesai.
- EventPlanningHelper::canEdit mengizinkan role PIC/PIC_EVENT/SUPER_ADMIN sebelum proposal ada atau setelah penolakan. Policy halaman tetap memerlukan permission resource; pemberian role saja bukan bukti permission lingkungan pengguna sudah benar.
- QueryUtils::applyAccessControl membatasi konteks PIC_EVENT berdasarkan employee.user_id pada event.

## Tindakan dan rekomendasi
Tidak mengubah perilaku tanpa permintaan perubahan. Saat tarik linimasa, pilih PIC yang sama untuk mempertahankan PIC event; bila PIC linimasa berbeda, nonaktifkan toggle penggantian PIC Event. Perlu diputuskan terpisah apakah PIC pengajuan harus dikunci atau apakah penggantian harus menyinkronkan jadwal. Snapshot pengajuan tidak otomatis menjadi sumber PIC aktif setelah perubahan operasional.

## Verifikasi
Perintah: php artisan test tests/Feature/Event/PengajuanEventTambahanFlowTest.php --filter="complete no budget|ED refuses missing|approved addition can submit" --compact.
Hasil: 3 lulus, 21 assertion. Test proposal menyiapkan linimasa secara eksplisit sebelum submit; bukan bukti linimasa dibuat otomatis atau seluruh akses browser PIC yang berbeda sudah diuji. Tidak menjalankan full suite sesuai arahan pengguna. Belum melakukan uji browser atau mutasi penggantian PIC pada data pengguna.

## Kanal hilir dan pengumuman
Tidak ada perubahan query, cetak, Excel, API atau data aplikasi. Perbedaan PIC event/jadwal adalah risiko konsistensi yang ditemukan melalui kode, bukan kejadian produksi yang telah dibuktikan. Pengumuman tidak diperlukan untuk pemeriksaan kode tanpa perubahan perilaku.
