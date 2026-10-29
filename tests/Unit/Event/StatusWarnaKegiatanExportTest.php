<?php

namespace Tests\Unit\Event;

use App\Exports\StatusWarnaKegiatanExport;
use App\Models\TanggalPelaksanaanKegiatan;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Sheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class StatusWarnaKegiatanExportTest extends TestCase
{
    public function test_missing_relations_remain_blank_and_formula_like_names_are_text(): void
    {
        $event = new TanggalPelaksanaanKegiatan();
        $event->forceFill(['id' => 27, 'nama_kegiatan' => '=1+1']);
        foreach (['statusWarnaKegiatan', 'programKerja', 'employee'] as $relation) {
            $event->setRelation($relation, null);
        }
        $export = new StatusWarnaKegiatanExport(TanggalPelaksanaanKegiatan::query());
        $row = $export->map($event);
        $this->assertSame(['=1+1', null, '27', null, null, null, null, null, null], $row);

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $export->bindValue($sheet->getCell('A2'), $row[0]);
        $export->bindValue($sheet->getCell('C2'), $row[2]);
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertSame('=1+1', $sheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());

        $sheet->fromArray($export->headings(), null, 'A1');
        ($export->registerEvents()[AfterSheet::class])(new AfterSheet(new Sheet($sheet), $export));
        $this->assertSame('C2', $sheet->getFreezePane());
        $this->assertSame('A1:I2', $sheet->getAutoFilter()->getRange());
        $this->assertSame('list', $sheet->getCell('B2')->getDataValidation()->getType());
        $this->assertTrue($sheet->getCell('B2')->getDataValidation()->getAllowBlank());
        $this->assertStringContainsString('ABU-ABU - False Conflict', $sheet->getCell('B2')->getDataValidation()->getFormula1());
    }
}
