<?php

namespace Database\Seeders;

use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Enums\PaymentMethod;
use App\Enums\ReservationSource;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Support\ReservationCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Demo data for local development and screenshots: a believable shop with six months of history and a busy
 * "today". Dates are relative to today; randomness is seeded, so every run tells the same story.
 * Running it again wipes and rebuilds the demo data (fleet, customers, bookings, money, maintenance).
 */
class DemoSeeder extends Seeder
{
    private Randomizer $rng;

    /** @var list<User> */
    private array $staff;

    /** @var array<string, Motorcycle> keyed by plate */
    private array $bikes = [];

    /** @var list<Customer> */
    private array $customers = [];

    /** @var array<string, int> last odometer reading per plate, carried from history into today */
    private array $odometers = [];

    /** Days of history before today. */
    private const HISTORY_DAYS = 182;

    /**
     * First day each bike is busy in today's scenario (days from today). Its history stops two days earlier,
     * so past rentals run right up to the present without colliding with current bookings.
     */
    private const BUSY_FROM = [
        'NCK 2148' => -2, 'NCK 3307' => -3, 'NBT 1876' => -6, 'NMX 5521' => 0, 'NMX 6042' => 0,
        'CBX 5005' => -1, 'XRM 8812' => -4, 'SNP 4155' => -8, 'MIO 3390' => -3, 'BRK 1750' => -1,
        'TMX 2290' => -68,
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoSeeder replaces the shop data with demo records and only runs in local or testing.');
        }

        $this->rng = new Randomizer(new Mt19937(20261204));
        $this->staff = User::orderBy('id')->get()->all();

        if ($this->staff === []) {
            throw new RuntimeException('Seed the staff accounts first (StaffSeeder).');
        }

        $this->wipe();
        $this->seedFleet();
        $this->seedCustomers();
        $this->seedHistory();
        $this->seedToday();
    }

    // Data

    private function wipe(): void
    {
        Payment::query()->delete();
        Refund::query()->delete();
        MaintenanceLog::query()->delete();
        Reservation::query()->delete();
        Customer::query()->delete();
        Motorcycle::query()->delete();
    }

    private function seedFleet(): void
    {
        $fleet = [
            ['NCK 2148', 'Honda', 'Click 125i', MotorcycleType::Scooter, 125, 2023, 'Pearl White', 550],
            ['NCK 3307', 'Honda', 'Click 125i', MotorcycleType::Scooter, 125, 2024, 'Matte Black', 550],
            ['NBT 1876', 'Honda', 'BeAT', MotorcycleType::Scooter, 110, 2022, 'Candy Red', 450],
            ['NMX 5521', 'Yamaha', 'NMAX 155', MotorcycleType::Scooter, 155, 2024, 'Gunmetal Grey', 800],
            ['NMX 6042', 'Yamaha', 'NMAX 155', MotorcycleType::Scooter, 155, 2023, 'Midnight Blue', 800],
            ['AEX 7719', 'Yamaha', 'Aerox 155', MotorcycleType::Scooter, 155, 2023, 'Matte Black', 850],
            ['RDR 1504', 'Suzuki', 'Raider R150', MotorcycleType::Underbone, 150, 2023, 'Candy Red', 650],
            ['XRM 8812', 'Honda', 'XRM 125', MotorcycleType::Underbone, 125, 2022, 'Black', 500],
            ['SNP 4155', 'Yamaha', 'Sniper 155', MotorcycleType::Underbone, 155, 2024, 'Racing Blue', 700],
            ['XRL 1503', 'Honda', 'XR150L', MotorcycleType::Manual, 150, 2023, 'White and Red', 950],
            ['NJA 4004', 'Kawasaki', 'Ninja 400', MotorcycleType::BigBike, 399, 2023, 'Metallic Spark Black', 2800],
            ['CBX 5005', 'Honda', 'CB500X', MotorcycleType::BigBike, 471, 2022, 'Grand Prix Red', 3200],
            // In maintenance today
            ['MIO 3390', 'Yamaha', 'Mio i 125', MotorcycleType::Scooter, 125, 2022, 'Silver', 450],
            ['BRK 1750', 'Kawasaki', 'Barako II 175', MotorcycleType::Manual, 175, 2022, 'Black', 600],
            // Retired
            ['TMX 2290', 'Honda', 'TMX 125 Alpha', MotorcycleType::Manual, 125, 2018, 'Red', 450],
        ];

        foreach ($fleet as [$plate, $brand, $model, $type, $cc, $year, $color, $rate]) {
            $this->bikes[$plate] = Motorcycle::create([
                'plate_number' => $plate,
                'brand' => $brand,
                'model' => $model,
                'type' => $type,
                'engine_cc' => $cc,
                'year' => $year,
                'color' => $color,
                'daily_rate' => $rate,
                'status' => MotorcycleStatus::Available,
                'notes' => match ($plate) {
                    'NJA 4004' => 'Big bike: check the customer has ridden one before. Full-face helmet only.',
                    'CBX 5005' => 'Top box fitted. Big bike: check riding experience.',
                    'TMX 2290' => 'Retired after high mileage. Kept for records.',
                    default => null,
                },
            ]);
        }
    }

    private function seedCustomers(): void
    {
        $names = [
            'Ana Reyes', 'Benjamin Tan', 'Carlo Mendoza', 'Danica Flores', 'Emmanuel Garcia', 'Francesca Aquino',
            'Gabriel Ramos', 'Hannah Lim', 'Isidro Navarro', 'Jasmine Castillo', 'Kristoffer Ocampo', 'Lorraine Gonzales',
            'Marco Domingo', 'Nicole Pascual', 'Oliver Fernandez', 'Patricia Cruz', 'Rafael Torres', 'Samantha Uy',
            'Tristan Rivera', 'Ulysses Manalo', 'Vanessa Salazar', 'Warren Sy', 'Ysabel Mercado', 'Zachary Lopez',
            'Bea Santiago', 'Joel Panganiban', 'Kim Ignacio', 'Liza Aguilar', 'Miguel Cortez', 'Rhea Villanueva',
        ];
        $streets = ['Mabini St.', 'Rizal Ave.', 'Bonifacio St.', 'Luna St.', 'Del Pilar St.', 'Quezon Blvd.', 'Burgos St.', 'Aguinaldo Hwy.'];
        $places = ['Brgy. Poblacion, Makati City', 'Brgy. Lahug, Cebu City', 'Brgy. Mandurriao, Iloilo City', 'Brgy. Poblacion, Davao City',
            'Brgy. Malate, Manila', 'Brgy. Kapitolyo, Pasig City', 'Brgy. Banilad, Mandaue City', 'Brgy. San Antonio, Parañaque City'];

        // Licence expiry by position: three expired, three expiring within 30 days, the rest valid for years.
        $expiry = fn (int $i): Carbon => match ($i) {
            5 => today()->subDays(20),
            13 => today()->subDays(95),
            22 => today()->subDays(210),
            7 => today()->addDay(),        // today's pick-up that check-out will refuse
            17 => today()->addDays(12),
            26 => today()->addDays(26),
            default => today()->addDays($this->rng->getInt(120, 1500)),
        };

        foreach ($names as $i => $name) {
            [$first] = explode(' ', $name);
            $last = substr($name, strrpos($name, ' ') + 1);

            $this->customers[$i] = Customer::create([
                'full_name' => $name,
                'phone' => '09'.$this->rng->getInt(15, 99).str_pad((string) $this->rng->getInt(0, 9999999), 7, '0', STR_PAD_LEFT),
                'email' => $i % 3 === 2 ? null : strtolower($first.'.'.$last).'@example.com',
                'address' => $this->rng->getInt(3, 220).' '.$streets[$i % count($streets)].', '.$places[$i % count($places)],
                'license_number' => chr(65 + $i % 26).str_pad((string) $this->rng->getInt(1, 99), 2, '0', STR_PAD_LEFT)
                    .'-'.str_pad((string) $this->rng->getInt(10, 25), 2, '0', STR_PAD_LEFT)
                    .'-'.str_pad((string) $this->rng->getInt(0, 999999), 6, '0', STR_PAD_LEFT),
                'license_expiry' => $expiry($i),
                'notes' => match ($i) {
                    0 => 'Regular. Prefers automatic scooters.',
                    10 => 'Rents big bikes for weekend rides.',
                    default => null,
                },
                'created_at' => today()->subDays(self::HISTORY_DAYS + $this->rng->getInt(0, 60)),
            ]);
        }
    }

    /**
     * Each bike gets a timeline of rentals and occasional workshop visits from six months ago up to just
     * before its part in today's scenario (BUSY_FROM), with no overlaps.
     */
    private function seedHistory(): void
    {
        foreach ($this->bikes as $plate => $bike) {
            $odometer = $this->rng->getInt(3000, 18000);
            $cursor = today()->subDays(self::HISTORY_DAYS);
            $until = today()->addDays(min((self::BUSY_FROM[$plate] ?? 1) - 2, -1));
            $big = $bike->type === MotorcycleType::BigBike;

            while (true) {
                $start = $cursor->copy()->addDays($this->rng->getInt(1, $big ? 9 : 5));
                $end = $start->copy()->addDays($this->rng->getInt(0, $big ? 2 : 4));

                if ($start->gte($until)) {
                    break;
                }

                // The last rental is shortened to finish before $until instead of leaving the final days empty.
                if ($end->gte($until)) {
                    $end = $until->copy()->subDay();
                }

                $roll = $this->rng->getInt(1, 100);

                if ($roll <= 7 && $start->copy()->addDays(2)->lt($until)) {
                    $cursor = $this->workshopVisit($bike, $start);

                    continue;
                }

                if ($roll <= 12) {
                    $this->cancelledBooking($bike, $start, $end, $roll <= 9 ? ReservationStatus::Cancelled : ReservationStatus::NoShow);
                    $cursor = $start->copy();

                    continue;
                }

                [$cursor, $odometer] = $this->completedRental($bike, $start, $end, $odometer, maxLateDays: (int) $end->diffInDays($until) - 1);
            }

            $this->odometers[$plate] = $odometer;

            if ($plate === 'TMX 2290') {
                $bike->update(['status' => MotorcycleStatus::Retired]);
            }
        }
    }

    /**
     * Today's shop floor: rentals out, due back and late; pick-ups; upcoming and pending bookings; a missed
     * pick-up; cancellations; and two bikes in the workshop.
     */
    private function seedToday(): void
    {
        $day = fn (int $offset): Carbon => today()->addDays($offset);
        $c = $this->customers;

        // On rent
        $onTime = $this->booking('NCK 2148', $c[0], $day(-2), $day(2), ReservationStatus::Ongoing);
        $this->pay($onTime, (float) $onTime->total_amount, PaymentMethod::Cash, $onTime->checked_out_at);

        $dueToday = $this->booking('NCK 3307', $c[1], $day(-3), $day(0), ReservationStatus::Ongoing);
        $this->pay($dueToday, 1000, PaymentMethod::GCash, $dueToday->created_at, 'Deposit');

        $late = $this->booking('NBT 1876', $c[2], $day(-6), $day(-2), ReservationStatus::Ongoing);
        $this->pay($late, (float) $late->total_amount, PaymentMethod::Cash, $late->checked_out_at);

        // Pick-ups today: one ready, one whose licence expires before the return date
        $pickUp = $this->booking('NMX 5521', $c[3], $day(0), $day(2), ReservationStatus::Confirmed);
        $this->pay($pickUp, 800, PaymentMethod::GCash, $pickUp->created_at, 'Deposit');
        $this->booking('NMX 6042', $c[7], $day(0), $day(3), ReservationStatus::Confirmed);

        // Booked for yesterday, never collected: can be marked as a no-show
        $this->booking('CBX 5005', $c[8], $day(-1), $day(1), ReservationStatus::Confirmed);

        // Upcoming
        $this->booking('AEX 7719', $c[9], $day(3), $day(5), ReservationStatus::Confirmed);
        $this->booking('RDR 1504', $c[10], $day(7), $day(9), ReservationStatus::Confirmed, ReservationSource::Online);
        $deposit = $this->booking('XRM 8812', $c[11], $day(12), $day(16), ReservationStatus::Confirmed);
        $this->pay($deposit, 1000, PaymentMethod::Card, $deposit->created_at, 'Deposit');

        // Online requests waiting for a call back
        $this->booking('SNP 4155', $c[12], $day(4), $day(6), ReservationStatus::Pending, ReservationSource::Online);
        $this->booking('XRL 1503', $c[14], $day(9), $day(11), ReservationStatus::Pending, ReservationSource::Online);
        $this->booking('NJA 4004', $c[15], $day(14), $day(15), ReservationStatus::Pending, ReservationSource::Online);
        $this->booking('CBX 5005', $c[16], $day(5), $day(7), ReservationStatus::Pending, ReservationSource::Online);

        // Recent cancellations and no-shows
        $refunded = $this->booking('NCK 2148', $c[18], $day(8), $day(9), ReservationStatus::Cancelled);
        $this->pay($refunded, 550, PaymentMethod::GCash, $refunded->created_at, 'Deposit');
        $this->refund($refunded, 550, PaymentMethod::GCash, 'Cancelled a week ahead: full refund.', $refunded->updated_at->copy()->addMinutes(20));

        $this->booking('AEX 7719', $c[19], $day(10), $day(11), ReservationStatus::Cancelled, cancelReason: 'Customer changed travel dates.');
        $this->booking('XRM 8812', $c[20], $day(-4), $day(-3), ReservationStatus::NoShow);
        $this->booking('SNP 4155', $c[21], $day(-8), $day(-7), ReservationStatus::NoShow);

        // In the workshop
        $this->openWorkshopVisit('MIO 3390', $day(-3), 'Replace front and rear brake pads', 1200);
        $this->openWorkshopVisit('BRK 1750', $day(-1), 'Engine noise at idle: check valve clearance', 0);
    }

    // Builders

    /**
     * @return array{0: Carbon, 1: int} the day the bike was back, and the odometer after the rental
     */
    private function completedRental(Motorcycle $bike, Carbon $start, Carbon $end, int $odometer, int $maxLateDays): array
    {
        $lateDays = min($maxLateDays, $this->rng->getInt(1, 100) <= 10 ? $this->rng->getInt(1, 2) : 0);
        $damage = $this->rng->getInt(1, 100) <= 6 ? $this->rng->getInt(3, 30) * 50 : 0;
        $days = (int) $start->diffInDays($end) + 1;
        $kms = ($days + $lateDays) * $this->rng->getInt(40, 140);

        $reservation = $this->booking($bike->plate_number, $this->randomCustomer(), $start, $end, ReservationStatus::Completed, overrides: [
            'odometer_out' => $odometer,
            'odometer_in' => $odometer + $kms,
            'returned_at' => $end->copy()->addDays($lateDays)->setTime($this->rng->getInt(15, 18), $this->rng->getInt(0, 59)),
            'late_days' => $lateDays,
            'damage_fee' => $damage,
            'return_condition' => $damage > 0
                ? ['Scratch on the left side panel.', 'Broken right mirror.', 'Dented rear fender.', 'Cracked headlight cover.'][$this->rng->getInt(0, 3)]
                : null,
        ]);

        // Most pay in full at pick-up; some leave a deposit first. Late and damage fees are paid on return.
        $base = (float) $reservation->base_amount;
        if ($this->rng->getInt(1, 100) <= 35) {
            $deposit = min($base, round($base * 0.3 / 50) * 50 ?: 50);
            $this->pay($reservation, $deposit, $this->randomMethod(), $reservation->created_at, 'Deposit');
            $this->pay($reservation, $base - $deposit, $this->randomMethod(), $reservation->checked_out_at);
        } else {
            $this->pay($reservation, $base, $this->randomMethod(), $reservation->checked_out_at);
        }

        $extra = (float) $reservation->late_fee + $damage;
        if ($extra > 0 && $this->rng->getInt(1, 100) <= 90) {
            $this->pay($reservation, $extra, PaymentMethod::Cash, $reservation->returned_at, $damage > 0 ? 'Damage and late fees' : 'Late fee');
        }

        return [$reservation->returned_at->copy()->startOfDay(), $odometer + $kms];
    }

    private function cancelledBooking(Motorcycle $bike, Carbon $start, Carbon $end, ReservationStatus $status): void
    {
        $reservation = $this->booking($bike->plate_number, $this->randomCustomer(), $start, $end, $status,
            $this->rng->getInt(1, 100) <= 40 ? ReservationSource::Online : ReservationSource::WalkIn,
            cancelReason: ['Customer changed plans.', 'Flight was cancelled.', 'Found a ride with friends.', 'Bad weather forecast.'][$this->rng->getInt(0, 3)]);

        if ($this->rng->getInt(1, 100) <= 40) {
            $deposit = 500.0;
            $this->pay($reservation, min($deposit, (float) $reservation->total_amount), PaymentMethod::GCash, $reservation->created_at, 'Deposit');

            if ($status === ReservationStatus::Cancelled) {
                $this->refund($reservation, min($deposit, (float) $reservation->total_amount), PaymentMethod::GCash, 'Cancelled ahead of time: deposit returned.', $reservation->updated_at->copy()->addHour());
            }
        }
    }

    private function workshopVisit(Motorcycle $bike, Carbon $start): Carbon
    {
        $done = $start->copy()->addDays($this->rng->getInt(0, 2));

        MaintenanceLog::create([
            'motorcycle_id' => $bike->id,
            'started_on' => $start,
            'completed_on' => $done,
            'description' => [
                'Change oil and oil filter', 'Replace rear tyre', 'Adjust and lubricate chain', 'General tune-up',
                'Replace battery', 'Replace drive belt (CVT)', 'Fix headlight wiring', 'Replace front brake pads',
            ][$this->rng->getInt(0, 7)],
            'cost' => $this->rng->getInt(5, 50) * 50,
            'created_by' => $this->randomStaff()->id,
        ]);

        return $done;
    }

    private function openWorkshopVisit(string $plate, Carbon $start, string $description, float $estimate): void
    {
        MaintenanceLog::create([
            'motorcycle_id' => $this->bikes[$plate]->id,
            'started_on' => $start,
            'description' => $description,
            'cost' => $estimate,
            'created_by' => $this->staff[0]->id,
        ]);

        $this->bikes[$plate]->update(['status' => MotorcycleStatus::Maintenance]);
    }

    /**
     * One reservation with consistent pricing and handover details for its status.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function booking(
        string $plate,
        Customer $customer,
        Carbon $start,
        Carbon $end,
        ReservationStatus $status,
        ReservationSource $source = ReservationSource::WalkIn,
        ?string $cancelReason = null,
        array $overrides = [],
    ): Reservation {
        $bike = $this->bikes[$plate];
        $rate = (float) $bike->daily_rate;
        $days = (int) $start->diffInDays($end) + 1;
        $lateDays = (int) ($overrides['late_days'] ?? 0);
        $damage = (float) ($overrides['damage_fee'] ?? 0);
        $base = $days * $rate;
        $lateFee = $lateDays * $rate * (float) config('rental.late_fee_multiplier');
        $createdAt = $start->copy()->subDays($this->rng->getInt(1, 10))->setTime($this->rng->getInt(8, 20), $this->rng->getInt(0, 59));
        if ($createdAt->gt(now())) {
            // Booked recently for a future date: made in the last few days, never in the future.
            $createdAt = now()->subHours($this->rng->getInt(2, 96));
        }
        $staff = $this->randomStaff();
        $wentOut = in_array($status, [ReservationStatus::Ongoing, ReservationStatus::Completed], true);

        $reservation = new Reservation(array_merge([
            'customer_id' => $customer->id,
            'motorcycle_id' => $bike->id,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
            'source' => $source,
            'daily_rate' => $rate,
            'rental_days' => $days,
            'base_amount' => $base,
            'late_days' => $lateDays,
            'late_fee' => $lateFee,
            'damage_fee' => $damage,
            'total_amount' => $base + $lateFee + $damage,
            'created_by' => $source === ReservationSource::Online ? null : $staff->id,
            'checked_out_at' => $wentOut ? $start->copy()->setTime($this->rng->getInt(8, 11), $this->rng->getInt(0, 59)) : null,
            'odometer_out' => $wentOut ? ($this->odometers[$plate] ?? $this->rng->getInt(4000, 30000)) + $this->rng->getInt(0, 30) : null,
            'checked_out_by' => $wentOut ? $this->randomStaff()->id : null,
            'returned_by' => $status === ReservationStatus::Completed ? $this->randomStaff()->id : null,
            'cancelled_reason' => $status === ReservationStatus::Cancelled ? ($cancelReason ?? 'Customer changed plans.') : null,
        ], $overrides));
        $reservation->code = ReservationCode::generate();
        $reservation->created_at = $createdAt;
        $reservation->updated_at = match ($status) {
            // Cancelled some hours or days after booking; a no-show is noticed the day after the start date.
            ReservationStatus::Cancelled => $createdAt->copy()->addHours($this->rng->getInt(3, 72))->min(now()),
            ReservationStatus::NoShow => $start->copy()->addDay()->setTime(10, 0)->min(now()),
            default => $reservation->returned_at ?? $reservation->checked_out_at ?? $createdAt,
        };
        $reservation->save();

        return $reservation;
    }

    private function pay(Reservation $reservation, float $amount, PaymentMethod $method, Carbon $when, ?string $notes = null): void
    {
        if ($amount <= 0) {
            return;
        }

        Payment::create([
            'reservation_id' => $reservation->id,
            'amount' => round($amount, 2),
            'method' => $method,
            'paid_at' => $when->copy()->min(now()),
            'reference' => $method === PaymentMethod::Cash ? null : $this->rng->getInt(1000, 9999).' '.$this->rng->getInt(100, 999).' '.$this->rng->getInt(1000, 9999),
            'received_by' => $this->randomStaff()->id,
            'notes' => $notes,
        ]);
    }

    private function refund(Reservation $reservation, float $amount, PaymentMethod $method, string $reason, Carbon $when): void
    {
        Refund::create([
            'reservation_id' => $reservation->id,
            'amount' => $amount,
            'method' => $method,
            'refunded_at' => $when->copy()->min(now()),
            'reference' => $method === PaymentMethod::Cash ? null : $this->rng->getInt(1000, 9999).' '.$this->rng->getInt(100, 999).' '.$this->rng->getInt(1000, 9999),
            'reason' => $reason,
            'refunded_by' => $this->staff[0]->id,
        ]);
    }

    private function randomCustomer(): Customer
    {
        return $this->customers[$this->rng->getInt(0, count($this->customers) - 1)];
    }

    private function randomStaff(): User
    {
        return $this->staff[$this->rng->getInt(0, count($this->staff) - 1)];
    }

    private function randomMethod(): PaymentMethod
    {
        $roll = $this->rng->getInt(1, 100);

        return match (true) {
            $roll <= 50 => PaymentMethod::Cash,
            $roll <= 85 => PaymentMethod::GCash,
            default => PaymentMethod::Card,
        };
    }
}
