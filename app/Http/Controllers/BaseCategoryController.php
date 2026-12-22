<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

abstract class BaseCategoryController extends Controller
{
    /**
     * @return array{model: class-string<Model>, primaryKey: string, relation: string, countAttribute: string, title: string, routePrefix: string, usageLabel: string, entityLabel: string}
     */
    abstract protected function categoryMeta(): array;

    /**
     * @return array<string, string>
     */
    protected function validateCategoryFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
    }

    /**
     * @param  array<string, string>  $filters
     */
    protected function paginatedCategories(array $filters): LengthAwarePaginator
    {
        $meta = $this->categoryMeta();
        $query = $meta['model']::query()->withCount($meta['relation']);

        if (filled($filters['q'] ?? null)) {
            $query->where('category_name', 'like', '%'.$filters['q'].'%');
        }

        if ($status = ($filters['status'] ?? null)) {
            $query->where('is_active', $status === 'active');
        }

        return $query->orderBy('category_name')
            ->orderBy($meta['primaryKey'])
            ->paginate(15)
            ->withQueryString();
    }

    protected function categoryFormView(Model $category): View
    {
        $meta = $this->categoryMeta();

        return view('manage.categories.form', [
            'category' => $category,
            'title' => $meta['title'],
            'routePrefix' => $meta['routePrefix'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function storeCategory(array $validated): RedirectResponse
    {
        $meta = $this->categoryMeta();

        try {
            $category = $meta['model']::create($validated);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['category_name' => 'Nama kategori sudah digunakan.']);
        }

        return to_route($meta['routePrefix'].'.show', $category)
            ->with('success', $meta['title'].' berhasil ditambahkan.');
    }

    protected function showCategoryView(Model $category): View
    {
        $meta = $this->categoryMeta();
        $category->loadCount($meta['relation']);

        return view('manage.categories.show', [
            'category' => $category,
            'title' => $meta['title'],
            'routePrefix' => $meta['routePrefix'],
            'usageCount' => $category->{$meta['countAttribute']},
            'usageLabel' => $meta['usageLabel'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function updateCategory(Model $category, array $validated): RedirectResponse
    {
        $meta = $this->categoryMeta();

        try {
            $category->update($validated);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['category_name' => 'Nama kategori sudah digunakan.']);
        }

        return to_route($meta['routePrefix'].'.show', $category)
            ->with('success', $meta['title'].' berhasil diperbarui.');
    }

    protected function destroyCategory(Model $category): RedirectResponse
    {
        $meta = $this->categoryMeta();
        $inUseMessage = 'Kategori sedang digunakan '.$meta['entityLabel'].'. Nonaktifkan kategori agar histori tetap tersedia.';

        if ($category->{$meta['relation']}()->exists()) {
            return back()->with('error', $inUseMessage);
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            if (! $this->isForeignKeyConstraint($exception)) {
                throw $exception;
            }

            return back()->with('error', $inUseMessage);
        }

        return to_route($meta['routePrefix'].'.index')
            ->with('success', $meta['title'].' berhasil dihapus.');
    }

    private function isForeignKeyConstraint(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1451
            || str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed');
    }
}
