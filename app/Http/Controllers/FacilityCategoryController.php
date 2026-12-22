<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DeletesReferencedResources;
use App\Http\Controllers\Concerns\ManagesCategoryResources;
use App\Http\Requests\FacilityCategoryRequest;
use App\Models\FacilityCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityCategoryController extends Controller
{
    use DeletesReferencedResources;
    use ManagesCategoryResources;

    public function index(Request $request): View
    {
        return $this->categoryIndex(
            $request,
            FacilityCategory::class,
            'facilities',
            'category_id',
            'Kategori Fasilitas',
            'manage.facility-categories',
            'fasilitas',
            'facilities_count',
        );
    }

    public function create(): View
    {
        return $this->categoryForm(new FacilityCategory, 'Kategori Fasilitas', 'manage.facility-categories');
    }

    public function store(FacilityCategoryRequest $request): RedirectResponse
    {
        $category = $this->createCategory(FacilityCategory::class, $request->validated());

        return to_route('manage.facility-categories.show', $category)->with('success', 'Kategori fasilitas berhasil ditambahkan.');
    }

    public function show(FacilityCategory $facilityCategory): View
    {
        $facilityCategory->loadCount('facilities');

        return view('manage.categories.show', [
            'category' => $facilityCategory,
            'title' => 'Kategori Fasilitas',
            'routePrefix' => 'manage.facility-categories',
            'usageCount' => $facilityCategory->facilities_count,
            'usageLabel' => 'fasilitas',
        ]);
    }

    public function edit(FacilityCategory $facilityCategory): View
    {
        return $this->categoryForm($facilityCategory, 'Kategori Fasilitas', 'manage.facility-categories');
    }

    public function update(FacilityCategoryRequest $request, FacilityCategory $facilityCategory): RedirectResponse
    {
        $this->updateCategory($facilityCategory, $request->validated());

        return to_route('manage.facility-categories.show', $facilityCategory)->with('success', 'Kategori fasilitas berhasil diperbarui.');
    }

    public function destroy(FacilityCategory $facilityCategory): RedirectResponse
    {
        $response = $this->deleteReferencedResource(
            $facilityCategory,
            fn () => $facilityCategory->facilities()->exists(),
            'Kategori sedang digunakan fasilitas. Nonaktifkan kategori agar histori tetap tersedia.',
        );

        if ($response !== null) {
            return $response;
        }

        return to_route('manage.facility-categories.index')->with('success', 'Kategori fasilitas berhasil dihapus.');
    }
}
