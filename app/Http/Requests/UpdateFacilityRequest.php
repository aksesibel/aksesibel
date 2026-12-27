<?php

namespace App\Http\Requests;

class UpdateFacilityRequest extends StoreFacilityRequest
{
    private const REGION_FIELDS = ['province_id', 'city_region_id', 'district_id', 'region_id'];

    /**
     * Dropdown wilayah yang nonaktif tidak ikut dikirim browser. Tanpa nilai
     * kosong eksplisit, wilayah lama akan tertinggal saat induknya diganti.
     */
    protected function prepareForValidation(): void
    {
        if ($this->hasAny(self::REGION_FIELDS)) {
            $this->mergeIfMissing(array_fill_keys(self::REGION_FIELDS, null));
        }
    }
}
