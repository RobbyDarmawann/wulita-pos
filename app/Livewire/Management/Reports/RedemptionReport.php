<?php

declare(strict_types=1);

namespace App\Livewire\Management\Reports;

use App\Actions\Report\BuildRedemptionReport;
use App\Actions\Report\ResolveReportDateRange;
use App\Exports\RedemptionReportExport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Title('Laporan Penukaran')]
class RedemptionReport extends Component
{
    use WithPagination;

    public string $startDate = '';

    public string $endDate = '';

    #[Locked]
    public string $appliedStartDate = '';

    #[Locked]
    public string $appliedEndDate = '';

    public function mount(): void
    {
        $this->authorize('access-owner-area');
        $now = CarbonImmutable::now(ResolveReportDateRange::TIMEZONE);

        $this->startDate = $now->startOfMonth()->toDateString();
        $this->endDate = $now->toDateString();
        $this->appliedStartDate = $this->startDate;
        $this->appliedEndDate = $this->endDate;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:startDate'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'startDate.required' => 'Tanggal mulai wajib diisi.',
            'startDate.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'endDate.required' => 'Tanggal akhir wajib diisi.',
            'endDate.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'endDate.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ];
    }

    public function applyFilter(ResolveReportDateRange $resolver): void
    {
        $this->authorize('access-owner-area');
        $validated = $this->validate();
        $resolver->execute($validated['startDate'], $validated['endDate']);

        $this->appliedStartDate = $validated['startDate'];
        $this->appliedEndDate = $validated['endDate'];
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->authorize('access-owner-area');
        $now = CarbonImmutable::now(ResolveReportDateRange::TIMEZONE);

        $this->startDate = $now->startOfMonth()->toDateString();
        $this->endDate = $now->toDateString();
        $this->appliedStartDate = $this->startDate;
        $this->appliedEndDate = $this->endDate;
        $this->resetValidation();
        $this->resetPage();
    }

    public function exportExcel(ResolveReportDateRange $resolver): BinaryFileResponse
    {
        $this->authorize('access-owner-area');
        [$start, $end] = $resolver->execute($this->appliedStartDate, $this->appliedEndDate);
        $fileName = "laporan-penukaran-{$this->appliedStartDate}-sd-{$this->appliedEndDate}.xlsx";

        return Excel::download(new RedemptionReportExport($start, $end), $fileName);
    }

    public function render(ResolveReportDateRange $resolver, BuildRedemptionReport $builder): View
    {
        $this->authorize('access-owner-area');
        [$start, $end] = $resolver->execute($this->appliedStartDate, $this->appliedEndDate);
        $report = $builder->execute($start, $end);

        return view('livewire.management.reports.redemption-report', [
            'summary' => $report['summary'],
            'redemptions' => $report['query']->paginate(15),
            'periodLabel' => $start->translatedFormat('d F Y') . ' – ' . $end->translatedFormat('d F Y'),
        ]);
    }
}
