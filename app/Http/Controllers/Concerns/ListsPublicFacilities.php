<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Facility;
use App\Models\FacilityAccessibility;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;

trait ListsPublicFacilities
{
    /** Fasilitas aktif beserta relasi dan jumlah sarana yang dibutuhkan kartu fasilitas. */
    protected function publicFacilities(): Builder
    {
        return Facility::where('facility_status', 'active')
            ->with(['category', 'kotaWilayah', 'kecamatan', 'kelurahan'])
            ->withCount([
                'facilityAccessibilities',
                'facilityAccessibilities as functional_accessibilities_count' => fn (Builder $items) => $items
                    ->where('availability_status', FacilityAccessibility::AVAILABILITY_AVAILABLE)
                    ->where('condition_status', FacilityAccessibility::CONDITION_GOOD),
            ]);
    }

    /** Pencarian teks untuk daftar, peta, halaman kategori, dan panel admin, termasuk nama wilayah (provinsi/kota/kecamatan/kelurahan). */
    protected function searchFacilities(Builder $query, string $search): void
    {
        $regionIds = $this->orWhereContains(Region::query(), ['name'], $search)->pluck('region_id');

        $query->where(function ($q) use ($search, $regionIds) {
            $this->orWhereContains($q, ['name', 'address', 'city', 'postal_code'], $search)
                ->orWhereIn('province_id', $regionIds)
                ->orWhereIn('city_region_id', $regionIds)
                ->orWhereIn('district_id', $regionIds)
                ->orWhereIn('region_id', $regionIds);
        });
    }

    /**
     * Cari teks di beberapa kolom apa adanya: % dan _ dari pengguna bukan wildcard.
     *
     * @param  list<string>  $columns
     */
    private function orWhereContains(Builder $query, array $columns, string $search): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        foreach ($columns as $column) {
            $query->orWhereRaw($query->getQuery()->getGrammar()->wrap($column)." like ? escape '!'", [$pattern]);
        }

        return $query;
    }
}
