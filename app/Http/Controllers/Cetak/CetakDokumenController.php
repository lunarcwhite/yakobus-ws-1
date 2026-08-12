<?php

namespace App\Http\Controllers\Cetak;

use App\Http\Controllers\Controller;
use App\Models\ProgramKerja;
use App\Models\PengajuanAnggaranDiterima;
use App\Models\PengajuanAnggaranDiambil;
use App\Models\GroupCek;
use App\Models\PengajuanPencairanAnggaran;
use App\Models\BuktiPenerimaan;
use App\Models\CashIn;
use App\Utils\Formater\FormatTerbilang;
use Barryvdh\DomPDF\Facade\Pdf;

class CetakDokumenController extends Controller
{
    public function cetakAnggaran(ProgramKerja $record)
    {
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
        $record->load([
            'pengajuanAnggaranDiambil',
            'pengajuanPencairanAnggaran.programKerja',
        ]);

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
        $record->load([
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
        ]);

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
        $record->load([
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran'
        ]);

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
        $record->load([
            'tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
            'ifJenisPengajuanPencairanAnggaranIsTransfer.pengajuanAnggaranTransfer',
        ]);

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
        $record->load([
            'cashIns.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'cashIns.transferCashIn',
        ]);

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
        $record->load([
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'tanggalFrekuensiPelaksanaanProject.employee',
            'transferCashIn',
            'buktiPenerimaan',
        ]);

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
}
