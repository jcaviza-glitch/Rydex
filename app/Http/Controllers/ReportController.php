<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Queries\Reports;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(ReportRequest $request, Reports $reports): View
    {
        $from = $request->from();
        $to = $request->to();
        $report = $request->report();

        return view('reports.index', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'data' => $report === 'rentals' ? $reports->rentals($from, $to) : $reports->revenue($from, $to),
        ]);
    }
}
