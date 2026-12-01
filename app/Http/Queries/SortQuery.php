<?php

namespace App\Http\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SortQuery
{
    public function __construct(private readonly Request $request) {}

    /**
     * Apply the requested sort order.
     *
     * @param  list<string>  $allowed
     * @param  array<string, string>  $default
     */
    public function apply(Builder|Relation $query, array $allowed, array $default = []): Builder|Relation
    {
        if (! $this->request->filled('sort')) {
            foreach ($default as $column => $direction) {
                $query->orderBy($column, $direction);
            }

            return $query;
        }

        $this->request->validate([
            'sort' => ['string', 'max:255'],
        ]);

        foreach (explode(',', (string) $this->request->query('sort')) as $value) {
            $value = trim($value);

            if ($value === '') {
                continue;
            }

            $direction = str_starts_with($value, '-') ? 'desc' : 'asc';
            $column = ltrim($value, '+-');

            if (! in_array($column, $allowed, true)) {
                throw ValidationException::withMessages([
                    'sort' => "Sorting by [{$column}] is not supported.",
                ]);
            }

            $query->orderBy($column, $direction);
        }

        return $query;
    }
}
