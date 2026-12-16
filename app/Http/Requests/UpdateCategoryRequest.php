<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Unique;

/**
 * Sama dengan StoreCategoryRequest, kecuali nama dan slug milik kategori
 * yang sedang diubah tidak dianggap duplikat.
 */
class UpdateCategoryRequest extends StoreCategoryRequest
{
    protected function uniqueCategory(string $column): Unique
    {
        return parent::uniqueCategory($column)->ignore($this->route('category')->category_id, 'category_id');
    }
}
