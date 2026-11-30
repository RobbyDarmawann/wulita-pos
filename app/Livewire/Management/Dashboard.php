<?php

declare(strict_types=1);

namespace App\Livewire\Management;

use App\Actions\Report\BuildOwnerDashboardMetrics;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(BuildOwnerDashboardMetrics $builder): View
    {
        $this->authorize('access-owner-area');
        $metrics = $builder->execute();

        return view('livewire.management.dashboard', [
            'metrics' => $metrics,
            'chartLabels' => array_column($metrics['dailyRevenue'], 'shortLabel'),
            'chartFullLabels' => array_column($metrics['dailyRevenue'], 'fullLabel'),
            'chartValues' => array_column($metrics['dailyRevenue'], 'revenue'),
        ]);
    }
}
