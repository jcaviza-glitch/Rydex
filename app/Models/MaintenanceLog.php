<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MaintenanceLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One piece of work on a motorcycle. An open log (no completed_on) means the bike is in maintenance.
 */
#[Fillable(['motorcycle_id', 'started_on', 'completed_on', 'description', 'cost', 'created_by'])]
class MaintenanceLog extends Model
{
    /** @use HasFactory<MaintenanceLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'completed_on' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Motorcycle, $this> */
    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return $this->completed_on === null;
    }

    /**
     * Whole days in the shop: until today while open, until completion once done.
     */
    public function durationDays(): int
    {
        return (int) $this->started_on->diffInDays($this->completed_on ?? today());
    }

    /**
     * "Started today", "3 days", "1 day".
     */
    public function durationLabel(): string
    {
        $days = $this->durationDays();

        if ($days === 0) {
            return $this->isOpen() ? 'Started today' : 'Same day';
        }

        return $days.' '.($days === 1 ? 'day' : 'days');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('completed_on');
    }

    /**
     * The maintenance list: open / completed, plate or description search. Open work first, then newest.
     *
     * @param  Builder<self>  $query
     * @param  array{status?: ?string, q?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        $query
            ->when(($filters['status'] ?? null) === 'open', fn (Builder $q) => $q->whereNull('completed_on'))
            ->when(($filters['status'] ?? null) === 'completed', fn (Builder $q) => $q->whereNotNull('completed_on'))
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->whereLike('description', "%{$term}%")
                ->orWhereHas('motorcycle', fn (Builder $m) => $m->whereLike('plate_number', "%{$term}%"))))
            // Open work first, then newest. Raw because Eloquent has no portable "nulls first" ordering;
            // this CASE expression behaves the same on MySQL and SQLite.
            ->orderByRaw('CASE WHEN completed_on IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('started_on')
            ->orderByDesc('id');
    }
}
