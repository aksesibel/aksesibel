<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityAccessibility;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use App\Models\VerificationStatus;
use App\Queries\UserReportQueries;
use App\Services\ReportSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const REPORT_RULES = [
        'facility_id' => ['required', 'exists:facilities,facility_id'],
        'issue_category_id' => ['required', 'exists:issue_categories,issue_category_id'],
        'report_title' => ['required', 'string', 'max:255'],
        'description' => ['required', 'string', 'max:5000'],
        'incident_date' => ['required', 'date', 'before_or_equal:today'],
        'specific_location' => ['nullable', 'string', 'max:2000'],
        'is_anonymous' => ['nullable', 'boolean'],
        'evidences' => ['nullable', 'array', 'max:5'],
        'evidences.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        'facility_accessibility_id' => ['nullable', 'exists:facility_accessibilities,facility_accessibility_id'],
    ];

    public function __construct(private readonly UserReportQueries $reportQueries) {}

    /**
     * Menampilkan daftar laporan milik pengguna yang login.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()
                ->route('reports.create')
                ->with('info', 'Silakan login untuk melihat laporan Anda.');
        }

        $search = $request->query('search');
        $filters = [
            'search' => is_string($search) ? trim($search) : '',
            'status_id' => filter_var($request->query('status_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'sort' => $request->query('sort') === 'oldest' ? 'oldest' : 'latest',
        ];

        $userId = (int) auth()->id();
        $statuses = VerificationStatus::orderBy('status_name')->get();
        $summary = $this->reportQueries->summary($userId, $statuses);
        $reports = $this->reportQueries->paginateForUser($userId, $filters);

        return view('reports.index', [
            'reports' => $reports,
            'search' => $filters['search'],
            'statuses' => $statuses,
            'statusId' => $filters['status_id'],
            'sort' => $filters['sort'],
            'summary' => $summary,
        ]);
    }

    /**
     * Menampilkan form pembuatan laporan.
     */
    public function create(): View
    {
        $facilities = Facility::where('facility_status', 'active')
            ->orderBy('name')
            ->get();

        $categories = IssueCategory::active()
            ->orderBy('category_name')
            ->get();

        $activePeriod = null;
        $periodError = null;

        try {
            $activePeriod = ReportingPeriod::forReportDate(now());
        } catch (ValidationException $exception) {
            $periodError = $exception->errors()['period_id'][0];
        }

        return view('reports.create', compact(
            'facilities',
            'categories',
            'activePeriod',
            'periodError',
        ));
    }

    /**
     * Menyimpan laporan dan bukti pendukung.
     */
    public function store(Request $request, ReportSubmission $submission): RedirectResponse
    {
        // Identitas pelapor tidak boleh berasal dari input form.
        if (! auth()->check()) {
            return $this->backWithErrors([
                'authentication' => 'Silakan login terlebih dahulu sebelum mengirim laporan.',
            ]);
        }

        $reportCreatedAt = now();
        $activePeriod = ReportingPeriod::forReportDate($reportCreatedAt);
        $status = VerificationStatus::where('status_name', VerificationStatus::PENDING)->first();

        if (! $status) {
            return $this->backWithErrors(['status' => 'Status awal laporan belum tersedia.']);
        }

        $validated = $request->validate(self::REPORT_RULES);
        $unavailable = $this->unavailableChoice($validated);

        if ($unavailable) {
            return $this->backWithErrors($unavailable);
        }

        try {
            $report = $submission->submit([
                ...$validated,
                'user_id' => auth()->id(),
                'status_id' => $status->status_id,
                'period_id' => $activePeriod->period_id,
                'created_at' => $reportCreatedAt,
                'is_anonymous' => $request->boolean('is_anonymous'),
            ], $request->file('evidences', []));
        } catch (\Throwable $e) {
            report($e);

            return $this->backWithErrors(['submission' => 'Laporan gagal disimpan. Silakan coba kembali.']);
        }

        return redirect()
            ->route('reports.show', $report->report_id)
            ->with('success', 'Laporan berhasil dikirim.');
    }

    /**
     * Pastikan item, fasilitas, dan kategori yang dipilih masih bisa dilaporkan.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, string> Kosong bila semua pilihan tersedia.
     */
    private function unavailableChoice(array $validated): array
    {
        $accessibilityId = $validated['facility_accessibility_id'] ?? null;

        if ($accessibilityId && ! FacilityAccessibility::where('facility_accessibility_id', $accessibilityId)
            ->where('facility_id', $validated['facility_id'])
            ->exists()) {
            return ['facility_accessibility_id' => 'Item aksesibilitas tidak sesuai dengan fasilitas yang dipilih.'];
        }

        if (! Facility::where('facility_id', $validated['facility_id'])->where('facility_status', 'active')->exists()) {
            return ['facility_id' => 'Fasilitas tidak tersedia atau sudah tidak aktif.'];
        }

        if (! IssueCategory::where('issue_category_id', $validated['issue_category_id'])->where('is_active', true)->exists()) {
            return ['issue_category_id' => 'Kategori kendala tidak tersedia atau sudah tidak aktif.'];
        }

        return [];
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function backWithErrors(array $errors): RedirectResponse
    {
        return back()->withErrors($errors)->withInput();
    }

    /**
     * Menampilkan detail laporan milik pengguna yang login.
     */
    public function show(Report $report): View
    {
        abort_unless(
            auth()->check() && $report->user_id === auth()->id(),
            403
        );

        $report->load([
            'facility',
            'facilityAccessibility.accessibilityType',
            'issueCategory',
            'status',
            'period',
            'evidences',
            'verifications.histories.newStatus',
            'followUpAssignments.progress',
        ]);

        $timeline = $this->reportQueries->timeline($report);

        return view('reports.show', compact('report', 'timeline'));
    }

    public function getFacilityAccessibilities(Facility $facility): JsonResponse
    {
        abort_unless($facility->facility_status === 'active', 404);

        $accessibilities = $facility->facilityAccessibilities()
            ->with('accessibilityType')
            ->get();

        return response()->json(
            $accessibilities->map(fn (FacilityAccessibility $item): array => $item->toReportOption())
        );
    }
}
