<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared list filters for payments and refunds: method, date range (inclusive, by day),
 * and reservation code or customer name.
 */
trait FiltersMoneyMovements
{
    /**
     * @param  Builder<static>  $query
     * @param  array{q?: ?string, method?: ?string, from?: ?string, to?: ?string}  $filters
     */
    protected function applyMoneyFilters(Builder $query, array $filters, string $dateColumn): void
    {
        $method = PaymentMethod::tryFrom((string) ($filters['method'] ?? ''));
        $term = trim((string) ($filters['q'] ?? ''));

        $query
            ->when($method, fn (Builder $q) => $q->where('method', $method))
            ->when(filled($filters['from'] ?? null), fn (Builder $q) => $q->whereDate($dateColumn, '>=', $filters['from']))
            ->when(filled($filters['to'] ?? null), fn (Builder $q) => $q->whereDate($dateColumn, '<=', $filters['to']))
            ->when($term !== '', fn (Builder $q) => $q->whereHas('reservation', fn (Builder $r) => $r
                ->whereLike('code', "%{$term}%")
                ->orWhereHas('customer', fn (Builder $c) => $c->whereLike('full_name', "%{$term}%"))));
    }
}
