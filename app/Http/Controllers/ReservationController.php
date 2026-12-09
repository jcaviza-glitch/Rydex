<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ReservationSource;
use App\Exceptions\ReservationException;
use App\Http\Requests\CancelReservationRequest;
use App\Http\Requests\CheckOutRequest;
use App\Http\Requests\ReturnReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Services\ReservationService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $tab = in_array($request->query('tab'), Reservation::TABS, true) ? $request->query('tab') : 'all';
        $search = $request->string('q')->trim()->toString();

        $counts = [];
        foreach (Reservation::TABS as $name) {
            $counts[$name] = Reservation::tab($name)->count();
        }

        return view('reservations.index', [
            'reservations' => Reservation::with(['customer', 'motorcycle'])->withSum('payments', 'amount')->withSum('refunds', 'amount')->search($search)->tab($tab)->paginate(20)->withQueryString(),
            'tab' => $tab,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Reservation::class);

        $motorcycles = Motorcycle::bookable()->get();

        // Only the pre-selected customer (from old input or ?customer=) is loaded; the rest are searched on demand.
        $customerId = (int) $request->old('customer_id', $request->integer('customer')) ?: null;

        return view('reservations.create', [
            'walkIn' => $request->boolean('walk_in'),
            'selectedCustomer' => $customerId ? Customer::find($customerId) : null,
            'hasCustomers' => Customer::query()->exists(),
            'motorcycles' => $motorcycles,
            'bookedRanges' => Reservation::bookedRanges($motorcycles->modelKeys(), today(), today()->addDays(90)),
            'selectedMotorcycle' => $request->integer('motorcycle') ?: null,
        ]);
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $motorcycle = Motorcycle::findOrFail($request->validated('motorcycle_id'));

        try {
            $reservation = $request->isWalkIn()
                ? $this->reservations->walkIn($request->customerInput(), $motorcycle, $request->endDate(), (int) $request->validated('odometer_out'), $request->user())
                : $this->reservations->create($request->customerInput(), $motorcycle, $request->startDate(), $request->endDate(), ReservationSource::WalkIn, $request->user());
        } catch (ReservationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $reservation->load(['customer', 'motorcycle']);

        return redirect()->route('reservations.show', $reservation)->with('success', $request->isWalkIn()
            ? $this->checkedOutMessage($reservation)
            : "Booked {$reservation->code} for {$reservation->customer->full_name}.");
    }

    public function show(Reservation $reservation): View
    {
        Gate::authorize('view', $reservation);

        $reservation->load([
            'customer', 'motorcycle', 'creator', 'checkedOutBy', 'returnedBy',
            'payments' => fn ($query) => $query->with('receiver')->orderBy('paid_at'),
            'refunds' => fn ($query) => $query->with('refunder')->orderBy('refunded_at'),
        ]);

        return view('reservations.show', ['reservation' => $reservation]);
    }

    public function confirm(Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        return $this->attempt($reservation, function () use ($reservation) {
            $this->reservations->confirm($reservation);

            return "{$reservation->code} is confirmed.";
        });
    }

    public function cancel(CancelReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        return $this->attempt($reservation, function () use ($request, $reservation) {
            $this->reservations->cancel($reservation, $request->validated('cancelled_reason'));

            return "{$reservation->code} is cancelled.";
        });
    }

    public function noShow(Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        return $this->attempt($reservation, function () use ($reservation) {
            $this->reservations->markNoShow($reservation);

            return "{$reservation->code} is marked as a no-show.";
        });
    }

    public function checkOut(CheckOutRequest $request, Reservation $reservation): RedirectResponse
    {
        return $this->attempt($reservation, function () use ($request, $reservation) {
            $updated = $this->reservations->checkOut($reservation, (int) $request->validated('odometer_out'), $request->user());

            return $this->checkedOutMessage($updated);
        });
    }

    public function return(ReturnReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        return $this->attempt($reservation, function () use ($request, $reservation) {
            $updated = $this->reservations->recordReturn(
                $reservation,
                (int) $request->validated('odometer_in'),
                $request->user(),
                $request->validated('return_condition'),
                $request->validated('damage_fee'),
            );

            return "{$updated->motorcycle->plate_number} is back. Total due: ".Money::format($updated->total_amount).'.';
        });
    }

    /**
     * Run a lifecycle action and come back to the reservation with its outcome.
     *
     * @param  callable(): string  $action  returns the success message
     */
    private function attempt(Reservation $reservation, callable $action): RedirectResponse
    {
        // Actions taken from the pending queue go back to the list; everything else to the reservation.
        $redirect = request()->boolean('from_list')
            ? redirect()->back(fallback: route('reservations.index', ['tab' => 'pending']))
            : redirect()->route('reservations.show', $reservation);

        try {
            $message = $action();
        } catch (ReservationException $e) {
            return $redirect->with('error', $e->getMessage());
        }

        return $redirect->with('success', $message);
    }

    private function checkedOutMessage(Reservation $reservation): string
    {
        return "{$reservation->motorcycle->plate_number} is out with {$reservation->customer->full_name}, due back {$reservation->end_date->format('j M Y')}.";
    }
}
