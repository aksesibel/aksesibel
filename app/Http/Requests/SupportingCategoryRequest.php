<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan bersama kategori fasilitas dan kategori kendala di ruang Pengelola.
 */
abstract class SupportingCategoryRequest extends FormRequest
{
    /** Tabel tempat nama kategori harus unik. */
    protected string $table;

    /** Parameter route berisi kategori yang sedang diubah. */
    protected string $routeParameter;

    public function authorize(): bool
    {
        return $this->user()?->can('manage-supporting-data') ?? false;
    }

    public function rules(): array
    {
        return [
            'category_name' => ['required', 'string', 'max:255', Rule::unique($this->table, 'category_name')->ignore($this->route($this->routeParameter))],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_name.required' => 'Nama kategori wajib diisi.',
            'category_name.string' => 'Nama kategori harus berupa teks.',
            'category_name.max' => 'Nama kategori maksimal 255 karakter.',
            'category_name.unique' => 'Nama kategori sudah digunakan.',
            'description.string' => 'Deskripsi harus berupa teks.',
            'is_active.required' => 'Status kategori wajib dipilih.',
            'is_active.boolean' => 'Status kategori harus aktif atau nonaktif.',
        ];
    }
}
