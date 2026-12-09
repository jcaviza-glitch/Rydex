<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Enums\ReservationStatus;
use Database\Factories\MotorcycleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['plate_number', 'brand', 'model', 'year', 'type', 'color', 'engine_cc', 'daily_rate', 'status', 'photo_path', 'notes'])]
class Motorcycle extends Model
{
    /** @use HasFactory<MotorcycleFactory> */
    use HasFactory;

    public const PHOTO_DISK = 'public';

    public const PHOTO_DIRECTORY = 'motorcycles';

    protected $attributes = [
        'status' => 'available',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MotorcycleType::class,
            'status' => MotorcycleStatus::class,
            'year' => 'integer',
            'engine_cc' => 'integer',
            'daily_rate' => 'decimal:2',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** @return HasMany<MaintenanceLog, $this> */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    /**
     * "Honda Click 125i"
     */
    public function name(): string
    {
        return $this->brand.' '.$this->model;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk(self::PHOTO_DISK)->url($this->photo_path) : null;
    }

    public function isRetired(): bool
    {
        return $this->status === MotorcycleStatus::Retired;
    }

    /**
     * Out with a customer right now. "On rent" is never stored: it comes from an ongoing reservation.
     * Uses the is_on_rent flag from the fleet list query when present.
     */
    public function isOnRent(): bool
    {
        if (array_key_exists('is_on_rent', $this->attributes)) {
            return (bool) $this->attributes['is_on_rent'];
        }

        return $this->reservations()->where('status', ReservationStatus::Ongoing)->exists();
    }

    /**
     * What staff should see: the stored status, or "On rent" for an available bike that is out.
     *
     * @return array{label: string, tone: string}
     */
    public function displayStatus(): array
    {
        return $this->status === MotorcycleStatus::Available && $this->isOnRent()
            ? ['label' => 'On rent', 'tone' => 'maroon']
            : ['label' => $this->status->label(), 'tone' => $this->status->tone()];
    }

    /**
     * Filter options for the fleet list: the stored statuses plus the derived "On rent".
     *
     * @return array<string, string>
     */
    public static function statusFilterOptions(): array
    {
        return [
            MotorcycleStatus::Available->value => 'Available (not on rent)',
            'on_rent' => 'On rent',
            MotorcycleStatus::Maintenance->value => MotorcycleStatus::Maintenance->label(),
            MotorcycleStatus::Retired->value => MotorcycleStatus::Retired->label(),
        ];
    }

    /**
     * The fleet list: search, type and status from the query string, sorted by name.
     *
     * @param  Builder<self>  $query
     * @param  array{q?: ?string, type?: ?string, status?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query->withExists(['reservations as is_on_rent' => fn (Builder $q) => $q->where('status', ReservationStatus::Ongoing)])
            ->search($filters['q'] ?? null)
            ->ofType($filters['type'] ?? null)
            ->withStatus($filters['status'] ?? null)
            ->orderBy('brand')
            ->orderBy('model')
            ->orderBy('plate_number');
    }

    /**
     * Motorcycles that can take new bookings, sorted for pickers.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bookable(Builder $query): void
    {
        $query->where('status', MotorcycleStatus::Available)
            ->orderBy('brand')
            ->orderBy('model')
            ->orderBy('plate_number');
    }

    /**
     * Plate, brand or model contains the term.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereLike('plate_number', "%{$term}%")
                ->orWhereLike('brand', "%{$term}%")
                ->orWhereLike('model', "%{$term}%");
        });
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, MotorcycleType|string|null $type): void
    {
        $type = is_string($type) ? MotorcycleType::tryFrom($type) : $type;

        if ($type !== null) {
            $query->where('type', $type);
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, MotorcycleStatus|string|null $status): void
    {
        $onRent = fn (Builder $q) => $q->where('status', ReservationStatus::Ongoing);

        if ($status === 'on_rent') {
            $query->whereHas('reservations', $onRent);

            return;
        }

        $status = is_string($status) ? MotorcycleStatus::tryFrom($status) : $status;

        match ($status) {
            null => null,
            // "Available" means ready to rent now, matching the dashboard count.
            MotorcycleStatus::Available => $query->where('status', $status)->whereDoesntHave('reservations', $onRent),
            default => $query->where('status', $status),
        };
    }
}
