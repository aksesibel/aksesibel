<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacilityCategoryRequest;
use App\Models\FacilityCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityCategoryController extends BaseCategoryController
{
    protected function categoryMeta(): array
    {
        return [
            'model' => FacilityCategory::class,
            'primaryKey' => 'category_id',
            'relation' => 'facilities',
            'countAttribute' => 'facilities_count',
            'title' => 'Kategori fasilitas',
            'routePrefix' => 'manage.facility-categories',
            'usageLabel' => 'fasilitas',
            'entityLabel' => 'fasilitas',
        ];
    }

    public function index(Request $request): View
    {
        $filters = $this->validateCategoryFilters($request);

        return view('manage.categories.index', [
            'categories' => $this->paginatedCategories($filters),
            'title' => 'Kategori Fasilitas',
            'routePrefix' => 'manage.facility-categories',
            'usageLabel' => 'fasilitas',
            'usageAttribute' => 'facilities_count',
        ]);
    }

    public function create(): View
    {
        return $this->categoryFormView(new FacilityCategory);
    }

    public function store(FacilityCategoryRequest $request): RedirectResponse
    {
        return $this->storeCategory($request->validated());
    }

    public function show(FacilityCategory $facilityCategory): View
    {
        return $this->showCategoryView($facilityCategory);
    }

    public function edit(FacilityCategory $facilityCategory): View
    {
        return $this->categoryFormView($facilityCategory);
    }

    public function update(FacilityCategoryRequest $request, FacilityCategory $facilityCategory): RedirectResponse
    {
        return $this->updateCategory($facilityCategory, $request->validated());
    }

    public function destroy(FacilityCategory $facilityCategory): RedirectResponse
    {
        return $this->destroyCategory($facilityCategory);
    }
}
