<?php

namespace App\Services;

use App\Models\MessageTemplate;
use App\Models\PengajuanPencairanAnggaran;
use Illuminate\Support\Facades\Crypt;

class WhatsAppUrlGenerator
{
    public static function generate(PengajuanPencairanAnggaran $record, ?string $forceCode = null): ?string
    {
        $employee = $record->tanggalPelaksanaanKegiatan?->employee;
        if (!$employee || !$employee->mobile_phone) {
            return null;
        }

        $code = $forceCode ?? (($record->jenis_pencairan_anggaran === 'Cash')
            ? 'notifikasi_pengambilan_dana'
            : 'notifikasi_transfer_berhasil');

        $template = MessageTemplate::where('code', $code)->first();
        if (!$template) {
            return null;
        }

        $body = $template->body;
        $body = str_replace('{{nama_pic}}', $employee->nama, $body);
        $body = str_replace('{{nama_pengajuan}}', $record->tanggalPelaksanaanKegiatan?->nama_kegiatan, $body);
        $body = str_replace('{{nominal}}', number_format($record->total_pencairan, 0, ',', '.'), $body);

        if ($code === 'notifikasi_pengambilan_dana') {
            $body = str_replace('{{lokasi}}', 'Kantor Keuangan', $body);
            $body = str_replace('{{kontak_person}}', 'Finance & Operation', $body);
        } else {
            $transfer = $record->ifJenisPengajuanPencairanAnggaranIsTransfer;
            $transferExec = $transfer?->pengajuanAnggaranTransfer;

            if ($transfer) {
                $body = str_replace('{{bank}}', $transfer->nama_bank ?? '-', $body);
                $body = str_replace('{{rekening}}', $transfer->no_rekening ?? '-', $body);
                $body = str_replace('{{atas_nama}}', $transfer->atas_nama ?? '-', $body);
            } else {
                $body = str_replace(['{{bank}}', '{{rekening}}', '{{atas_nama}}'], '-', $body);
            }

            if ($transferExec && $transferExec->bukti_transfer) {
                $body .= "\n\nBukti Transfer: " . route('download.bukti', ['token' => Crypt::encryptString($transferExec->id)]);
            }
        }

        $phone = preg_replace('/[^0-9]/', '', $employee->mobile_phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return "https://wa.me/{$phone}?text=" . urlencode($body);
    }
}
