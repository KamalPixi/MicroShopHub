<?php

namespace App\Livewire\Admin;

use App\Models\Currency;
use App\Services\Admin\AdminReportService;
use Carbon\Carbon;
use Livewire\Component;

class Reports extends Component
{
    public string $preset = 'month';
    public string $customFrom = '';
    public string $customTo = '';
    public string $currencySymbol = '€';
    public array $report = [];

    public function mount(AdminReportService $reportService): void
    {
        $this->currencySymbol = Currency::getActive()->symbol;
        $this->customFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->customTo = Carbon::now()->format('Y-m-d');
        $this->loadReport($reportService);
    }

    public function setPreset(string $preset, AdminReportService $reportService): void
    {
        if (! in_array($preset, ['today', '7days', 'month', '30days', 'all', 'custom'], true)) {
            return;
        }

        $this->preset = $preset;
        $this->loadReport($reportService);
    }

    public function applyCustomRange(AdminReportService $reportService): void
    {
        $this->preset = 'custom';
        $this->loadReport($reportService);
    }

    public function exportCsv(AdminReportService $reportService)
    {
        return $reportService->streamOrdersCsv(
            $this->preset,
            $this->preset === 'custom' ? $this->customFrom : null,
            $this->preset === 'custom' ? $this->customTo : null
        );
    }

    protected function loadReport(AdminReportService $reportService): void
    {
        $this->report = $reportService->buildReport(
            $this->preset,
            $this->preset === 'custom' ? $this->customFrom : null,
            $this->preset === 'custom' ? $this->customTo : null
        );
    }

    public function render()
    {
        return view('livewire.admin.reports');
    }
}
