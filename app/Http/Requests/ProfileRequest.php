<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'password' => ['nullable', 'string', Password::min(12), 'confirmed'],
            'role_id' => ['prohibited'],
            'account_status' => ['prohibited'],
        ];
    }
}
