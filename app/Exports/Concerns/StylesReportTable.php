<?php

declare(strict_types=1);

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Menyatukan gaya visual tabel Excel (judul amber Wulita, garis tepi tipis, isi putih) di satu tempat.
trait StylesReportTable
{
    // Nilai RGB mengikuti token --wulita-primary, --wulita-surface, --wulita-dark, & --wulita-border-strong.
    private const string HEADER_FILL_RGB = 'B45309';

    private const string SURFACE_WHITE_RGB = 'FFFFFF';

    private const string TEXT_DARK_RGB = '2D241E';

    private const string BORDER_RGB = 'D6C7B2';

    /**
     * @return array<string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastCol = $sheet->getHighestColumn(1);
        $lastRow = max(1, $sheet->getHighestRow());
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray($this->tableBorderStyle());

        $styles = [
            "A1:{$lastCol}1" => $this->headerRowStyle(),
        ];

        if ($lastRow >= 2) {
            $styles["A2:{$lastCol}{$lastRow}"] = $this->dataRowsStyle();
        }

        return $styles;
    }

    /**
     * @return array<string, mixed>
     */
    private function tableBorderStyle(): array
    {
        return [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::BORDER_RGB],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function headerRowStyle(): array
    {
        return [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::HEADER_FILL_RGB],
            ],
            'font' => [
                'bold' => true,
                'color' => ['rgb' => self::SURFACE_WHITE_RGB],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataRowsStyle(): array
    {
        return [
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::SURFACE_WHITE_RGB],
            ],
            'font' => [
                'bold' => false,
                'color' => ['rgb' => self::TEXT_DARK_RGB],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
    }
}
