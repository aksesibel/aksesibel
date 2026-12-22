<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

trait ManagesCategoryResources
{
    use FiltersManagementIndex;

    protected function categoryIndex(
        Request $request,
        string $modelClass,
        string $usageRelation,
        string $primaryKey,
        string $title,
        string $routePrefix,
        string $usageLabel,
        string $usageAttribute,
        ?array $categoryCounts = null,
    ): View {
        $filters = $this->validateIndexFilters($request, true);
        $categories = $modelClass::query();
        $categories = $this->applySearchFilter($categories, $filters, 'category_name');
        $categories = $this->applyStatusFilter($categories, $filters);
        $categories = $categories
            ->withCount($usageRelation)
            ->orderBy('category_name')
            ->orderBy($primaryKey)
            ->paginate(15)
            ->withQueryString();

        $viewData = [
            'categories' => $categories,
            'title' => $title,
            'routePrefix' => $routePrefix,
            'usageLabel' => $usageLabel,
            'usageAttribute' => $usageAttribute,
        ];

        if ($categoryCounts !== null) {
            $viewData['categoryCounts'] = $categoryCounts;
        }

        return view('manage.categories.index', $viewData);
    }

    protected function categoryForm(Model $category, string $title, string $routePrefix): View
    {
        return view('manage.categories.form', [
            'category' => $category,
            'title' => $title,
            'routePrefix' => $routePrefix,
        ]);
    }

    protected function createCategory(string $modelClass, array $attributes): Model
    {
        try {
            return $modelClass::create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['category_name' => 'Nama kategori sudah digunakan.']);
        }
    }

    protected function updateCategory(Model $category, array $attributes): void
    {
        try {
            $category->update($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['category_name' => 'Nama kategori sudah digunakan.']);
        }
    }
}
