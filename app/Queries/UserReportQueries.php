<?php

namespace App\Queries;

use App\Models\Report;
use App\Models\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserReportQueries
{
    /**
     * Ringkasan jumlah laporan milik pengguna berdasarkan status.
     *
     * @param  Collection<int, VerificationStatus>  $statuses
     * @return array{total: int, active: int, completed: int}
     */
    public function summary(int $userId, Collection $statuses): array
    {
        $totalsByStatus = Report::where('user_id', $userId)
            ->selectRaw('status_id, COUNT(*) AS total')
            ->groupBy('status_id')
            ->pluck('total', 'status_id');

        $completed = $statuses->firstWhere('status_name', VerificationStatus::COMPLETED);
        $closedIds = $statuses->whereIn('status_name', [
            VerificationStatus::COMPLETED,
            VerificationStatus::REJECTED,
            VerificationStatus::CANCELLED,
        ])->modelKeys();

        return [
            'total' => (int) $totalsByStatus->sum(),
            'active' => (int) $totalsByStatus->except($closedIds)->sum(),
            'completed' => (int) $totalsByStatus->get($completed?->getKey(), 0),
        ];
    }

    /**
     * Daftar laporan milik pengguna dengan pencarian, filter status, dan urutan.
     *
     * @param  array{search: string, status_id: ?int, sort: string}  $filters
     */
    public function paginateForUser(int $userId, array $filters): LengthAwarePaginator
    {
        $search = $filters['search'];
        $statusId = $filters['status_id'];
        $sort = $filters['sort'];
        $direction = $sort === 'oldest' ? 'asc' : 'desc';

        $query = Report::with(['facility', 'issueCategory', 'status'])
            ->where('user_id', $userId);

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('report_number', 'like', "%{$search}%")
                    ->orWhere('report_title', 'like', "%{$search}%")
                    ->orWhereHas('facility', function (Builder $facilityQuery) use ($search): void {
                        $facilityQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($statusId !== null) {
            $query->where('status_id', $statusId);
        }

        $query->orderBy('created_at', $direction)->orderBy('report_id', $direction);

        return $query->paginate(10)->appends($filters);
    }

    /**
     * Susun kronologi laporan dari riwayat verifikasi dan progres tindak lanjut.
     *
     * @return Collection<int, array{label: string, date: mixed}>
     */
    public function timeline(Report $report): Collection
    {
        $entries = [['label' => 'Laporan masuk', 'date' => $report->created_at]];

        foreach ($report->verifications as $verification) {
            $entries = array_merge($entries, $verification->timelineEntries());
        }

        foreach ($report->followUpAssignments as $assignment) {
            $entries = array_merge($entries, $assignment->timelineEntries());
        }

        return collect($entries)->sortBy('date')->values();
    }
}
