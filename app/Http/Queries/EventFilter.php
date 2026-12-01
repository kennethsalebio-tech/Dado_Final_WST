<?php

namespace App\Http\Queries;

use App\Enums\EventStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventFilter
{
    public function __construct(private readonly Request $request) {}

    /**
     * Apply the supported query filters.
     */
    public function apply(Builder|Relation $query): Builder|Relation
    {
        $filters = $this->validated();

        return $query
            ->when(
                $filters['name'] ?? null,
                fn (Builder $query, string $name) => $query->where('name', 'like', "%{$name}%"),
            )
            ->when(
                $filters['location'] ?? null,
                fn (Builder $query, string $location) => $query->where('location', 'like', "%{$location}%"),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['min_budget'] ?? null,
                fn (Builder $query, string $minimum) => $query->where('budget', '>=', $minimum),
            )
            ->when(
                $filters['max_budget'] ?? null,
                fn (Builder $query, string $maximum) => $query->where('budget', '<=', $maximum),
            )
            ->when(
                $filters['starts_after'] ?? null,
                fn (Builder $query, string $date) => $query->where(
                    'starts_at',
                    '>=',
                    CarbonImmutable::parse($date)->startOfDay(),
                ),
            )
            ->when(
                $filters['starts_before'] ?? null,
                fn (Builder $query, string $date) => $query->where(
                    'starts_at',
                    '<=',
                    CarbonImmutable::parse($date)->endOfDay(),
                ),
            )
            ->when(
                filter_var($filters['upcoming'] ?? false, FILTER_VALIDATE_BOOL),
                fn (Builder $query) => $query->where('starts_at', '>=', now()),
            );
    }

    /**
     * Validate and return the filter array.
     *
     * @return array<string, mixed>
     */
    private function validated(): array
    {
        $filters = $this->request->validate([
            'filter' => ['sometimes', 'array'],
            'filter.name' => ['sometimes', 'string', 'max:255'],
            'filter.location' => ['sometimes', 'string', 'max:255'],
            'filter.status' => ['sometimes', Rule::enum(EventStatus::class)],
            'filter.min_budget' => ['sometimes', 'numeric', 'min:0'],
            'filter.max_budget' => ['sometimes', 'numeric', 'min:0'],
            'filter.starts_after' => ['sometimes', 'date'],
            'filter.starts_before' => ['sometimes', 'date'],
            'filter.upcoming' => ['sometimes', Rule::in(['true', 'false', '1', '0'])],
        ])['filter'] ?? [];

        if (
            isset($filters['min_budget'], $filters['max_budget'])
            && (float) $filters['min_budget'] > (float) $filters['max_budget']
        ) {
            throw ValidationException::withMessages([
                'filter.min_budget' => 'The minimum budget must not exceed the maximum budget.',
            ]);
        }

        return $filters;
    }
}
