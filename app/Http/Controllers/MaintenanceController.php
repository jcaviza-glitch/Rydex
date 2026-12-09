<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\MaintenanceException;
use App\Http\Requests\CompleteMaintenanceRequest;
use App\Http\Requests\StartMaintenanceRequest;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(private readonly MaintenanceService $maintenance) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MaintenanceLog::class);

        $filters = array_filter([
            'status' => in_array($request->query('status'), ['open', 'completed'], true) ? $request->query('status') : null,
            'q' => $request->string('q')->trim()->toString() ?: null,
        ]);

        return view('maintenance.index', [
            'logs' => MaintenanceLog::with('motorcycle')->filter($filters)->paginate(20)->withQueryString(),
            'totalCost' => (float) MaintenanceLog::filter($filters)->reorder()->sum('cost'),
            'openCount' => MaintenanceLog::open()->count(),
            'filters' => $filters,
        ]);
    }

    public function store(StartMaintenanceRequest $request, Motorcycle $motorcycle): RedirectResponse
    {
        try {
            $this->maintenance->open($motorcycle, $request->validated('description'), $request->user(), $request->startedOn(), $request->validated('cost'));
        } catch (MaintenanceException $e) {
            return redirect()->route('motorcycles.show', $motorcycle)->with('error', $e->getMessage());
        }

        $message = "{$motorcycle->plate_number} is in maintenance.";
        $upcoming = Reservation::forMotorcycle($motorcycle)->upcoming()->count();
        if ($upcoming > 0) {
            $message .= " It has {$upcoming} upcoming ".Str::plural('booking', $upcoming)
                .', which cannot be checked out until the work is done.';
        }

        return redirect()->route('motorcycles.show', $motorcycle)->with('success', $message);
    }

    public function complete(CompleteMaintenanceRequest $request, MaintenanceLog $maintenanceLog): RedirectResponse
    {
        $motorcycle = $maintenanceLog->motorcycle;

        try {
            $this->maintenance->close($maintenanceLog, $request->user(), $request->completedOn(), $request->validated('cost'));
        } catch (MaintenanceException $e) {
            return redirect()->route('motorcycles.show', $motorcycle)->with('error', $e->getMessage());
        }

        return redirect()->route('motorcycles.show', $motorcycle)->with('success', "{$motorcycle->plate_number} is back in service.");
    }
}
