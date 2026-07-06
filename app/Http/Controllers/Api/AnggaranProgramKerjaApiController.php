<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnggaranProgramKerja;
use Illuminate\Http\Request;
use App\Utils\Formater\FormatAngkaJadiMataUang;

class AnggaranProgramKerjaApiController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = AnggaranProgramKerja::with([
                'itemAnggaran',
                'satuanKuantitas',
                'satuanFrekuensi',
                'satuanVolume',
                'sumberDana',
                'updateAnggaranProgramKerja.sumberDana',
                'updateAnggaranProgramKerja.satuanKuantitas',
                'updateAnggaranProgramKerja.satuanFrekuensi',
                'updateAnggaranProgramKerja.satuanVolume',
            ]);

            $isSynced = true;
            if ($request->filled('id_tanggal_pelaksanaan_kegiatan')) {
                $eventId = $request->id_tanggal_pelaksanaan_kegiatan;
                $query->where('id_tanggal_pelaksanaan_kegiatan', $eventId);

                $isSynced = \App\Models\LinimasaProgramKerja::where('id_tanggal_pelaksanaan_kegiatan', $eventId)
                    ->where('kegiatan', 'Sinkronisasi budget event')
                    ->whereNotNull('aktual_selesai')
                    ->exists();
            }

            $data = $query->get();

            $mapped = $data->map(function ($record) use ($isSynced) {
                $original = $record->updateAnggaranProgramKerja;

                // Q1 Quantity
                $q1Description = null;
                $q1Color = null;
                if ($original !== null && $record->q1_kuantitas != $original->q1_kuantitas) {
                    $q1Description = "Desain: {$original->q1_kuantitas} " . optional($original->satuanKuantitas)->satuan_kuantitas;
                    $q1Color = '#f59e0b';
                }

                // Q2 Frequency
                $q2Description = null;
                $q2Color = null;
                if ($original !== null && $record->q2_frekuensi != $original->q2_frekuensi) {
                    $q2Description = "Desain: {$original->q2_frekuensi} " . optional($original->satuanFrekuensi)->satuan_frekuensi;
                    $q2Color = '#f59e0b';
                }

                // Q3 Volume
                $q3Description = null;
                $q3Color = null;
                if ($original !== null && $record->q3_volume != $original->q3_volume) {
                    $q3Description = "Desain: {$original->q3_volume} " . optional($original->satuanVolume)->satuan_volume;
                    $q3Color = '#f59e0b';
                }

                // Harga Satuan
                $hargaDescription = null;
                $hargaColor = null;
                if ($original !== null && $record->harga_satuan != $original->harga_satuan) {
                    $hargaDescription = "Desain: " . FormatAngkaJadiMataUang::rupiah($original->harga_satuan);
                    $hargaColor = '#f59e0b';
                } else {
                    $itemAnggaran = $record->itemAnggaran;
                    $standarRate = $itemAnggaran ? (float) $itemAnggaran->budget_item_anggaran : 0.0;
                    $rate = (float) $record->harga_satuan;
                    
                    if ($itemAnggaran && $standarRate != $rate && $standarRate != 0.0) {
                        $persentasePerubahan = (($rate - $standarRate) / $standarRate) * 100;
                        $rate_formatted = FormatAngkaJadiMataUang::rupiah($rate);
                        $standarRate_formatted = FormatAngkaJadiMataUang::rupiah($standarRate);
                        $percent_formatted = round($persentasePerubahan, 2) . '%';
                        $hargaDescription = "💡 Customized rate: {$rate_formatted} | Standar rate: {$standarRate_formatted} | Perubahan: {$percent_formatted}";
                    }
                }

                // Sumber Dana
                $sumberDanaDescription = null;
                $sumberDanaColor = '#3b82f6';
                if ($original !== null && $record->id_sumber_dana != $original->id_sumber_dana) {
                    $sumberDanaDescription = "Desain: " . optional($original->sumberDana)->sumber_dana;
                    $sumberDanaColor = '#f59e0b';
                }

                // Total Budget Line
                $originalBudget = optional($original)->total_budget_line;
                $currentBudget = $record->total_budget_line;
                $budgetDescription = null;
                $budgetColor = null;

                if ($original) {
                    if ($originalBudget !== null && $currentBudget != $originalBudget) {
                        $persentase = 0;
                        if ($originalBudget > 0) {
                            $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                        }
                        $simbol = $persentase > 0 ? "+" : "";
                        $teksPersentase = $simbol . round($persentase, 1) . "%";
                        $formatAsli = FormatAngkaJadiMataUang::rupiah($originalBudget);
                        $budgetDescription = "Desain: {$formatAsli} ({$teksPersentase})";
                    }
                } else {
                    $budgetDescription = $isSynced ? "Budget line baru" : null;
                }

                if ($originalBudget > 0) {
                    $persentase = (($currentBudget - $originalBudget) / $originalBudget) * 100;
                    if ($persentase > 20) {
                        $budgetColor = '#ef4444';
                    } elseif ($currentBudget != $originalBudget) {
                        $budgetColor = '#f59e0b';
                    }
                }

                return [
                    'id' => $record->id,
                    'item_anggaran' => [
                        'id' => $record->id_item_anggaran,
                        'nama' => optional($record->itemAnggaran)->nama_item_anggaran,
                        'keterangan' => $record->keterangan ?? '',
                    ],
                    'q1_kuantitas' => [
                        'formatted' => "{$record->q1_kuantitas} " . optional($record->satuanKuantitas)->satuan_kuantitas,
                        'description' => $q1Description,
                        'color' => $q1Color,
                    ],
                    'q2_frekuensi' => [
                        'formatted' => "{$record->q2_frekuensi} " . optional($record->satuanFrekuensi)->satuan_frekuensi,
                        'description' => $q2Description,
                        'color' => $q2Color,
                    ],
                    'q3_volume' => [
                        'formatted' => "{$record->q3_volume} " . optional($record->satuanVolume)->satuan_volume,
                        'description' => $q3Description,
                        'color' => $q3Color,
                    ],
                    'harga_satuan' => [
                        'formatted' => FormatAngkaJadiMataUang::rupiah($record->harga_satuan),
                        'description' => $hargaDescription,
                        'color' => $hargaColor,
                    ],
                    'sumber_dana' => [
                        'id' => $record->id_sumber_dana,
                        'nama' => optional($record->sumberDana)->sumber_dana,
                        'description' => $sumberDanaDescription,
                        'color' => $sumberDanaColor,
                    ],
                    'total_budget' => [
                        'formatted' => FormatAngkaJadiMataUang::rupiah($record->total_budget_line),
                        'description' => $budgetDescription,
                        'color' => $budgetColor,
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Successfully retrieved anggaran program kerja list.',
                'data' => $mapped,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve anggaran program kerja: ' . $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }
}
