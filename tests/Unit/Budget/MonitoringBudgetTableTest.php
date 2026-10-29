<?php

namespace Tests\Unit\Budget;

use App\Filament\Widgets\Anggaran\MonitoringBudget;
use App\Models\Organization;
use App\Models\ProgramKerja;
use App\Models\TanggalPelaksanaanKegiatan;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class MonitoringBudgetTableTest extends TestCase
{
    public function test_monitoring_budget_has_grouping_and_columns(): void
    {
        $widget = new MonitoringBudget();
        $table = $widget->getTable();

        // 1. Grouping verification
        $group = $table->getDefaultGroup();
        $this->assertNotNull($group);
        $this->assertEquals('project_name', $group->getId());
        $this->assertTrue($group->isCollapsible());

        // 2. Columns verification
        $columns = $table->getColumns();
        $this->assertArrayHasKey('programKerja.organization.nama_organization', $columns);
        $this->assertEquals('Unit/ Divisi', $columns['programKerja.organization.nama_organization']->getLabel());

        $this->assertArrayHasKey('nama_kegiatan', $columns);
        $this->assertEquals('Nama Project / Event', $columns['nama_kegiatan']->getLabel());

        $this->assertArrayHasKey('budget_desain', $columns);
        $this->assertEquals('Design Budget', $columns['budget_desain']->getLabel());

        $this->assertArrayHasKey('budget_perencanaan', $columns);
        $this->assertEquals('Planning Budget', $columns['budget_perencanaan']->getLabel());

        $this->assertArrayHasKey('budget_persiapan', $columns);
        $this->assertEquals('Preparation Budget', $columns['budget_persiapan']->getLabel());

        $this->assertArrayHasKey('budget_pelaporan', $columns);
        $this->assertEquals('LPJ', $columns['budget_pelaporan']->getLabel());

        $this->assertArrayHasKey('penyerapan', $columns);
        $this->assertEquals('Serapan LPJ', $columns['penyerapan']->getLabel());
        $this->assertStringContainsString('Reporting', $columns['penyerapan']->getTooltip());

        // 3. ColumnGroup verification
        $this->assertTrue($table->hasColumnGroups());
        $columnGroups = $table->getColumnGroups();
        $this->assertArrayHasKey('Reporting Budget', $columnGroups);

        $reportingGroup = $columnGroups['Reporting Budget'];
        $this->assertInstanceOf(ColumnGroup::class, $reportingGroup);
        $groupColumns = $reportingGroup->getColumns();
        $this->assertArrayHasKey('budget_pelaporan', $groupColumns);
        $this->assertArrayHasKey('penyerapan', $groupColumns);
    }

    public function test_penyerapan_closure_calculation(): void
    {
        $widget = new MonitoringBudget();
        $table = $widget->getTable();
        $columns = $table->getColumns();
        $penyerapanColumn = $columns['penyerapan'];

        // Case 1: Planning 0 -> Penyerapan 0
        $event1 = new TanggalPelaksanaanKegiatan();
        $event1->id = 1;
        $event1->budget_perencanaan = 0;
        $event1->budget_honor = 0;
        $event1->budget_realisasi = 0;
        $state1 = $penyerapanColumn->record($event1)->getState();
        $this->assertEquals(0.0, $state1);

        // Case 2: Planning 10.000.000, LPJ 5.000.000 -> Penyerapan 50%
        $event2 = new TanggalPelaksanaanKegiatan();
        $event2->id = 2;
        $event2->budget_perencanaan = 10000000;
        $event2->budget_honor = 2000000;
        $event2->budget_realisasi = 3000000;
        $state2 = $penyerapanColumn->record($event2)->getState();
        $this->assertEquals(50.0, $state2);

        // Format state check
        $formatted = $penyerapanColumn->formatState($state2);
        $this->assertEquals('50,0%', $formatted);
    }

    public function test_group_title_and_description_closures_execute_safely(): void
    {
        $widget = new MonitoringBudget();
        $table = $widget->getTable();
        $group = $table->getDefaultGroup();

        $event = new TanggalPelaksanaanKegiatan();
        $event->project_name = 'Admission - School Event Pipeline';

        $title = $group->getTitle($event);
        $this->assertEquals('Admission - School Event Pipeline', $title);

        // Record without programKerja relation loaded
        $description = $group->getDescription($event, $title);
        $this->assertNull($description);
    }

    public function test_group_description_renders_project_totals_from_cache(): void
    {
        $widget = new class extends MonitoringBudget {
            public function setTestCache(int $prokerId, array $totals): void
            {
                $this->projectBudgetCache[$prokerId] = $totals;
            }
        };

        $widget->setTestCache(10, [
            'desain' => 50000000.12345,
            'planning' => 60000000,
            'persiapan' => 30000000,
            'lpj' => 45000000,
            'penyerapan' => 75.0,
        ]);

        $table = $widget->getTable();
        $group = $table->getDefaultGroup();

        $proker = new ProgramKerja();
        $proker->id = 10;
        $proker->nama_program_kerja = 'Admission - School Event Pipeline';
        $org = new Organization();
        $org->nama_organization = 'Unit MMP';
        $proker->setRelation('organization', $org);

        $event = new TanggalPelaksanaanKegiatan();
        $event->id = 1;
        $event->id_program_kerja = 10;
        $event->setRelation('programKerja', $proker);

        $desc = $group->getDescription($event, 'Admission - School Event Pipeline');
        $this->assertInstanceOf(HtmlString::class, $desc);
        $html = (string) $desc;
        $this->assertStringContainsString('Unit: Unit MMP', $html);
        $this->assertStringContainsString('Rp 50.000.000,12', $html);
        $this->assertStringContainsString('Design:', $html);
        $this->assertStringContainsString('Reporting:', $html);
        $this->assertStringContainsString('Rp 60.000.000', $html);
        $this->assertStringContainsString('Rp 30.000.000', $html);
        $this->assertStringContainsString('Rp 45.000.000', $html);
        $this->assertStringContainsString('75,0%', $html);
    }
}
