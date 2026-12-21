<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFollowUpReworkAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->account_status !== 'active') {
            return false;
        }

        $user->loadMissing('role');

        return $user->role?->role_name === Role::ADMIN;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'assignment_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('assigned_to')) {
                    return;
                }

                $officer = User::with('role')->find($this->input('assigned_to'));
                if (! $officer) {
                    return;
                }

                if ($officer->role?->role_name !== Role::FOLLOW_UP_OFFICER) {
                    $validator->errors()->add('assigned_to', 'Pengguna yang ditunjuk bukan Petugas Tindak Lanjut.');
                }

                if ($officer->account_status !== 'active') {
                    $validator->errors()->add('assigned_to', 'Akun petugas yang ditunjuk tidak aktif.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assigned_to.required' => 'Petugas wajib dipilih.',
            'assigned_to.exists' => 'Petugas tidak ditemukan.',
            'assignment_notes.required' => 'Alasan pengerjaan ulang wajib diisi.',
            'assignment_notes.min' => 'Alasan pengerjaan ulang minimal 5 karakter.',
            'assignment_notes.max' => 'Catatan penugasan maksimal 2000 karakter.',
            'due_date.after_or_equal' => 'Tenggat tidak boleh di masa lalu.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'assigned_to' => 'petugas',
            'assignment_notes' => 'alasan pengerjaan ulang',
            'due_date' => 'tenggat',
        ];
    }
}
