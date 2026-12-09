<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MotorcycleStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Motorcycle;
use App\Models\Reservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MotorcycleService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): Motorcycle
    {
        $motorcycle = new Motorcycle($data);
        $motorcycle->status = MotorcycleStatus::Available;
        $motorcycle->photo_path = $photo?->store(Motorcycle::PHOTO_DIRECTORY, Motorcycle::PHOTO_DISK);
        $motorcycle->save();

        return $motorcycle;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Motorcycle $motorcycle, array $data, ?UploadedFile $photo = null, bool $removePhoto = false): Motorcycle
    {
        $motorcycle->fill($data);

        $oldPhoto = $motorcycle->photo_path;

        if ($photo !== null) {
            $motorcycle->photo_path = $photo->store(Motorcycle::PHOTO_DIRECTORY, Motorcycle::PHOTO_DISK);
        } elseif ($removePhoto) {
            $motorcycle->photo_path = null;
        }

        $motorcycle->save();

        if ($oldPhoto !== null && $oldPhoto !== $motorcycle->photo_path) {
            Storage::disk(Motorcycle::PHOTO_DISK)->delete($oldPhoto);
        }

        return $motorcycle;
    }

    public function retire(Motorcycle $motorcycle): void
    {
        DB::transaction(function () use ($motorcycle) {
            $motorcycle = Motorcycle::lockForUpdate()->findOrFail($motorcycle->id);

            if ($motorcycle->isRetired()) {
                throw new BusinessRuleException("{$motorcycle->plate_number} is already retired.");
            }

            if ($motorcycle->maintenanceLogs()->open()->exists()) {
                throw new BusinessRuleException("{$motorcycle->plate_number} is in maintenance. Close the maintenance log before retiring it.");
            }

            $rental = Reservation::forMotorcycle($motorcycle)->where('status', ReservationStatus::Ongoing)->first();
            if ($rental !== null) {
                throw new BusinessRuleException("{$motorcycle->plate_number} is out on rent ({$rental->code}). Record the return before retiring it.");
            }

            $upcoming = Reservation::forMotorcycle($motorcycle)->upcoming()->count();
            if ($upcoming > 0) {
                throw new BusinessRuleException(
                    "{$motorcycle->plate_number} has {$upcoming} upcoming ".Str::plural('booking', $upcoming)
                    .'. Cancel them or move them to another motorcycle before retiring it.'
                );
            }

            $motorcycle->update(['status' => MotorcycleStatus::Retired]);
        });
    }

    public function reinstate(Motorcycle $motorcycle): void
    {
        if (! $motorcycle->isRetired()) {
            throw new BusinessRuleException("{$motorcycle->plate_number} is not retired.");
        }

        $motorcycle->update(['status' => MotorcycleStatus::Available]);
    }

    public function delete(Motorcycle $motorcycle): void
    {
        if ($motorcycle->reservations()->exists()) {
            throw new BusinessRuleException("{$motorcycle->plate_number} has bookings on record, so it cannot be deleted. Retire it instead.");
        }

        $photo = $motorcycle->photo_path;
        $motorcycle->delete();

        if ($photo !== null) {
            Storage::disk(Motorcycle::PHOTO_DISK)->delete($photo);
        }
    }
}
