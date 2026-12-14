<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;

class FinancialReportExport
{
    protected $reportData;

    public function __construct($reportData)
    {
        $this->reportData = $reportData;
    }

    public function view(): View
    {
        return view('admin.exports.financial_report', ['data' => $this->reportData]);
    }

    public function toHtml(): string
    {
        return $this->view()->render();
    }
}
