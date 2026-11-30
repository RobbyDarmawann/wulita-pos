<?php

declare(strict_types=1);

namespace App\Exports;

use App\Actions\Report\BuildRedemptionReport;
use App\Actions\Report\ResolveReportDateRange;
use App\Exports\Concerns\StylesReportTable;
use App\Models\Redemption;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

// Kelas ekspor terpisah untuk Laporan Penukaran Poin sesuai Bagian 2 SKILL.md dan K17.
class RedemptionReportExport extends DefaultValueBinder implements
    FromCollection,
    ShouldAutoSize,
    WithColumnFormatting,
    WithCustomValueBinder,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithTitle
{
    use StylesReportTable;
    public function __construct(
        private readonly CarbonImmutable $start,
        private readonly CarbonImmutable $end,
    ) {
    }

    /**
     * @return Collection<int, Redemption>
     */
    public function collection(): Collection
    {
        return app(BuildRedemptionReport::class)->baseQuery($this->start, $this->end)->get();
    }

    public function title(): string
    {
        return 'Laporan Penukaran';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Kode Voucher',
            'Waktu Proses (WITA)',
            'Member',
            'Produk',
            'Poin Terpakai',
            'Kasir Pemroses',
        ];
    }

    /**
     * @param  Redemption  $row
     * @return list<int|string>
     */
    public function map(mixed $row): array
    {
        $productLabel = $row->variant
            ? $row->product->name . ' — ' . $row->variant->name
            : $row->product->name;

        $processedLabel = $row->processed_at
            ? $row->processed_at->timezone(ResolveReportDateRange::TIMEZONE)->translatedFormat('d F Y H:i')
            : '-';

        return [
            $row->code,
            $processedLabel,
            $row->member->name,
            $productLabel,
            (int) $row->points_spent,
            $row->cashier?->name ?? '-',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'E' => '#,##0',
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        // Netralkan awalan formula spreadsheet pada teks input pengguna tanpa mengubah kolom angka (K17).
        if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
