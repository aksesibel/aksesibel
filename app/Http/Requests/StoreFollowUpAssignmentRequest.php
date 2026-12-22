<?php

namespace App\Http\Requests;

use App\Models\Report;
use App\Models\Role;
use App\Services\FollowUpAssignmentManagement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFollowUpAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->account_status !== 'active') {
            return false;
        }

        $user->loadMissing('role');

        return in_array($user->role?->role_name, [Role::ADMIN, Role::FACILITY_MANAGER], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'report_id' => ['required', 'integer', 'exists:reports,report_id'],
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'assignment_notes' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * Validasi tambahan setelah rules dasar lolos.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateReportEligibility($validator);
                FollowUpAssignmentManagement::validateActiveOfficer($validator, $this->input('assigned_to'));
            },
        ];
    }

    /**
     * Laporan harus memiliki riwayat penerusan yang sah ke tindak lanjut.
     */
    private function validateReportEligibility(Validator $validator): void
    {
        if ($validator->errors()->has('report_id')) {
            return;
        }

        if (! Report::eligibleForFollowUpAssignment()->whereKey($this->input('report_id'))->exists()) {
            $validator->errors()->add(
                'report_id',
                'Laporan harus berstatus Dalam Tindak Lanjut dan memiliki riwayat penerusan dari status Terverifikasi.'
            );
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_id.required' => 'Laporan wajib dipilih.',
            'report_id.exists' => 'Laporan tidak ditemukan.',
            'assigned_to.required' => 'Petugas wajib dipilih.',
            'assigned_to.exists' => 'Petugas tidak ditemukan.',
            'due_date.after_or_equal' => 'Tenggat tidak boleh di masa lalu.',
            'assignment_notes.max' => 'Catatan penugasan maksimal 2000 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'report_id' => 'laporan',
            'assigned_to' => 'petugas',
            'assignment_notes' => 'catatan penugasan',
            'due_date' => 'tenggat',
        ];
    }
}
