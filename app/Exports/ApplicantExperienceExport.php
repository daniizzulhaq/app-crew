<?php

namespace App\Exports;

use App\Support\ApplicantExperience;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ApplicantExperienceExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private array $entries = []) {}

    public function array(): array
    {
        return array_map(fn ($entry) => array_map(
            fn ($key) => $entry[$key] ?? '', array_keys(ApplicantExperience::COLUMNS)
        ), $this->entries);
    }

    public function headings(): array
    {
        return array_values(ApplicantExperience::COLUMNS);
    }

    public function title(): string
    {
        return 'Experience Summary';
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'E7EEF6']]]];
    }
}
