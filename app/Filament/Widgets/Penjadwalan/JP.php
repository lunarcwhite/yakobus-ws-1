<?php

namespace App\Filament\Widgets\Penjadwalan;

use App\Models\Kelas;
use App\Traits\HasKelasFilter;
use App\Utils\JpCalculator;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Widgets\Widget;

class JP extends Widget implements HasForms
{
    use InteractsWithForms;
    use HasKelasFilter;

    protected string $view = 'filament.widgets.jp';
    protected string|int|array $columnSpan = 'full';

    public array $data = ['kelas_id' => null];

    public ?Kelas $kelas = null;

    public array $durasi = [
        'sekolah' => null,
        'pembelajaran' => null,
        'istirahat_total' => 0,
        'sekolah_bersih' => null,
        'pembelajaran_bersih' => null,
        'istirahat_rows' => [],
    ];

    public array $kalkulasi = [
        'hari_efektif' => 0,
        'jp_total_sekolah' => 0.0,
        'jp_total_pembelajaran' => 0.0,
        'sisa_jp' => 0.0,
    ];

    public function mount(): void
    {
        $this->form->fill([
            'kelas_id' => $this->getDefaultKelasId(),
        ]);

        $this->loadKelasAndRecalc();
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn() => $this->getKelasOptions())
                ->live()
                ->afterStateUpdated(fn() => $this->loadKelasAndRecalc()),
        ];
    }

    protected function getFormStatePath(): string
    {
        return 'data';
    }

    private function loadKelasAndRecalc(): void
    {
        $this->kelas = $this->resolveKelasFromForm();
        $this->recalculate();
    }

    private function resolveKelasFromForm(): ?Kelas
    {
        $kelasId = $this->data['kelas_id'] ?? null;

        return $kelasId
            ? Kelas::query()->with('jamIstirahat')->find((int) $kelasId)
            : null;
    }

    private function recalculate(): void
    {
        $orgId = $this->getOrgId();

        $result = app(JpCalculator::class)->calcAll($orgId, $this->kelas);

        $this->durasi = $result['durasi'] ?? $this->durasi;
        $this->kalkulasi = $result['kalkulasi'] ?? $this->kalkulasi;
    }
}
