<?php

namespace App\Services;

use App\Models\FollowUpAssignment;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Models\VerificationStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use RuntimeException;

class FollowUpAssignmentManagement
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): FollowUpAssignment
    {
        return DB::transaction(function () use ($actor, $data): FollowUpAssignment {
            $currentActor = $this->lockActor($actor, [Role::ADMIN, Role::FACILITY_MANAGER]);
            $report = Report::query()->lockForUpdate()->findOrFail((int) $data['report_id']);

            $this->ensureEligibleReport($report);

            $assignments = $report->followUpAssignments()
                ->orderBy('assignment_id')
                ->lockForUpdate()
                ->get(['assignment_status']);

            if ($assignments->contains(fn (FollowUpAssignment $assignment): bool => in_array(
                $assignment->assignment_status,
                ['assigned', 'in_progress'],
                true,
            ))) {
                throw ValidationException::withMessages([
                    'report_id' => 'Laporan ini masih memiliki penugasan yang berjalan.',
                ]);
            }

            if ($assignments->contains(fn (FollowUpAssignment $assignment): bool => $assignment->assignment_status === 'completed')) {
                throw ValidationException::withMessages([
                    'report_id' => 'Hasil penugasan selesai harus dikonfirmasi atau diminta untuk dikerjakan ulang terlebih dahulu.',
                ]);
            }

            $this->lockActiveOfficer((int) $data['assigned_to']);

            return $report->followUpAssignments()->create([
                'assigned_to' => (int) $data['assigned_to'],
                'assigned_by' => $currentActor->getKey(),
                'assignment_status' => 'assigned',
                'assigned_at' => now(),
                'due_date' => $data['due_date'] ?? null,
                'assignment_notes' => $data['assignment_notes'] ?? null,
            ]);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function requestRework(User $actor, FollowUpAssignment $source, array $data): FollowUpAssignment
    {
        $sourceId = (int) $source->getKey();
        $reportId = (int) $source->report_id;

        return DB::transaction(function () use ($actor, $sourceId, $reportId, $data): FollowUpAssignment {
            $currentActor = $this->lockActor($actor, [Role::ADMIN]);
            $report = Report::query()->lockForUpdate()->findOrFail($reportId);
            $this->ensureEligibleReport($report, 'assignment_status');

            $assignments = $report->followUpAssignments()
                ->orderBy('assignment_id')
                ->lockForUpdate()
                ->get();
            $source = $assignments->firstWhere('assignment_id', $sourceId);

            if (! $source || $source->assignment_status !== 'completed') {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Pengerjaan ulang hanya dapat diminta untuk hasil penugasan yang selesai.',
                ]);
            }

            $latestCompletedId = $report->followUpAssignments()
                ->where('assignment_status', 'completed')
                ->orderByDesc('assigned_at')
                ->orderByDesc('assignment_id')
                ->value('assignment_id');

            if ((int) $latestCompletedId !== $sourceId) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Tinjau hasil penugasan terbaru sebelum meminta pengerjaan ulang.',
                ]);
            }

            $activeStatuses = ['assigned', 'in_progress'];
            $hasOpenAssignment = $assignments->contains(
                fn (FollowUpAssignment $assignment): bool => in_array($assignment->assignment_status, $activeStatuses, true),
            );
            $hasActiveRework = $assignments->contains(
                fn (FollowUpAssignment $assignment): bool => (int) $assignment->rework_of_assignment_id === $sourceId
                    && in_array($assignment->assignment_status, [...$activeStatuses, 'completed'], true),
            );

            if ($hasOpenAssignment || $hasActiveRework) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Laporan ini sudah memiliki penugasan yang berjalan atau menunggu konfirmasi.',
                ]);
            }

            $this->lockActiveOfficer((int) $data['assigned_to']);

            return $report->followUpAssignments()->create([
                'assigned_to' => (int) $data['assigned_to'],
                'assigned_by' => $currentActor->getKey(),
                'assignment_status' => 'assigned',
                'assigned_at' => now(),
                'due_date' => $data['due_date'] ?? null,
                'assignment_notes' => $data['assignment_notes'],
                'rework_of_assignment_id' => $sourceId,
            ]);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function confirmCompletion(User $actor, Report $report, array $data): void
    {
        DB::transaction(function () use ($actor, $report, $data): void {
            $currentActor = $this->lockActor($actor, [Role::ADMIN]);
            $currentReport = Report::query()->lockForUpdate()->findOrFail($report->getKey());
            $this->ensureEligibleReport($currentReport, 'assignment_status');

            $assignments = $currentReport->followUpAssignments()
                ->orderBy('assignment_id')
                ->lockForUpdate()
                ->get(['assignment_status']);

            $hasCompletedAssignment = $assignments->contains(
                fn (FollowUpAssignment $assignment): bool => $assignment->assignment_status === 'completed',
            );
            $hasOpenAssignment = $assignments->contains(
                fn (FollowUpAssignment $assignment): bool => in_array($assignment->assignment_status, ['assigned', 'in_progress'], true),
            );

            if (! $hasCompletedAssignment || $hasOpenAssignment) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Pastikan ada hasil tugas yang selesai dan tidak ada penugasan yang masih berjalan sebelum mengonfirmasi laporan.',
                ]);
            }

            $completedStatus = VerificationStatus::where('status_name', 'Selesai')->first();
            if (! $completedStatus) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Status Selesai belum tersedia untuk mengonfirmasi laporan.',
                ]);
            }

            $changedAt = now();
            $previousStatusId = $currentReport->status_id;
            $verification = $currentReport->verifications()->create([
                'verifier_id' => $currentActor->getKey(),
                'verification_result' => $completedStatus->status_name,
                'notes' => $data['notes'] ?? null,
                'verified_at' => $changedAt,
            ]);

            $verification->histories()->create([
                'actor_id' => $currentActor->getKey(),
                'previous_status_id' => $previousStatusId,
                'new_status_id' => $completedStatus->getKey(),
                'notes' => $data['notes'] ?? null,
                'changed_at' => $changedAt,
            ]);

            if (! $currentReport->changeStatus($completedStatus)) {
                throw new RuntimeException('Gagal memperbarui status laporan menjadi Selesai.');
            }
        }, attempts: 3);
    }

    /** @param list<string> $allowedRoles */
    private function lockActor(User $actor, array $allowedRoles): User
    {
        $currentActor = User::with('role')->lockForUpdate()->findOrFail($actor->getKey());

        if ($currentActor->account_status !== 'active' || ! in_array($currentActor->role?->role_name, $allowedRoles, true)) {
            throw new AuthorizationException('Akun atau kewenangan Anda sudah berubah.');
        }

        return $currentActor;
    }

    private function ensureEligibleReport(Report $report, string $errorField = 'report_id'): void
    {
        if (! Report::eligibleForFollowUpAssignment()->whereKey($report->getKey())->exists()) {
            throw ValidationException::withMessages([
                $errorField => 'Laporan harus berstatus Dalam Tindak Lanjut dan memiliki riwayat penerusan dari status Terverifikasi.',
            ]);
        }
    }

    private function lockActiveOfficer(int $officerId): void
    {
        $officer = User::query()
            ->whereKey($officerId)
            ->where('account_status', 'active')
            ->whereRelation('role', 'role_name', Role::FOLLOW_UP_OFFICER)
            ->lockForUpdate()
            ->first();

        if (! $officer) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Petugas harus memiliki akun aktif dan peran Petugas Tindak Lanjut.',
            ]);
        }
    }

    public static function validateActiveOfficer(Validator $validator, mixed $officerId): void
    {
        if ($validator->errors()->has('assigned_to')) {
            return;
        }

        $officer = User::with('role')->find($officerId);
        if (! $officer) {
            return;
        }

        if ($officer->role?->role_name !== Role::FOLLOW_UP_OFFICER) {
            $validator->errors()->add('assigned_to', 'Pengguna yang ditunjuk bukan Petugas Tindak Lanjut.');
        }

        if ($officer->account_status !== 'active') {
            $validator->errors()->add('assigned_to', 'Akun petugas yang ditunjuk tidak aktif.');
        }
    }
}
