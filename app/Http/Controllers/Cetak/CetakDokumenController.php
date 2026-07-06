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
            'pengajuanPencairanAnggaran.tanggalPelaksanaanKegiatan.programKerja',
            'pengajuanPencairanAnggaran.tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja',
            'pengajuanPencairanAnggaran.rincianItemPencairanAnggaran.anggaranProgramKerja.itemAnggaran.kategoriItemAnggaran',
        ]);

        $parent = $record->pengajuanPencairanAnggaran;

        $amount = $record->jumlah_anggaran_yang_diambil ?? 0;
        $amountText = strtoupper(FormatTerbilang::make($amount)) . ' RUPIAH';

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
        $fullDescription = count($uraianItems) > 0 ? implode(', ', $uraianItems) : '-';

        $tanggalDiambilPIC = $record->tanggal_diambil ?? '-';
        $namaYangMengambil = $record->nama_yang_mengambil ?? '-';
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

        $safeNo = str_replace(['/', '\\'], '-', $record->no_bukti ?? 'draft');
        return $pdf->stream('Receipt-' . $safeNo . '.pdf');
    }

    public function cetakCashIn(CashIn $record)
    {
        $record->load([
            'tanggalFrekuensiPelaksanaanProject.tanggalPelaksanaanKegiatan.programKerja.organization',
            'transferCashIn',
            'buktiPenerimaan',
        ]);

        $pdf = Pdf::loadView('cetak.cash-in-receipt', ['record' => $record])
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

        return $pdf->stream('CashIn-Receipt-' . $record->id . '.pdf');
    }
}
