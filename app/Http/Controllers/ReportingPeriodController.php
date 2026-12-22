<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\DeletesReferencedResources;
use App\Http\Controllers\Concerns\FiltersManagementIndex;
use App\Http\Requests\ReportingPeriodRequest;
use App\Models\ReportingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportingPeriodController extends Controller
{
    use DeletesReferencedResources;
    use FiltersManagementIndex;

    public function index(Request $request): View
    {
        $filters = $this->validateIndexFilters($request);
        $periods = $this->applySearchFilter(ReportingPeriod::query(), $filters, 'period_name')
            ->withCount('reports')
            ->orderByDesc('start_date')->orderByDesc('period_id')
            ->paginate(15)->withQueryString();

        return view('manage.periods.index', compact('periods'));
    }

    public function create(): View
    {
        return view('manage.periods.form', ['period' => new ReportingPeriod]);
    }

    public function store(ReportingPeriodRequest $request): RedirectResponse
    {
        $period = ReportingPeriod::create($request->validated());

        return to_route('manage.reporting-periods.show', $period)->with('success', 'Periode pelaporan berhasil ditambahkan.');
    }

    public function show(ReportingPeriod $reportingPeriod): View
    {
        $reportingPeriod->loadCount('reports');

        return view('manage.periods.show', ['period' => $reportingPeriod]);
    }

    public function edit(ReportingPeriod $reportingPeriod): View
    {
        return view('manage.periods.form', ['period' => $reportingPeriod]);
    }

    public function update(ReportingPeriodRequest $request, ReportingPeriod $reportingPeriod): RedirectResponse
    {
        $reportingPeriod->update($request->validated());

        return to_route('manage.reporting-periods.show', $reportingPeriod)->with('success', 'Periode diperbarui. Laporan yang terhubung tetap pada periode ini.');
    }

    public function destroy(ReportingPeriod $reportingPeriod): RedirectResponse
    {
        $response = $this->deleteReferencedResource(
            $reportingPeriod,
            fn () => $reportingPeriod->reports()->exists(),
            'Periode digunakan laporan dan tidak dapat dihapus. Hubungan laporan harus tetap dipertahankan.',
        );

        if ($response !== null) {
            return $response;
        }

        return to_route('manage.reporting-periods.index')->with('success', 'Periode pelaporan berhasil dihapus.');
    }
}
