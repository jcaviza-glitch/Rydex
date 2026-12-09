<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\DashboardMetrics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $metrics): View
    {
        return view('admin.dashboard', [
            'fleet' => $metrics->fleet(),
            'pickUps' => $metrics->pickUpsToday(),
            'returns' => $metrics->returnsToday(),
            'overdue' => $metrics->overdue(),
            'pending' => $metrics->pendingOnline(),
            'pendingCount' => $metrics->pendingCount(),
            'revenueThisMonth' => $metrics->revenueThisMonth(),
            'monthlyRevenue' => $metrics->monthlyRevenue(),
            'byStatus' => $metrics->reservationsByStatus(),
            'topMotorcycles' => $metrics->topMotorcycles(),
            'utilisation' => $metrics->utilisation(),
        ]);
    }
}
