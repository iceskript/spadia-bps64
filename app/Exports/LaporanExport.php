<?php

namespace App\Exports;

use App\Support\LaporanColumns;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport implements FromCollection, WithHeadings, WithStyles
{
    private readonly Collection $data;

    public function __construct(
        array|Collection $data,
        private readonly string $jenis,
    ) {
        $this->data = collect($data);
    }

    public function collection(): Collection
    {
        $keys = array_keys(LaporanColumns::for($this->jenis));

        return $this->data->map(fn (array|object $row) => collect($keys)
            ->map(fn (string $key) => data_get($row, $key)));
    }

    public function headings(): array
    {
        return array_values(LaporanColumns::for($this->jenis));
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));
        $lastRow = max($sheet->getHighestDataRow(), 1);

        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFEFEFEF'],
                ],
            ],
            "A1:{$lastColumn}{$lastRow}" => [
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ],
        ];
    }
}
