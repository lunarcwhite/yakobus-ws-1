<?php

namespace App\Services\Panduan;

use App\Filament\Pages\BinaPrestasi\LaporanHonorBinaPrestasiAkademik;
use App\Filament\Pages\BinaPrestasi\LaporanHonorBinaPrestasiNonAkademik;
use App\Filament\Pages\BimbinganKhusus\LaporanHonorBimbinganKhusus;
use App\Filament\Pages\Ekskur\LaporanKehadiranPelatihEkskur;
use App\Filament\Pages\Event\ApprovalLpj;
use App\Filament\Pages\Event\ApprovalPerencanaan;
use App\Filament\Pages\Event\ListFrekuensiLpj;
use App\Filament\Pages\Event\LpjEvent;
use App\Filament\Pages\Event\PerencanaanBerulang;
use App\Filament\Pages\Honor\ApprovalHonorKepalaUnit;
use App\Filament\Pages\Honor\ApprovalHonorKeuangan;
use App\Filament\Pages\Honor\HonorEvent;
use App\Filament\Pages\Honor\RekapHonorPerUnit;
use App\Filament\Pages\PendalamanMateri\LaporanHonorPendalamanMateri;
use App\Filament\Pages\Penerimaan\TransferCashIn;
use App\Filament\Pages\Penerimaan\TransferDefisit;
use App\Filament\Pages\ProgramKerja\PerencanaanProgramKerja;
use App\Filament\Resources\CashIns\Pages\CreateCashIn;
use App\Filament\Resources\CashIns\Pages\EditCashIn;
use App\Filament\Resources\CashIns\Pages\ListCashIns;
use App\Filament\Resources\CashIns\Pages\ViewCashIn;
use App\Filament\Resources\Defisits\Pages\CreateDefisit;
use App\Filament\Resources\Defisits\Pages\EditDefisit;
use App\Filament\Resources\Defisits\Pages\ListDefisits;
use App\Filament\Resources\Defisits\Pages\ViewDefisit;
use App\Filament\Resources\HonorEkskurs\Pages\ListHonorEkskurs;
use App\Filament\Resources\HonorNonEkskurs\Pages\ListHonorNonEkskurs;
use App\Filament\Resources\RekapHonorPerOrangs\Pages\EditRekapHonorPerOrang;
use App\Filament\Resources\RekapHonorPerOrangs\Pages\ListRekapHonorPerOrangs;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewLpj;
use App\Filament\Resources\TanggalFrekuensiPelaksanaanProjects\Pages\ViewTanggalFrekuensiPelaksanaanProject;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ListTanggalPelaksanaanKegiatans;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewHonor;
use App\Filament\Resources\TanggalPelaksanaanKegiatans\Pages\ViewTanggalPelaksanaanKegiatan;

/** Explicit page/task mappings; this registry grants no permissions. */
class WorkflowGuideRegistry
{
    public static function pages(): array
    {
        return [
            \App\Filament\Resources\PengajuanEventTambahans\Pages\ListPengajuanEventTambahans::class => 'event-tambahan',
            \App\Filament\Resources\PengajuanEventTambahans\Pages\ViewPengajuanEventTambahan::class => 'event-tambahan',
            PerencanaanProgramKerja::class => 'perencanaan-project',
            ListTanggalPelaksanaanKegiatans::class => 'perencanaan-event',
            ViewTanggalPelaksanaanKegiatan::class => 'perencanaan-proposal',
            PerencanaanBerulang::class => 'perencanaan-berulang',
            ViewTanggalFrekuensiPelaksanaanProject::class => 'perencanaan-frekuensi',
            ApprovalPerencanaan::class => 'perencanaan-approval',
            LpjEvent::class => 'lpj-event',
            ListFrekuensiLpj::class => 'lpj-frekuensi',
            ViewLpj::class => 'lpj-pengisian',
            ApprovalLpj::class => 'lpj-approval',
            ListCashIns::class => 'cash-in-daftar',
            CreateCashIn::class => 'cash-in-input',
            EditCashIn::class => 'cash-in-input',
            ViewCashIn::class => 'cash-in-detail',
            TransferCashIn::class => 'cash-in-transfer',
            ListDefisits::class => 'defisit-daftar',
            CreateDefisit::class => 'defisit-input',
            EditDefisit::class => 'defisit-input',
            ViewDefisit::class => 'defisit-detail',
            TransferDefisit::class => 'defisit-transfer',
            HonorEvent::class => 'honor-event',
            ViewHonor::class => 'honor-pengajuan',
            ApprovalHonorKepalaUnit::class => 'honor-approval-unit',
            ApprovalHonorKeuangan::class => 'honor-approval-finance',
            RekapHonorPerUnit::class => 'honor-rekap-unit',
            ListRekapHonorPerOrangs::class => 'honor-rekap-orang',
            EditRekapHonorPerOrang::class => 'honor-rekap-pembayaran',
            LaporanHonorBinaPrestasiAkademik::class => 'honor-sumber-akademik',
            LaporanHonorBinaPrestasiNonAkademik::class => 'honor-sumber-nonakademik',
            LaporanHonorPendalamanMateri::class => 'honor-sumber-pendalaman',
            LaporanHonorBimbinganKhusus::class => 'honor-sumber-bimbingan-khusus',
            ListHonorEkskurs::class => 'honor-sumber-ekskur',
            ListHonorNonEkskurs::class => 'honor-sumber-nonekskur',
            LaporanKehadiranPelatihEkskur::class => 'honor-kehadiran-ekskur',
        ];
    }

    public static function definitions(): array
    {
        return [
            'event-tambahan' => [
                'title' => 'Mengajukan dan Memeriksa Event Tambahan',
                'summary' => 'Ajukan event pada project yang disetujui ED, periksa melalui Kepala Unit dan ED, lalu lanjutkan proposal.',
                'module' => 'Perencanaan',
                'roles' => ['PIC', 'UNIT', 'KEPALA_UNIT', 'PLH', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC' => 'Buat pengajuan dari detail project yang Anda tangani sebagai PIC Project. Revisi dikirim kembali melalui Kepala Unit.',
                    'UNIT' => 'Ajukan event untuk project unit Anda yang sudah disetujui ED.',
                    'KEPALA_UNIT' => 'Periksa rincian dan alasan penambahan sebelum meneruskan ke ED atau menolak dengan catatan.',
                    'PLH' => 'Periksa pengajuan yang diteruskan Kepala Unit. Persetujuan membuat event Perencanaan; proposal tetap terpisah.',
                    'SUPER_ADMIN' => 'Pembatalan menonaktifkan event. Penghapusan fisik hanya tersedia sebelum ada data proses lanjutan; riwayat pengajuan dipertahankan.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
                'verified_at' => '12 November 2026',
                'related' => ['perencanaan-proposal'],
            ],
            'perencanaan-project' => [
                'title' => 'Memilih Project untuk Perencanaan',
                'summary' => 'Pilih project dan periksa status sebelum membuka perencanaan event.',
                'module' => 'Perencanaan',
                'roles' => ['PIC', 'KEPALA_UNIT', 'MANAJEMEN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC' => 'Kerjakan data project yang menjadi tanggung jawab Anda. Fokus: Pilih project dan periksa status sebelum membuka perencanaan event.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih project dan periksa status sebelum membuka perencanaan event.',
                    'MANAJEMEN' => 'Gunakan alur project manajemen sesuai penugasan dan akses akun. Fokus: Pilih project dan periksa status sebelum membuka perencanaan event.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih project dan periksa status sebelum membuka perencanaan event.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'perencanaan-event' => [
                'title' => 'Menemukan Event dan Status Proposal',
                'summary' => 'Pilih tab status lalu buka event yang hendak dikerjakan.',
                'module' => 'Perencanaan',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'MANAJEMEN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih tab status lalu buka event yang hendak dikerjakan.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih tab status lalu buka event yang hendak dikerjakan.',
                    'MANAJEMEN' => 'Gunakan alur project manajemen sesuai penugasan dan akses akun. Fokus: Pilih tab status lalu buka event yang hendak dikerjakan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih tab status lalu buka event yang hendak dikerjakan.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'perencanaan-proposal' => [
                'title' => 'Melengkapi dan Memproses Proposal Event',
                'summary' => 'Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                'module' => 'Perencanaan',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'KEUANGAN', 'PLH', 'YAYASAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                    'YAYASAN' => 'Gunakan rincian untuk peninjauan atau keputusan pada tahap Yayasan yang memang tersedia. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Lengkapi rincian event, budget dan linimasa sebelum pengajuan atau keputusan.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'perencanaan-berulang' => [
                'title' => 'Memilih Periode Perencanaan Berulang',
                'summary' => 'Pilih tanggal dan periode yang benar sebelum membuka perencanaan.',
                'module' => 'Perencanaan',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih tanggal dan periode yang benar sebelum membuka perencanaan.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih tanggal dan periode yang benar sebelum membuka perencanaan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih tanggal dan periode yang benar sebelum membuka perencanaan.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'perencanaan-frekuensi' => [
                'title' => 'Mengerjakan Perencanaan per Frekuensi',
                'summary' => 'Periksa periode, isi panitia, materi, kebutuhan dan rundown sebelum Submit Perencanaan.',
                'module' => 'Perencanaan',
                'roles' => ['PIC', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC' => 'Kerjakan data project yang menjadi tanggung jawab Anda. Fokus: Periksa periode, isi panitia, materi, kebutuhan dan rundown sebelum Submit Perencanaan.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Periksa periode, isi panitia, materi, kebutuhan dan rundown sebelum Submit Perencanaan.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Periksa periode, isi panitia, materi, kebutuhan dan rundown sebelum Submit Perencanaan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa periode, isi panitia, materi, kebutuhan dan rundown sebelum Submit Perencanaan.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'perencanaan-approval' => [
                'title' => 'Memeriksa Approval Perencanaan Berulang',
                'summary' => 'Periksa rincian periode Submitted sebelum Approve atau Reject.',
                'module' => 'Perencanaan',
                'roles' => ['KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Periksa rincian periode Submitted sebelum Approve atau Reject.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa rincian periode Submitted sebelum Approve atau Reject.',
                ],
                'owner' => 'Pengelola Sistem · Perencanaan',
            ],
            'lpj-event' => [
                'title' => 'Memilih Event untuk LPJ',
                'summary' => 'Cari event dan periksa status sebelum memilih frekuensi LPJ.',
                'module' => 'LPJ',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Cari event dan periksa status sebelum memilih frekuensi LPJ.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Cari event dan periksa status sebelum memilih frekuensi LPJ.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Cari event dan periksa status sebelum memilih frekuensi LPJ.',
                ],
                'owner' => 'Pengelola Sistem · LPJ',
            ],
            'lpj-frekuensi' => [
                'title' => 'Memilih Frekuensi LPJ dan Menangani Revisi',
                'summary' => 'Pilih Buat LPJ, Lihat LPJ atau Perbaiki LPJ pada periode yang benar.',
                'module' => 'LPJ',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih Buat LPJ, Lihat LPJ atau Perbaiki LPJ pada periode yang benar.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih Buat LPJ, Lihat LPJ atau Perbaiki LPJ pada periode yang benar.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih Buat LPJ, Lihat LPJ atau Perbaiki LPJ pada periode yang benar.',
                ],
                'owner' => 'Pengelola Sistem · LPJ',
            ],
            'lpj-pengisian' => [
                'title' => 'Melengkapi dan Mengirim LPJ Event',
                'summary' => 'Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                'module' => 'LPJ',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'KEUANGAN', 'PLH', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Lengkapi aktual kegiatan, nota dan realisasi sebelum Submit LPJ.',
                ],
                'owner' => 'Pengelola Sistem · LPJ',
            ],
            'lpj-approval' => [
                'title' => 'Memeriksa dan Menyetujui LPJ',
                'summary' => 'Pilih antrean sesuai peran lalu periksa bukti sebelum Approve LPJ atau Reject LPJ.',
                'module' => 'LPJ',
                'roles' => ['KEPALA_UNIT', 'KEUANGAN', 'PLH', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih antrean sesuai peran lalu periksa bukti sebelum Approve LPJ atau Reject LPJ.',
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih antrean sesuai peran lalu periksa bukti sebelum Approve LPJ atau Reject LPJ.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Pilih antrean sesuai peran lalu periksa bukti sebelum Approve LPJ atau Reject LPJ.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih antrean sesuai peran lalu periksa bukti sebelum Approve LPJ atau Reject LPJ.',
                ],
                'owner' => 'Pengelola Sistem · LPJ',
            ],
            'cash-in-daftar' => [
                'title' => 'Memeriksa Daftar Cash In',
                'summary' => 'Pilih tab penerimaan dan periksa sumber serta bukti pengembalian.',
                'module' => 'Cash In',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih tab penerimaan dan periksa sumber serta bukti pengembalian.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih tab penerimaan dan periksa sumber serta bukti pengembalian.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih tab penerimaan dan periksa sumber serta bukti pengembalian.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih tab penerimaan dan periksa sumber serta bukti pengembalian.',
                ],
                'owner' => 'Pengelola Sistem · Cash In',
            ],
            'cash-in-input' => [
                'title' => 'Mencatat atau Memperbaiki Cash In',
                'summary' => 'Pilih event/periode, sumber pengembalian dan nominal sesuai transaksi asli.',
                'module' => 'Cash In',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih event/periode, sumber pengembalian dan nominal sesuai transaksi asli.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih event/periode, sumber pengembalian dan nominal sesuai transaksi asli.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih event/periode, sumber pengembalian dan nominal sesuai transaksi asli.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih event/periode, sumber pengembalian dan nominal sesuai transaksi asli.',
                ],
                'owner' => 'Pengelola Sistem · Cash In',
            ],
            'cash-in-detail' => [
                'title' => 'Memeriksa Bukti dan Cetakan Cash In',
                'summary' => 'Cocokkan satu penerimaan dengan bukti dan LPJ yang terhubung.',
                'module' => 'Cash In',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Cocokkan satu penerimaan dengan bukti dan LPJ yang terhubung.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Cocokkan satu penerimaan dengan bukti dan LPJ yang terhubung.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Cocokkan satu penerimaan dengan bukti dan LPJ yang terhubung.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Cocokkan satu penerimaan dengan bukti dan LPJ yang terhubung.',
                ],
                'owner' => 'Pengelola Sistem · Cash In',
            ],
            'cash-in-transfer' => [
                'title' => 'Melengkapi Transfer Cash In',
                'summary' => 'Periksa rekening, tanggal dan lampiran transfer penerimaan sebelum Update Detail.',
                'module' => 'Cash In',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Periksa rekening, tanggal dan lampiran transfer penerimaan sebelum Update Detail.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa rekening, tanggal dan lampiran transfer penerimaan sebelum Update Detail.',
                ],
                'owner' => 'Pengelola Sistem · Cash In',
            ],
            'defisit-daftar' => [
                'title' => 'Memeriksa Defisit dan Reimburse',
                'summary' => 'Pilih tab dan periksa sumber penggantian biaya serta bukti pembayarannya.',
                'module' => 'Defisit',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih tab dan periksa sumber penggantian biaya serta bukti pembayarannya.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih tab dan periksa sumber penggantian biaya serta bukti pembayarannya.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih tab dan periksa sumber penggantian biaya serta bukti pembayarannya.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih tab dan periksa sumber penggantian biaya serta bukti pembayarannya.',
                ],
                'owner' => 'Pengelola Sistem · Defisit',
            ],
            'defisit-input' => [
                'title' => 'Mencatat atau Memperbaiki Defisit',
                'summary' => 'Pilih event/periode dan sumber defisit atau reimburse berdasarkan bukti asli.',
                'module' => 'Defisit',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih event/periode dan sumber defisit atau reimburse berdasarkan bukti asli.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Pilih event/periode dan sumber defisit atau reimburse berdasarkan bukti asli.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Pilih event/periode dan sumber defisit atau reimburse berdasarkan bukti asli.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih event/periode dan sumber defisit atau reimburse berdasarkan bukti asli.',
                ],
                'owner' => 'Pengelola Sistem · Defisit',
            ],
            'defisit-detail' => [
                'title' => 'Memeriksa Bukti dan Cetakan Defisit',
                'summary' => 'Periksa satu penggantian biaya dan dokumen pengeluaran yang terkait.',
                'module' => 'Defisit',
                'roles' => ['KEUANGAN', 'PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Periksa satu penggantian biaya dan dokumen pengeluaran yang terkait.',
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Periksa satu penggantian biaya dan dokumen pengeluaran yang terkait.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Periksa satu penggantian biaya dan dokumen pengeluaran yang terkait.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa satu penggantian biaya dan dokumen pengeluaran yang terkait.',
                ],
                'owner' => 'Pengelola Sistem · Defisit',
            ],
            'defisit-transfer' => [
                'title' => 'Melengkapi Transfer Defisit',
                'summary' => 'Cocokkan penerima, nominal dan bukti sebelum memperbarui detail transfer.',
                'module' => 'Defisit',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Cocokkan penerima, nominal dan bukti sebelum memperbarui detail transfer.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Cocokkan penerima, nominal dan bukti sebelum memperbarui detail transfer.',
                ],
                'owner' => 'Pengelola Sistem · Defisit',
            ],
            'honor-event' => [
                'title' => 'Memilih Event untuk Laporan Honor',
                'summary' => 'Bandingkan Budget Honor, Honor Dilaporkan dan Sisa Budget sebelum membuat laporan.',
                'module' => 'Honor',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Bandingkan Budget Honor, Honor Dilaporkan dan Sisa Budget sebelum membuat laporan.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Bandingkan Budget Honor, Honor Dilaporkan dan Sisa Budget sebelum membuat laporan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Bandingkan Budget Honor, Honor Dilaporkan dan Sisa Budget sebelum membuat laporan.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-pengajuan' => [
                'title' => 'Membuat dan Mengirim Laporan Honor Event',
                'summary' => 'Lengkapi penerima, kegiatan, waktu dan bukti sebelum Submit honor.',
                'module' => 'Honor',
                'roles' => ['PIC_EVENT', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'PIC_EVENT' => 'Siapkan rincian dan bukti pada event/periode yang menjadi tanggung jawab Anda. Fokus: Lengkapi penerima, kegiatan, waktu dan bukti sebelum Submit honor.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Lengkapi penerima, kegiatan, waktu dan bukti sebelum Submit honor.',
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Lengkapi penerima, kegiatan, waktu dan bukti sebelum Submit honor.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Lengkapi penerima, kegiatan, waktu dan bukti sebelum Submit honor.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-approval-unit' => [
                'title' => 'Memeriksa Approval Honor Kepala Unit',
                'summary' => 'Periksa penerima, waktu, nominal dan bukti sebelum keputusan Kepala Unit.',
                'module' => 'Honor',
                'roles' => ['KEPALA_UNIT', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Periksa penerima, waktu, nominal dan bukti sebelum keputusan Kepala Unit.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa penerima, waktu, nominal dan bukti sebelum keputusan Kepala Unit.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-approval-finance' => [
                'title' => 'Memeriksa Approval Honor Keuangan',
                'summary' => 'Tinjau sumber honor, nominal, bukti dan hubungan rekap sebelum keputusan Finance.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tinjau sumber honor, nominal, bukti dan hubungan rekap sebelum keputusan Finance.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tinjau sumber honor, nominal, bukti dan hubungan rekap sebelum keputusan Finance.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-rekap-unit' => [
                'title' => 'Membaca Rekap Honor per Unit',
                'summary' => 'Bandingkan In, Out dan Total pada periode, sumber dan status yang sama.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'KEPALA_UNIT', 'PLH', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Bandingkan In, Out dan Total pada periode, sumber dan status yang sama.',
                    'KEPALA_UNIT' => 'Periksa kelengkapan dan kebenaran pengajuan unit sebelum mengambil keputusan sesuai tahap. Fokus: Bandingkan In, Out dan Total pada periode, sumber dan status yang sama.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Bandingkan In, Out dan Total pada periode, sumber dan status yang sama.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Bandingkan In, Out dan Total pada periode, sumber dan status yang sama.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-rekap-orang' => [
                'title' => 'Memeriksa Rekap Honor per Orang',
                'summary' => 'Periksa total pengajuan dan Dibayarkan per penerima sebelum memperbarui rekap.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Periksa total pengajuan dan Dibayarkan per penerima sebelum memperbarui rekap.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Periksa total pengajuan dan Dibayarkan per penerima sebelum memperbarui rekap.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-rekap-pembayaran' => [
                'title' => 'Memperbarui Catatan Pembayaran Honor',
                'summary' => 'Cocokkan rekap penerima sebelum mengisi Dibayarkan dan Tanggal Dibayarkan.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Cocokkan rekap penerima sebelum mengisi Dibayarkan dan Tanggal Dibayarkan.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Cocokkan rekap penerima sebelum mengisi Dibayarkan dan Tanggal Dibayarkan.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-akademik' => [
                'title' => 'Memeriksa Laporan Honor Bina Prestasi Akademik',
                'summary' => 'Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'YAYASAN' => 'Gunakan rincian untuk peninjauan atau keputusan pada tahap Yayasan yang memang tersedia. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'PENGURUS_YAYASAN' => 'Tinjau rincian sumber dan periode sesuai akses; laporan sumber bukan bukti pembayaran. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-nonakademik' => [
                'title' => 'Memeriksa Laporan Honor Bina Prestasi Non-Akademik',
                'summary' => 'Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'YAYASAN' => 'Gunakan rincian untuk peninjauan atau keputusan pada tahap Yayasan yang memang tersedia. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'PENGURUS_YAYASAN' => 'Tinjau rincian sumber dan periode sesuai akses; laporan sumber bukan bukti pembayaran. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tentukan periode, unit dan pelatih sebelum menampilkan laporan sumber.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-pendalaman' => [
                'title' => 'Memeriksa Laporan Honor Pendalaman Materi',
                'summary' => 'Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'YAYASAN' => 'Gunakan rincian untuk peninjauan atau keputusan pada tahap Yayasan yang memang tersedia. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'PENGURUS_YAYASAN' => 'Tinjau rincian sumber dan periode sesuai akses; laporan sumber bukan bukti pembayaran. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-bimbingan-khusus' => [
                'title' => 'Memeriksa Laporan Honor Bimbingan Khusus',
                'summary' => 'Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'PLH', 'YAYASAN', 'PENGURUS_YAYASAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'PLH' => 'Periksa antrean/tahap Executive Director dan gunakan laporan sesuai cakupan akses. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'YAYASAN' => 'Gunakan rincian untuk peninjauan atau keputusan pada tahap Yayasan yang memang tersedia. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'PENGURUS_YAYASAN' => 'Tinjau rincian sumber dan periode sesuai akses; laporan sumber bukan bukti pembayaran. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tentukan periode, unit dan pengajar sebelum menampilkan laporan sumber.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-ekskur' => [
                'title' => 'Memeriksa Antrean Honor Ekskur',
                'summary' => 'Pilih Submitted, Approved atau Rejected untuk memeriksa pengajuan honor ekskur.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih Submitted, Approved atau Rejected untuk memeriksa pengajuan honor ekskur.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih Submitted, Approved atau Rejected untuk memeriksa pengajuan honor ekskur.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-sumber-nonekskur' => [
                'title' => 'Memeriksa Antrean Honor Non-Ekskur',
                'summary' => 'Pilih status lalu telusuri honor non-ekskur ke event dan penerimanya.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Pilih status lalu telusuri honor non-ekskur ke event dan penerimanya.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Pilih status lalu telusuri honor non-ekskur ke event dan penerimanya.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
            'honor-kehadiran-ekskur' => [
                'title' => 'Memeriksa Kehadiran Pelatih Ekskur',
                'summary' => 'Tentukan periode dan filter sumber sebelum memeriksa pertemuan pelatih.',
                'module' => 'Honor',
                'roles' => ['KEUANGAN', 'SUPER_ADMIN'],
                'role_guidance' => [
                    'KEUANGAN' => 'Cocokkan rincian nominal, sumber transaksi dan bukti sebelum keputusan atau pencatatan Keuangan. Fokus: Tentukan periode dan filter sumber sebelum memeriksa pertemuan pelatih.',
                    'SUPER_ADMIN' => 'Gunakan konteks peran dan unit yang benar; tindakan khusus tetap memerlukan wewenang dan alasan. Fokus: Tentukan periode dan filter sumber sebelum memeriksa pertemuan pelatih.',
                ],
                'owner' => 'Pengelola Sistem · Honor',
            ],
        ];
    }
}
