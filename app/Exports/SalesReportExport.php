<?php

declare(strict_types=1);

namespace App\Exports;

use App\Actions\Report\BuildSalesReport;
use App\Actions\Report\ResolveReportDateRange;
use App\Exports\Concerns\StylesReportTable;
use App\Models\Transaction;
use App\Models\TransactionItem;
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

// Satu kelas ekspor khusus Laporan Penjualan sesuai Bagian 2 SKILL.md, S4, dan K17.
class SalesReportExport extends DefaultValueBinder implements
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
     * @return Collection<int, Transaction>
     */
    public function collection(): Collection
    {
        return app(BuildSalesReport::class)->baseQuery($this->start, $this->end)->get();
    }

    public function title(): string
    {
        return 'Laporan Penjualan';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Kode Transaksi',
            'Waktu (WITA)',
            'Kasir',
            'Pelanggan',
            'Produk',
            'Jumlah Item',
            'Metode Bayar',
            'Total (Rp)',
        ];
    }

    /**
     * @param  Transaction  $row
     * @return list<int|string>
     */
    public function map(mixed $row): array
    {
        $itemsText = $row->items
            ->map(fn (TransactionItem $item): string => $item->displayName() . ' (x' . $item->qty . ')')
            ->implode(', ');

        $timeLabel = $row->created_at
            ->timezone(ResolveReportDateRange::TIMEZONE)
            ->translatedFormat('d F Y H:i');

        return [
            $row->code,
            $timeLabel,
            $row->cashier->name,
            $row->member?->name ?? 'Umum',
            $itemsText,
            (int) $row->items->sum('qty'),
            $row->payment_method->label(),
            (int) $row->total,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        // Kolom angka & uang disimpan numerik terformat ribuan tanpa teks "Rp" (S4).
        return [
            'F' => '#,##0',
            'H' => '#,##0',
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
