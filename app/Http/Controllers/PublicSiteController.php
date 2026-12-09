<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Models\Motorcycle;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public pages: the landing page with the fleet, and one motorcycle with its availability and booking form.
 */
class PublicSiteController extends Controller
{
    /** How far ahead customers can see booked dates. */
    public const AVAILABILITY_DAYS = 60;

    public function home(Request $request): View
    {
        $type = MotorcycleType::tryFrom((string) $request->query('type'));

        return view('public.home', [
            'motorcycles' => Motorcycle::bookable()->ofType($type)->paginate(12)->withQueryString()->fragment('fleet'),
            'types' => MotorcycleType::cases(),
            'type' => $type,
        ]);
    }

    public function show(Motorcycle $motorcycle): View
    {
        abort_unless($motorcycle->status === MotorcycleStatus::Available, 404);

        $from = today();
        $to = today()->addDays(self::AVAILABILITY_DAYS - 1);

        return view('public.motorcycle', [
            'motorcycle' => $motorcycle,
            'from' => $from,
            'to' => $to,
            'booked' => Reservation::bookedRanges([$motorcycle->id], $from, $to)[$motorcycle->id] ?? [],
        ]);
    }
}
