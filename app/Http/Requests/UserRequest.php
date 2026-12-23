<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-supporting-data') ?? false;
    }

    /**
     * Simpan email dalam huruf kecil tanpa spasi agar tidak ada akun ganda
     * yang hanya berbeda huruf besar/kecil.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'role_id')->whereIn('role_name', Role::USER_MANAGEABLE_ROLES)],
            'account_status' => ['required', Rule::in(User::STATUSES)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(12), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.exists' => 'Pilih peran Masyarakat, Admin, Pengelola Fasilitas, atau Petugas Tindak Lanjut.',
        ];
    }
}
