<?php

namespace Tests\Feature;

use App\Models\Region;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class FacilitySearchTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $jakarta = $this->makeRegion(Region::LEVEL_PROVINSI, 'DKI Jakarta');
        $this->makeFacility(['name' => 'Taman Literasi Uji', 'province_id' => $jakarta->region_id, 'latitude' => -6.2, 'longitude' => 106.8]);
        $this->makeFacility(['name' => 'Perpustakaan Uji', 'province_id' => $jakarta->region_id, 'latitude' => -6.2, 'longitude' => 106.8]);
    }

    public function test_pencarian_frasa_dicocokkan_per_kata_di_daftar_fasilitas(): void
    {
        $this->get(route('facilities.index', ['q' => 'taman di Jakarta']))
            ->assertOk()
            ->assertSee('Taman Literasi Uji')
            ->assertDontSee('Perpustakaan Uji');

        $this->get(route('facilities.index', ['q' => 'taman di Bandung']))
            ->assertOk()
            ->assertDontSee('Taman Literasi Uji');
    }

    public function test_pencarian_per_kata_juga_berlaku_di_data_peta(): void
    {
        $this->getJson('/api/fasilitas/peta?q='.urlencode('taman di Jakarta'))
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.name', 'Taman Literasi Uji');
    }
}
