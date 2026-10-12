<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\ProgramKerja;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\GroupCek;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\BuktiPenerimaan;
use App\Models\BuktiPengeluaran;
use App\Models\CashIn;
use App\Models\Defisit;
use App\Utils\Formater\FormatTerbilang;

use Barryvdh\DomPDF\Facade\Pdf;

class CetakDokumenController extends Controller
{
    public function cetakAnggaran(ProgramKerja $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! in_array((int) $record->id_organization, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke dokumen anggaran ini.');
            }
        }

        $record->load('updateAnggaranProgramKerja');

        $pdf = Pdf::loadView('pdf.anggaran-program', ['record' => $record])
            ->setPaper('a4', 'landscape');

        $safeKode = str_replace(['/', '\\'], '-', $record->kode_program_kerja);

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        return $pdf->stream('Anggaran-' . $safeKode . '.pdf');
    }

    public function cetakKwitansi(PengajuanAnggaranDiterima $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'pengajuanAnggaranDiambil',
            'pengajuanPencairanAnggaran.programKerja',
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $pencairan = $record->pengajuanPencairanAnggaran;
            $orgId = $pencairan?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $pencairan?->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $pencairan?->getOrganization()?->id;

            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! $orgId || ! in_array((int) $orgId, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke kwitansi ini.');
            }
        }

        $amount = $record->pengajuanPencairanAnggaran?->total_pencairan ?? 0;
        $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

        $descPart1 = $record->pengajuanPencairanAnggaran?->keterangan_kebutuhan_anggaran ?? '-';
        $descPart2 = $record->pengajuanPencairanAnggaran?->programKerja?->nama_program_kerja ?? '-';
        $fullDescription = "$descPart1 - $descPart2";

        $tanggalDiambilPIC = $record->pengajuanAnggaranDiambil?->tanggal_diambil ?? '-';
        $namaYangMengambil = $record->pengajuanAnggaranDiambil?->nama_yang_mengambil ?? '-';
        $noKwitansi = $record->no_kwitansi ?? '-';

        $pdf = Pdf::loadView('pdf.kwitansi', [
            'noKwitansi' => $noKwitansi,
            'namaYangMengambil' => $namaYangMengambil,
            'amountText' => $amountText,
            'description' => $fullDescription,
            'tanggalDiambil' => $tanggalDiambilPIC,
            'amountNumber' => $amount,
        ]);

        $pdf->setPaper('a5', 'landscape');

        $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);
        $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
        $filename = 'Kwitansi-' . $safeNo . '.pdf';

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        return $pdf->stream($filename);
    }

    public function cetakPengambilanDana(PengajuanAnggaranDiambil $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $pencairan = $record->pengajuanPencairanAnggaran;
            $orgId = $pencairan?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $pencairan?->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $pencairan?->getOrganization()?->id;

            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! $orgId || ! in_array((int) $orgId, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke dokumen pengambilan dana ini.');
            }
        }

        $parent = $record->pengajuanPencairanAnggaran;

        $amount = $record->jumlah_anggaran_yang_diambil ?? 0;
        $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

        $keteranganKebutuhan = $parent?->keterangan_kebutuhan_anggaran ?? '';
        $namaProgramKerja = '';
        $namaKegiatan = '';
        if ($parent) {
            if ($parent->id_tgl_frekuensi) {
                $namaProgramKerja = $parent->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '';
                $namaKegiatan = $parent->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '';
            } elseif ($parent->id_tanggal_pelaksanaan_kegiatan) {
                $namaProgramKerja = $parent->tanggalPelaksanaanKegiatan?->programKerja?->nama_program_kerja ?? '';
                $namaKegiatan = $parent->tanggalPelaksanaanKegiatan?->nama_kegiatan ?? '';
            }
        }
        $uraianItems = [];
        if ($parent && $parent->rincianItemPencairanAnggaran) {
            foreach ($parent->rincianItemPencairanAnggaran as $rincian) {
                $katName = $rincian->anggaranProgramKerja->itemAnggaran->kategoriItemAnggaran->nama_kategori_item_anggaran ?? '';
                $ket = $rincian->keterangan ?? '';
                if ($katName) {
                    $uraianItems[] = $ket ? "{$katName} ({$ket})" : $katName;
                }
            }
        }
        $uraianText = count($uraianItems) > 0 ? implode(', ', $uraianItems) : '';

        $parts = [];
        if ($keteranganKebutuhan) {
            $parts[] = $keteranganKebutuhan;
        }
        if ($namaKegiatan) {
            $parts[] = $namaKegiatan;
        }
        if ($namaProgramKerja) {
            $parts[] = $namaProgramKerja;
        }
        $baseDesc = implode(' - ', $parts);

        if ($uraianText) {
            $fullDescription = $baseDesc ? "{$baseDesc} ({$uraianText})" : $uraianText;
        } else {
            $fullDescription = $baseDesc ?: '-';
        }

        $tanggalDiambilPIC = $record->tanggal_diambil ?? '-';
        $namaYangMengambil = $record->nama_yang_mengambil ?? '-';
        $noKwitansi = $record->no_kwitansi ?? '-';

        $pdf = Pdf::loadView('pdf.kwitansi-pengambilan-dana', [
            'noKwitansi' => $noKwitansi,
            'namaYangMengambil' => $namaYangMengambil,
            'amountText' => $amountText,
            'description' => $fullDescription,
            'tanggalDiambil' => $tanggalDiambilPIC,
            'amountNumber' => $amount,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);
        $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
        $filename = 'Kwitansi-PengambilanDana-' . $safeNo . '.pdf';

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        return $pdf->stream($filename);
    }

    public function cetakGroupCek(GroupCek $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $userOrgIds = array_map('intval', $user->organizationIds());
            $hasAccess = $record->pengajuanPencairanAnggaran()
                ->where(function ($q) use ($userOrgIds) {
                    $q->whereHas('tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds))
                      ->orWhereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds));
                })->exists();

            if (! $hasAccess) {
                abort(403, 'Anda tidak memiliki akses ke dokumen group cek ini.');
            }
        }

        $pdf = Pdf::loadView('cetak.group-cek', ['record' => $record])
            ->setPaper('a4', 'landscape');

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        $safeNo = str_replace(['/', '\\'], '-', $record->no_cek ?? 'draft');
        return $pdf->stream('GroupCek-' . $safeNo . '.pdf');
    }

    public function cetakTransferPengajuan(PengajuanPencairanAnggaran $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
            'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $orgId = $record->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->getOrganization()?->id;

            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! $orgId || ! in_array((int) $orgId, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke dokumen pengajuan transfer ini.');
            }
        }

        $pdf = Pdf::loadView('cetak.transfer-pengajuan', ['record' => $record])
            ->setPaper('a5', 'landscape');

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        return $pdf->stream('Transfer-Pengajuan-' . $record->id . '.pdf');
    }

    public function cetakBuktiPenerimaan(BuktiPenerimaan $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'cashIns.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'cashIns.transferCashIn',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $userOrgIds = array_map('intval', $user->organizationIds());
            $hasAccess = $record->cashIns()
                ->where(function ($q) use ($userOrgIds) {
                    $q->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds))
                      ->orWhereHas('pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds))
                      ->orWhereHas('pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds));
                })->exists();

            if (! $hasAccess) {
                abort(403, 'Anda tidak memiliki akses ke bukti penerimaan ini.');
            }
        }

        $pdf = Pdf::loadView('cetak.bukti-penerimaan', ['record' => $record])
            ->setPaper('a5', 'landscape');

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        $safeNo = str_replace(['/', '\\'], '-', $record->no_bukti ?? 'draft');
        return $pdf->stream('Receipt-' . $safeNo . '.pdf');
    }

    public function cetakCashIn(CashIn $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.employee',
            'transferCashIn',
            'buktiPenerimaan',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $orgId = $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->pengajuanPencairanAnggaran?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->pengajuanPencairanAnggaran?->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization;

            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! $orgId || ! in_array((int) $orgId, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke dokumen cash in ini.');
            }
        }

        $amount = (float) ($record->jumlah_yang_dikembalikan ?? 0);
        $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

        $isCash = $record->jenis_pengembalian === \App\Enums\JenisPengembalian::CASH;

        $frekuensi = $record->tanggalFrekuensiPelaksanaanProject;
        $kegiatan = $frekuensi?->tanggalPelaksanaanKegiatan;
        $employeeNama = $frekuensi?->employee?->nama ?? '';
        $namaKegiatan = $kegiatan?->nama_kegiatan ?? '';
        $namaProgramKerja = $kegiatan?->programKerja?->nama_program_kerja ?? '';
        $unit = $kegiatan?->programKerja?->organization?->nama_organization ?? '';

        // Sudah terima dari: Employee (PIC frekuensi) + Unit (nama_organization)
        $diterimaDari = trim(implode(' - ', array_filter([$employeeNama, $unit], fn($v) => $v !== ''))) ?: '-';

        // Untuk pembayaran: prefix "Pengembalian Dana" + keterangan kegiatan/program kerja/unit
        $parts = array_filter([$namaKegiatan, $namaProgramKerja, $unit], fn($v) => $v !== '');
        $detail = implode(' - ', $parts);
        $description = $detail !== '' ? "Pengembalian Dana - {$detail}" : 'Pengembalian Dana';

        $transferInfo = '';
        if (!$isCash && $record->transferCashIn) {
            $transferInfo = trim(sprintf(
                '%s - %s (a.n. %s)',
                $record->transferCashIn->nama_bank ?? '-',
                $record->transferCashIn->rekening_tujuan ?? '-',
                $record->transferCashIn->atas_nama ?? '-',
            ));
        }

        $tanggalDiambil = $record->tanggal_pengembalian ?: ($record->created_at?->toDateString() ?? '-');
        $noKwitansi = $record->no_lpj ?? '-';
        $namaYangMengambil = 'Yayasan Santo Yakobus';

        $pdf = Pdf::loadView('cetak.cash-in-receipt', [
            'noKwitansi' => $noKwitansi,
            'diterimaDari' => $diterimaDari,
            'amountText' => $amountText,
            'description' => $description,
            'tanggalDiambil' => $tanggalDiambil,
            'amountNumber' => $amount,
            'transferInfo' => $transferInfo,
            'namaYangMengambil' => $namaYangMengambil,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
        return $pdf->stream('CashIn-Receipt-' . $safeNo . '.pdf');
    }

    public function cetakBuktiPengeluaran(BuktiPengeluaran $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'defisits.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'defisits.transferDefisit',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $userOrgIds = array_map('intval', $user->organizationIds());
            $hasAccess = $record->defisits()
                ->where(function ($q) use ($userOrgIds) {
                    $q->whereHas('tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds))
                      ->orWhereHas('pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds))
                      ->orWhereHas('pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja', fn($sq) => $sq->whereIn('id_organization', $userOrgIds));
                })->exists();

            if (! $hasAccess) {
                abort(403, 'Anda tidak memiliki akses ke bukti pengeluaran ini.');
            }
        }

        $pdf = Pdf::loadView('cetak.bukti-pengeluaran', ['record' => $record])
            ->setPaper('a5', 'landscape');

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        $safeNo = str_replace(['/', '\\'], '-', $record->no_bukti ?? 'draft');
        return $pdf->stream('Bukti-Pengeluaran-' . $safeNo . '.pdf');
    }

    public function cetakDefisit(Defisit $record)
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        $record->load([
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.employee',
            'transferDefisit',
            'buktiPengeluaran',
        ]);

        if (! $user->hasRole(['SUPER_ADMIN', 'PLH', 'KEUANGAN', 'YAYASAN', 'PENGURUS_YAYASAN'])) {
            $orgId = $record->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->pengajuanPencairanAnggaran?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization
                ?? $record->pengajuanPencairanAnggaran?->tanggalFrekuensiPelaksanaanProject?->tanggalPelaksanaanKegiatan?->programKerja?->id_organization;

            $userOrgIds = array_map('intval', $user->organizationIds());
            if (! $orgId || ! in_array((int) $orgId, $userOrgIds, true)) {
                abort(403, 'Anda tidak memiliki akses ke dokumen defisit ini.');
            }
        }

        $amount = (float) ($record->jumlah_defisit ?? 0);
        $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

        $isCash = $record->jenis_pembayaran === \App\Enums\JenisPengembalian::CASH;

        $frekuensi = $record->tanggalFrekuensiPelaksanaanProject;
        $kegiatan = $frekuensi?->tanggalPelaksanaanKegiatan;
        $employeeNama = $frekuensi?->employee?->nama ?? 'PIC';
        $namaKegiatan = $kegiatan?->nama_kegiatan ?? '';
        $namaProgramKerja = $kegiatan?->programKerja?->nama_program_kerja ?? '';
        $unit = $kegiatan?->programKerja?->organization?->nama_organization ?? '';

        // Diterima dari: Yayasan Santo Yakobus (Kwitansi defisit: yayasan yang bayar ke event)
        $diterimaDari = 'YAYASAN SANTO YAKOBUS';

        // Untuk pembayaran: prefix "Defisit Anggaran LPJ" + keterangan kegiatan/program kerja/unit
        $parts = array_filter([$namaKegiatan, $namaProgramKerja, $unit], fn($v) => $v !== '');
        $detail = implode(' - ', $parts);
        $description = $detail !== '' ? "Defisit Anggaran LPJ - {$detail}" : 'Defisit Anggaran LPJ';

        $transferInfo = '';
        if (!$isCash && $record->transferDefisit) {
            $transferInfo = trim(sprintf(
                '%s - %s (a.n. %s)',
                $record->transferDefisit->nama_bank ?? '-',
                $record->transferDefisit->rekening_tujuan ?? '-',
                $record->transferDefisit->atas_nama ?? '-',
            ));
        }

        $tanggalPembayaran = $record->tanggal_pembayaran ?: ($record->created_at?->toDateString() ?? '-');
        $noKwitansi = $record->no_lpj ?? '-';
        // Tanda tangan kwitansi defisit adalah PIC Event
        $namaPic = $employeeNama;

        $pdf = Pdf::loadView('cetak.defisit-receipt', [
            'noKwitansi' => $noKwitansi,
            'diterimaDari' => $diterimaDari,
            'amountText' => $amountText,
            'description' => $description,
            'tanggalPembayaran' => $tanggalPembayaran,
            'amountNumber' => $amount,
            'transferInfo' => $transferInfo,
            'namaPic' => $namaPic,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions(['isPhpEnabled' => true, 'chroot' => public_path()]);

        $pdf->getDomPDF()->setHttpContext(
            stream_context_create([
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ])
        );

        $safeNo = str_replace(['/', '\\'], '-', $noKwitansi);
        return $pdf->stream('Defisit-Receipt-' . $safeNo . '.pdf');
    }
}

