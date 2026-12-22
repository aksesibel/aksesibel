<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DeletesReferencedResources;
use App\Http\Controllers\Concerns\ManagesCategoryResources;
use App\Http\Requests\IssueCategoryRequest;
use App\Models\IssueCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueCategoryController extends Controller
{
    use DeletesReferencedResources;
    use ManagesCategoryResources;

    public function index(Request $request): View
    {
        $statusCounts = IssueCategory::query()
            ->selectRaw('is_active, COUNT(*) AS total')
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        return $this->categoryIndex(
            $request,
            IssueCategory::class,
            'reports',
            'issue_category_id',
            'Kategori Kendala',
            'manage.issue-categories',
            'laporan',
            'reports_count',
            [
                'Total kategori kendala' => $statusCounts->sum(),
                'Kategori aktif' => (int) $statusCounts->get(1, 0),
                'Kategori nonaktif' => (int) $statusCounts->get(0, 0),
            ],
        );
    }

    public function create(): View
    {
        return $this->categoryForm(new IssueCategory, 'Kategori Kendala', 'manage.issue-categories');
    }

    public function store(IssueCategoryRequest $request): RedirectResponse
    {
        $category = $this->createCategory(IssueCategory::class, $request->validated());

        return to_route('manage.issue-categories.show', $category)->with('success', 'Kategori kendala berhasil ditambahkan.');
    }

    public function show(IssueCategory $issueCategory): View
    {
        $issueCategory->loadCount('reports');

        return view('manage.categories.show', [
            'category' => $issueCategory,
            'title' => 'Kategori Kendala',
            'routePrefix' => 'manage.issue-categories',
            'usageCount' => $issueCategory->reports_count,
            'usageLabel' => 'laporan',
        ]);
    }

    public function edit(IssueCategory $issueCategory): View
    {
        return $this->categoryForm($issueCategory, 'Kategori Kendala', 'manage.issue-categories');
    }

    public function update(IssueCategoryRequest $request, IssueCategory $issueCategory): RedirectResponse
    {
        $this->updateCategory($issueCategory, $request->validated());

        return to_route('manage.issue-categories.show', $issueCategory)->with('success', 'Kategori kendala berhasil diperbarui.');
    }

    public function destroy(IssueCategory $issueCategory): RedirectResponse
    {
        $response = $this->deleteReferencedResource(
            $issueCategory,
            fn () => $issueCategory->reports()->exists(),
            'Kategori sedang digunakan laporan. Nonaktifkan kategori agar histori tetap tersedia.',
        );

        if ($response !== null) {
            return $response;
        }

        return to_route('manage.issue-categories.index')->with('success', 'Kategori kendala berhasil dihapus.');
    }
}
