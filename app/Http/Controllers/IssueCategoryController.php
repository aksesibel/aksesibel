<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueCategoryRequest;
use App\Models\IssueCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueCategoryController extends BaseCategoryController
{
    protected function categoryMeta(): array
    {
        return [
            'model' => IssueCategory::class,
            'primaryKey' => 'issue_category_id',
            'relation' => 'reports',
            'countAttribute' => 'reports_count',
            'title' => 'Kategori kendala',
            'routePrefix' => 'manage.issue-categories',
            'usageLabel' => 'laporan',
            'entityLabel' => 'laporan',
        ];
    }

    public function index(Request $request): View
    {
        $filters = $this->validateCategoryFilters($request);

        return view('manage.categories.index', [
            'categoryCounts' => $this->issueCategoryCounts(),
            'categories' => $this->paginatedCategories($filters),
            'title' => 'Kategori Kendala',
            'routePrefix' => 'manage.issue-categories',
            'usageLabel' => 'laporan',
            'usageAttribute' => 'reports_count',
        ]);
    }

    public function create(): View
    {
        return $this->categoryFormView(new IssueCategory);
    }

    public function store(IssueCategoryRequest $request): RedirectResponse
    {
        return $this->storeCategory($request->validated());
    }

    public function show(IssueCategory $issueCategory): View
    {
        return $this->showCategoryView($issueCategory);
    }

    public function edit(IssueCategory $issueCategory): View
    {
        return $this->categoryFormView($issueCategory);
    }

    public function update(IssueCategoryRequest $request, IssueCategory $issueCategory): RedirectResponse
    {
        return $this->updateCategory($issueCategory, $request->validated());
    }

    public function destroy(IssueCategory $issueCategory): RedirectResponse
    {
        return $this->destroyCategory($issueCategory);
    }

    /**
     * @return array<string, int>
     */
    private function issueCategoryCounts(): array
    {
        $statusCounts = IssueCategory::query()
            ->selectRaw('is_active, COUNT(*) AS total')
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        return [
            'Total kategori kendala' => $statusCounts->sum(),
            'Kategori aktif' => (int) $statusCounts->get(1, 0),
            'Kategori nonaktif' => (int) $statusCounts->get(0, 0),
        ];
    }
}
