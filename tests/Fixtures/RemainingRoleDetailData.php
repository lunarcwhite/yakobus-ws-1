<?php

namespace Tests\Fixtures;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

final class RemainingRoleDetailData
{
    public const NAME = 'Pendampingan dan Pengembangan Kompetensi Peserta Didik Lintas Unit Sepanjang Tahun Pelajaran';
    public const REFERENCE = 'REFERENSIABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    public static function activity(): Activity
    {
        $record = (new Activity)->setRawAttributes([
            'id' => 1, 'description' => self::NAME, 'event' => 'updated', 'log_name' => 'default',
            'subject_type' => \App\Models\Organization::class, 'subject_id' => 1,
            'created_at' => '2026-10-23 10:30:00',
            'properties' => json_encode(['old' => ['nama_organization_full' => 'Nama Sebelumnya'], 'attributes' => ['nama_organization_full' => self::REFERENCE]]),
        ]);
        return $record->setRelation('causer', (new User)->setRawAttributes(['name' => self::NAME]));
    }

    public static function monitoring(string $type): array
    {
        $item = [
            'nama_proker' => self::NAME, 'kode_proker' => 'PR-001', 'unit' => self::REFERENCE,
            'status_color' => 'success', 'status' => 'Selesai', 'total_event' => '4 Event', 'capaian_pct' => '75%',
            'nama_kegiatan' => self::NAME, 'program_kerja' => self::NAME, 'frekuensi' => 'Sekali',
            'jadwal_display' => '23 Oktober 2026', 'fase_color' => 'success', 'fase' => 'Pelaksanaan',
            'progress_pct' => 75, 'progress_raw' => '75%', 'indikator' => self::NAME, 'kode_outcome' => 'OC-001',
            'aktual' => '3', 'output_kunci' => self::NAME, 'target' => '4', 'url' => '/admin/program-kerjas/10',
            'tanggal_display' => '23 Oktober 2026', 'terdaftar' => 40, 'hadir' => 30, 'kehadiran_pct' => '75%',
            'deskripsi' => self::NAME, 'count' => 4, 'percentage' => 75, 'color' => 'success',
            'nama' => self::NAME, 'nama_pegawai' => self::NAME, 'peran' => self::NAME, 'proker' => self::NAME,
            'unit_pegawai' => self::REFERENCE, 'involvement_label' => 'Panitia', 'is_own' => true,
        ];
        return [
            'type' => $type, 'projects' => [$item], 'events' => [$item], 'outcomes' => [$item],
            'outputs' => [$item], 'partisipasi' => [$item], 'phase_breakdown' => [$item],
            'events_by_phase' => [$item], 'top_employees' => [$item], 'panitia_list' => [$item],
        ];
    }

    public static function evaluation(): array
    {
        $data = (new ModalTableActionsComponent)->drilldownData();
        foreach ($data['items'] as &$item) {
            $item['nama_kegiatan'] = self::NAME;
            $item['nama_proker'] = self::NAME;
            $item['unit'] = self::REFERENCE;
        }
        unset($item);
        return $data;
    }
}
