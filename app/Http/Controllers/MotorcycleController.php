<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MotorcycleType;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\MotorcycleRequest;
use App\Models\Motorcycle;
use App\Services\MotorcycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MotorcycleController extends Controller
{
    public function __construct(private readonly MotorcycleService $motorcycles) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Motorcycle::class);

        $filters = $request->only(['q', 'type', 'status']);

        return view('motorcycles.index', [
            'motorcycles' => Motorcycle::filter($filters)->paginate(20)->withQueryString(),
            'filters' => $filters,
            'types' => MotorcycleType::options(),
            'statuses' => Motorcycle::statusFilterOptions(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Motorcycle::class);

        return view('motorcycles.create', [
            'motorcycle' => new Motorcycle,
            'types' => MotorcycleType::options(),
        ]);
    }

    public function store(MotorcycleRequest $request): RedirectResponse
    {
        $motorcycle = $this->motorcycles->create($request->motorcycleData(), $request->file('photo'));

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', "{$motorcycle->plate_number} added to the fleet.");
    }

    public function show(Motorcycle $motorcycle): View
    {
        Gate::authorize('view', $motorcycle);

        return view('motorcycles.show', [
            'motorcycle' => $motorcycle,
            'activeBookings' => $motorcycle->reservations()->with('customer')->active()->get(),
            'history' => $motorcycle->reservations()->with('customer')->rentalHistory()->limit(10)->get(),
            'rentalCount' => $motorcycle->reservations()->rentalHistory()->count(),
            'openLog' => $motorcycle->maintenanceLogs()->open()->first(),
            'maintenanceHistory' => $motorcycle->maintenanceLogs()->whereNotNull('completed_on')->latest('completed_on')->limit(5)->get(),
            'maintenanceTotal' => (float) $motorcycle->maintenanceLogs()->sum('cost'),
        ]);
    }

    public function edit(Motorcycle $motorcycle): View
    {
        Gate::authorize('update', $motorcycle);

        return view('motorcycles.edit', [
            'motorcycle' => $motorcycle,
            'types' => MotorcycleType::options(),
        ]);
    }

    public function update(MotorcycleRequest $request, Motorcycle $motorcycle): RedirectResponse
    {
        $this->motorcycles->update(
            $motorcycle,
            $request->motorcycleData(),
            $request->file('photo'),
            $request->boolean('remove_photo'),
        );

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Changes saved.');
    }

    public function retire(Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('retire', $motorcycle);

        return $this->attempt(
            fn () => $this->motorcycles->retire($motorcycle),
            $motorcycle,
            "{$motorcycle->plate_number} is retired and can no longer be booked.",
        );
    }

    public function reinstate(Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('retire', $motorcycle);

        return $this->attempt(
            fn () => $this->motorcycles->reinstate($motorcycle),
            $motorcycle,
            "{$motorcycle->plate_number} is back in service.",
        );
    }

    public function destroy(Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('delete', $motorcycle);

        try {
            $this->motorcycles->delete($motorcycle);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('motorcycles.index')
            ->with('success', "{$motorcycle->plate_number} was deleted.");
    }

    private function attempt(callable $action, Motorcycle $motorcycle, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (BusinessRuleException $e) {
            return redirect()->route('motorcycles.show', $motorcycle)->with('error', $e->getMessage());
        }

        return redirect()->route('motorcycles.show', $motorcycle)->with('success', $success);
    }
}
