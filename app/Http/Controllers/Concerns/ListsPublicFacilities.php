<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Facility;
use App\Models\FacilityAccessibility;
use Illuminate\Database\Eloquent\Builder;

trait ListsPublicFacilities
{
    /** Fasilitas beserta relasi dan jumlah sarana yang dibutuhkan kartu fasilitas. */
    protected function publicFacilities(): Builder
    {
        return Facility::with(['category', 'kotaWilayah', 'kecamatan', 'kelurahan'])
            ->withCount([
                'facilityAccessibilities',
                'facilityAccessibilities as functional_accessibilities_count' => fn (Builder $items) => $items
                    ->where('availability_status', FacilityAccessibility::AVAILABILITY_AVAILABLE)
                    ->where('condition_status', FacilityAccessibility::CONDITION_GOOD),
            ]);
    }
}
