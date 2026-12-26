<?php

namespace Database\Seeders;

use App\Models\FacilityAccessibility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan data demo yang sudah tersimpan (temuan uji eksploratif 26 Des 2026).
 * Aman dijalankan berulang:
 *   php artisan db:seed --class=RegionSeeder --force
 *   php artisan db:seed --class=PerbaikanDataDemoSeeder --force
 */
class PerbaikanDataDemoSeeder extends Seeder
{
    public function run(): void
    {
        // F-07: Terminal Kampung Melayu belum terhubung ke kelurahannya.
        $kampungMelayu = DB::table('regions')->where('code', '31.75.01.1002')->value('region_id');
        if ($kampungMelayu) {
            DB::table('facilities')
                ->where('name', 'Terminal Kampung Melayu')
                ->whereNull('region_id')
                ->update(['region_id' => $kampungMelayu]);
        }

        // F-08: sarana yang tidak tersedia tidak punya kondisi fisik.
        DB::table('facility_accessibilities')
            ->where('availability_status', FacilityAccessibility::AVAILABILITY_UNAVAILABLE)
            ->whereNotNull('condition_status')
            ->update(['condition_status' => null]);
    }
}
