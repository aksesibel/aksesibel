<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait FiltersManagementIndex
{
    protected function validateIndexFilters(Request $request, bool $withStatus = false): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:255'],
        ];

        if ($withStatus) {
            $rules['status'] = ['nullable', 'in:active,inactive'];
        }

        return $request->validate($rules);
    }

    protected function applySearchFilter(Builder $query, array $filters, string $column): Builder
    {
        return $query->when(
            filled($filters['q'] ?? null),
            fn (Builder $query) => $query->where($column, 'like', '%'.$filters['q'].'%'),
        );
    }

    protected function applyStatusFilter(Builder $query, array $filters): Builder
    {
        return $query->when(
            $filters['status'] ?? null,
            fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'),
        );
    }
}
