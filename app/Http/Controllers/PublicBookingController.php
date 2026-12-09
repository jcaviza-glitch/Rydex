<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MotorcycleStatus;
use App\Exceptions\ReservationException;
use App\Http\Requests\PublicBookingRequest;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function store(PublicBookingRequest $request, Motorcycle $motorcycle): RedirectResponse
    {
        abort_unless($motorcycle->status === MotorcycleStatus::Available, 404);

        try {
            $reservation = $this->reservations->createOnline($request->customerData(), $motorcycle, $request->startDate(), $request->endDate());
        } catch (ReservationException $e) {
            return back()->withInput()->with('error', match (true) {
                // Staff messages name the other booking; customers only need to know the dates are taken.
                $e->isOverlap() => 'This motorcycle is already booked on some of those dates. Check the calendar and choose other dates.',
                $e->isUnavailable() => 'This motorcycle can no longer be booked online. Please choose another one.',
                default => $e->getMessage(),
            });
        }

        return redirect()->to(URL::signedRoute('booking.confirmed', $reservation));
    }

    /**
     * Reached only through the signed link, so codes cannot be guessed to read other people's bookings.
     */
    public function confirmed(Reservation $reservation): View
    {
        $reservation->load(['customer', 'motorcycle']);

        return view('public.confirmed', ['reservation' => $reservation]);
    }
}
