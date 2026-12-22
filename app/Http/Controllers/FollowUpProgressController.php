<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFollowUpProgressRequest;
use App\Models\FollowUpAssignment;
use App\Models\FollowUpProgress;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FollowUpProgressController extends Controller
{
    /**
     * Simpan catatan progres baru untuk penugasan tindak lanjut.
     */
    public function store(StoreFollowUpProgressRequest $request, FollowUpAssignment $follow_up_assignment): RedirectResponse
    {
        $validated = $request->validated();
        $assignmentId = (int) $follow_up_assignment->getKey();
        $reportId = (int) $follow_up_assignment->report_id;

        DB::transaction(function () use ($validated, $request, $assignmentId, $reportId): void {
            $actor = User::with('role')
                ->lockForUpdate()
                ->findOrFail($request->user()->getKey());
            $report = Report::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($reportId);
            $assignment = FollowUpAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignmentId);

            $isSupervisor = in_array($actor->role?->role_name, [Role::ADMIN, Role::FACILITY_MANAGER], true);
            $isAssignedOfficer = $actor->role?->role_name === Role::FOLLOW_UP_OFFICER
                && (int) $assignment->assigned_to === (int) $actor->getKey();

            if ($actor->account_status !== 'active' || (! $isSupervisor && ! $isAssignedOfficer)) {
                throw new AuthorizationException('Akun atau kewenangan Anda sudah berubah.');
            }

            if ((int) $assignment->report_id !== (int) $report->getKey()) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Penugasan ini tidak lagi terkait dengan laporan yang sah.',
                ]);
            }

            if (in_array(strtolower((string) $assignment->assignment_status), ['cancelled', 'dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Penugasan ini telah dibatalkan dan tidak dapat menerima pembaruan progres.',
                ]);
            }

            if ($assignment->assignment_status === 'completed') {
                throw ValidationException::withMessages([
                    'assignment_status' => 'Penugasan ini sudah selesai. Hubungi Admin jika perlu pengerjaan ulang.',
                ]);
            }

            if ($report->status?->status_name !== 'Dalam Tindak Lanjut') {
                throw ValidationException::withMessages([
                    'report_status' => 'Laporan terkait belum diteruskan atau tidak dalam status tindak lanjut yang sah.',
                ]);
            }

            FollowUpProgress::create([
                'assignment_id' => $assignment->assignment_id,
                'actor_id' => $request->user()->id,
                'progress_status' => $validated['progress_status'],
                'action_description' => $validated['action_description'],
                'recorded_at' => now(),
            ]);

            // Transisi status penugasan mengikuti progres yang baru dicatat.
            $statusLower = strtolower(trim($validated['progress_status']));
            if (in_array($statusLower, ['selesai', 'completed', 'tuntas'], true)) {
                $assignment->update(['assignment_status' => 'completed']);
            } elseif ($assignment->assignment_status === 'assigned') {
                $assignment->update(['assignment_status' => 'in_progress']);
            }
        }, attempts: 3);

        return redirect()
            ->route('follow-up-assignments.show', $follow_up_assignment->assignment_id)
            ->with('success', 'Catatan progres penanganan berhasil disimpan.');
    }
}
