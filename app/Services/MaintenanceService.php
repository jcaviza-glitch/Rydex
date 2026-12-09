<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MotorcycleStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\MaintenanceException;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Opening a log puts a motorcycle in maintenance; closing it makes the motorcycle available again.
 */
class MaintenanceService
{
    public function open(
        Motorcycle $motorcycle,
        string $description,
        User $by,
        ?CarbonInterface $startedOn = null,
        float|int|string|null $cost = null,
    ): MaintenanceLog {
        $startedOn = Carbon::parse($startedOn ?? today())->startOfDay();
        $cost = $this->cost($cost);

        if ($startedOn->gt(today())) {
            throw new MaintenanceException('The start date cannot be in the future.');
        }

        return DB::transaction(function () use ($motorcycle, $description, $by, $startedOn, $cost) {
            $motorcycle = Motorcycle::whereKey($motorcycle->id)->lockForUpdate()->firstOrFail();
            $plate = $motorcycle->plate_number;

            if ($motorcycle->status === MotorcycleStatus::Retired) {
                throw new MaintenanceException("{$plate} is retired, so it cannot go into maintenance.");
            }

            if ($motorcycle->status === MotorcycleStatus::Maintenance || $motorcycle->maintenanceLogs()->open()->exists()) {
                throw new MaintenanceException("{$plate} is already in maintenance.");
            }

            $rental = Reservation::forMotorcycle($motorcycle)->where('status', ReservationStatus::Ongoing)->first();
            if ($rental !== null) {
                throw new MaintenanceException("{$plate} is out on rent ({$rental->code}). Record the return before starting maintenance.");
            }

            $pickUp = Reservation::forMotorcycle($motorcycle)
                ->where('status', ReservationStatus::Confirmed)
                ->whereDate('start_date', today()->toDateString())
                ->first();
            if ($pickUp !== null) {
                throw new MaintenanceException("{$plate} has a pick-up today ({$pickUp->code}). Cancel or move that booking before starting maintenance.");
            }

            $log = $motorcycle->maintenanceLogs()->create([
                'started_on' => $startedOn,
                'description' => trim($description),
                'cost' => $cost ?? 0,
                'created_by' => $by->id,
            ]);

            $motorcycle->update(['status' => MotorcycleStatus::Maintenance]);

            return $log;
        });
    }

    /**
     * Mark the work as done. A cost given here replaces the estimate; without one the estimate stays.
     */
    public function close(MaintenanceLog $log, User $by, ?CarbonInterface $completedOn = null, float|int|string|null $cost = null): MaintenanceLog
    {
        $completedOn = Carbon::parse($completedOn ?? today())->startOfDay();
        $cost = $this->cost($cost);

        return DB::transaction(function () use ($log, $completedOn, $cost) {
            $motorcycle = Motorcycle::whereKey($log->motorcycle_id)->lockForUpdate()->firstOrFail();
            $log = MaintenanceLog::findOrFail($log->id);

            if (! $log->isOpen()) {
                throw new MaintenanceException('This maintenance log is already closed.');
            }

            if ($completedOn->lt($log->started_on)) {
                throw new MaintenanceException('The completion date cannot be before the start date ('.$log->started_on->format('j M Y').').');
            }

            if ($completedOn->gt(today())) {
                throw new MaintenanceException('The completion date cannot be in the future.');
            }

            $log->update(array_filter([
                'completed_on' => $completedOn,
                'cost' => $cost,
            ], fn ($value) => $value !== null));

            if ($motorcycle->status === MotorcycleStatus::Maintenance) {
                $motorcycle->update(['status' => MotorcycleStatus::Available]);
            }

            return $log;
        });
    }

    private function cost(float|int|string|null $cost): ?float
    {
        if ($cost === null || $cost === '') {
            return null;
        }

        $cost = round((float) $cost, 2);

        if ($cost < 0) {
            throw new MaintenanceException('The cost cannot be negative.');
        }

        return $cost;
    }
}
