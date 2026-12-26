<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class FacilityDetailDisplayTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_ikon_sarana_mengikuti_kondisinya(): void
    {
        $facility = $this->makeFacility();
        FacilityAccessibility::create([
            'facility_id' => $facility->getKey(),
            'accessibility_type_id' => AccessibilityType::create(['type_name' => 'Ramp'])->getKey(),
            'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
            'condition_status' => FacilityAccessibility::CONDITION_MINOR_DAMAGE,
        ]);

        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSee('Rusak ringan')
            ->assertSee('mt-0.5 shrink-0 text-amber-700', false)
            ->assertDontSee('mt-0.5 shrink-0 text-emerald-700', false);
    }

    public function test_kartu_fasilitas_tidak_mengulang_nama_kelurahan_yang_ada_di_alamat(): void
    {
        $chain = $this->makeRegionChain();
        $chain['village']->update(['name' => 'Cideng']);
        $this->makeFacility([
            'name' => 'RSUD Uji',
            'address' => 'Jl. Kyai Caringin No.7, Cideng',
            'region_id' => $chain['village']->region_id,
            'city_region_id' => $chain['city']->region_id,
        ]);

        $this->get(route('facilities.index'))
            ->assertOk()
            ->assertSee('Jl. Kyai Caringin No.7, Cideng, Kota Uji')
            ->assertDontSee('Cideng, Cideng');
    }
}
