<?php

namespace App\Http\Queries;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserFilter
{
    public function __construct(private readonly Request $request) {}

    /**
     * Apply the supported user filters.
     */
    public function apply(Builder $query): Builder
    {
        $filters = $this->request->validate([
            'filter' => ['sometimes', 'array'],
            'filter.role' => ['sometimes', Rule::enum(UserRole::class)],
            'filter.search' => ['sometimes', 'string', 'max:255'],
        ])['filter'] ?? [];

        return $query
            ->when(
                $filters['role'] ?? null,
                fn (Builder $query, string $role) => $query->where('role', $role),
            )
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->where(
                    fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"),
                ),
            );
    }
}
