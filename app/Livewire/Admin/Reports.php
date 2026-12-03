<?php

namespace App\Livewire\Admin;

use App\Models\Currency;
use App\Services\Admin\AdminReportService;
use Carbon\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Reports extends Component
{
    #[Locked]
    public string $preset = 'month';
    public string $customFrom = '';
    public string $customTo = '';
    #[Locked]
    public string $appliedFrom = '';
    #[Locked]
    public string $appliedTo = '';
    public string $currencyCode = '';
    #[Locked]
    public array $report = [];

    public function mount(AdminReportService $reports): void
    {
        $this->currencyCode = Currency::getActive()->code;
        $this->customFrom = Carbon::now()->startOfMonth()->toDateString();
        $this->customTo = Carbon::today()->toDateString();
        $this->loadReport($reports);
    }

    public function setPreset(string $preset, AdminReportService $reports): void
    {
        if (in_array($preset, ['today', '7days', 'month', '30days', 'all'], true)) {
            $this->preset = $preset;
            $this->loadReport($reports);
        }
    }

    public function applyCustomRange(AdminReportService $reports): void
    {
        $this->validate($this->dateRules());
        $this->appliedFrom = $this->customFrom;
        $this->appliedTo = $this->customTo;
        $this->preset = 'custom';
        $this->loadReport($reports);
    }

    public function updatedCurrencyCode(AdminReportService $reports): void
    {
        $this->loadReport($reports);
    }

    public function exportCsv(AdminReportService $reports)
    {
        return $reports->streamOrdersCsv(...$this->filters());
    }

    public function exportLedgerCsv(AdminReportService $reports)
    {
        return $reports->streamLedgerCsv(...$this->filters());
    }

    protected function loadReport(AdminReportService $reports): void
    {
        $this->report = $reports->buildReport(...$this->filters());
    }

    protected function filters(): array
    {
        if ($this->currencyCode !== Currency::getActive()->code) {
            $this->validate(['currencyCode' => 'required|string|exists:currencies,code']);
        }
        return [$this->preset, $this->appliedFrom, $this->appliedTo, $this->currencyCode];
    }

    protected function dateRules(): array
    {
        return [
            'customFrom' => 'required|date_format:Y-m-d',
            'customTo' => 'required|date_format:Y-m-d|after_or_equal:customFrom',
        ];
    }

    public function render()
    {
        $currencies = Currency::orderBy('code')->pluck('symbol', 'code');
        $currencies->put(Currency::getActive()->code, Currency::getActive()->symbol);
        $currencySymbol = $this->currencyCode.' ';

        return view('livewire.admin.reports', compact('currencies', 'currencySymbol'));
    }
}
