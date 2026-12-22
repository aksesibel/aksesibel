<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFollowUpEvidenceRequest;
use App\Models\FollowUpAssignment;
use App\Models\FollowUpEvidence;
use App\Models\FollowUpProgress;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FollowUpEvidenceController extends Controller
{
    /**
     * Simpan bukti foto untuk entri progres tertentu.
     */
    public function store(StoreFollowUpEvidenceRequest $request, FollowUpAssignment $follow_up_assignment)
    {
        $validated = $request->validated();
        $progressId = (int) $validated['progress_id'];
        $description = $validated['description'] ?? null;
        $photos = $request->file('photos');
        $assignmentId = (int) $follow_up_assignment->getKey();
        $reportId = (int) $follow_up_assignment->report_id;
        $actorId = (int) $request->user()->getKey();
        $storedPaths = [];

        try {
            DB::transaction(function () use ($photos, $assignmentId, $reportId, $actorId, $progressId, $description, &$storedPaths): void {
                $actor = User::with('role')
                    ->lockForUpdate()
                    ->findOrFail($actorId);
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
                        'assignment_status' => 'Penugasan ini telah dibatalkan dan tidak dapat menerima bukti.',
                    ]);
                }

                if ($report->status?->status_name !== 'Dalam Tindak Lanjut') {
                    throw ValidationException::withMessages([
                        'report_status' => 'Bukti hanya dapat diunggah selama laporan berstatus Dalam Tindak Lanjut.',
                    ]);
                }

                $progressExists = FollowUpProgress::query()
                    ->where('progress_id', $progressId)
                    ->where('assignment_id', $assignmentId)
                    ->lockForUpdate()
                    ->exists();

                if (! $progressExists) {
                    throw ValidationException::withMessages([
                        'progress_id' => 'Entri progres yang dipilih tidak sesuai dengan penugasan ini.',
                    ]);
                }

                foreach ($photos as $photo) {
                    $extension = $photo->extension();
                    if (! $extension) {
                        throw new \RuntimeException('Ekstensi file tidak dapat ditentukan dari isi foto.');
                    }

                    $extension = strtolower($extension);
                    if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
                        throw new \RuntimeException('Ekstensi file yang terdeteksi tidak diizinkan.');
                    }

                    $systemName = Str::uuid().'.'.$extension;
                    $directory = "evidence/{$assignmentId}/{$progressId}";

                    $path = $photo->storeAs($directory, $systemName, 'local');

                    // Pastikan storeAs() berhasil sebelum membuat record database
                    if ($path === false || ! $path) {
                        throw new \RuntimeException("Gagal menyimpan file {$systemName} ke penyimpanan lokal.");
                    }

                    $storedPaths[] = $path;

                    FollowUpEvidence::create([
                        'progress_id' => $progressId,
                        'file_path' => $path,
                        'file_type' => $photo->getMimeType(),
                        'uploaded_at' => now(),
                        'description' => $description,
                    ]);
                }
            });
        } catch (AuthorizationException|ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $e) {
            // 1. Catat log kegagalan awal terlebih dahulu sebelum proses pembersihan
            Log::error('Gagal mengunggah bukti tindak lanjut', [
                'assignment_id' => $assignmentId,
                'progress_id' => $progressId,
                'user_id' => $request->user()?->id,
                'error_message' => $e->getMessage(),
                'exception' => $e,
            ]);

            // 2. Tangani pembersihan setiap file secara terpisah agar kegagalan satu file tidak menghentikan yang lain
            $failedCleanupPaths = [];
            $cleanedPaths = [];

            foreach ($storedPaths as $path) {
                if (! $path) {
                    continue;
                }

                try {
                    $disk = Storage::disk('local');
                    if ($disk->exists($path)) {
                        $deleted = $disk->delete($path);
                        if ($deleted) {
                            $cleanedPaths[] = $path;
                        } else {
                            $failedCleanupPaths[] = [
                                'path' => $path,
                                'reason' => 'Storage delete returned false',
                            ];
                        }
                    }
                } catch (\Throwable $cleanupException) {
                    $failedCleanupPaths[] = [
                        'path' => $path,
                        'reason' => $cleanupException->getMessage(),
                    ];
                }
            }

            // 3. Catat path yang gagal dibersihkan untuk penelusuran developer
            if (! empty($failedCleanupPaths)) {
                Log::warning('Pembersihan file bukti tindak lanjut sebagian atau seluruhnya gagal', [
                    'assignment_id' => $assignmentId,
                    'progress_id' => $progressId,
                    'failed_cleanup_paths' => $failedCleanupPaths,
                    'cleaned_paths' => $cleanedPaths,
                ]);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal mengunggah bukti foto. Silakan coba beberapa saat lagi.');
        }

        return redirect()
            ->route('follow-up-assignments.show', $follow_up_assignment->assignment_id)
            ->with('success', 'Bukti berhasil diunggah ('.count($storedPaths).' foto).');
    }

    /**
     * Tampilkan/unduh file bukti (akses terbatas).
     */
    public function show(Request $request, FollowUpEvidence $evidence)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($user->account_status !== 'active') {
            abort(403, 'Akun Anda tidak aktif atau dinonaktifkan.');
        }

        $user->loadMissing('role');
        $roleName = $user->role?->role_name;

        // Muat relasi untuk cek kewenangan
        $evidence->loadMissing('progress.assignment');
        $assignment = $evidence->progress?->assignment;

        if (! $assignment) {
            abort(404);
        }

        // Admin & Pengelola Fasilitas boleh lihat semua
        if (! in_array($roleName, ['Admin', 'Pengelola Fasilitas'], true)) {
            // Petugas hanya boleh lihat miliknya
            if ($roleName === 'Petugas Tindak Lanjut') {
                if ((int) $assignment->assigned_to !== (int) $user->id) {
                    abort(403);
                }
            } else {
                abort(403);
            }
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($evidence->file_path)) {
            abort(404, 'File bukti tidak ditemukan.');
        }

        return $disk->response($evidence->file_path);
    }
}
