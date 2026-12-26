<?php

namespace Tests\Feature;

use App\Models\Region;
use Database\Seeders\PerbaikanDataDemoSeeder;
use Database\Seeders\RegionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class RegionSeederTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_jatinegara_punya_kelurahan_dan_makasar_ada_di_jakarta_timur(): void
    {
        $this->seed(RegionSeeder::class);

        $jakartaTimur = Region::where('code', '31.75')->firstOrFail();
        $jatinegara = Region::where('name', 'Jatinegara')->where('level', 'KECAMATAN')->firstOrFail();
        $makasar = Region::where('name', 'Makasar')->where('level', 'KECAMATAN')->firstOrFail();

        $this->assertSame($jakartaTimur->region_id, $makasar->parent_id);
        $this->assertSame(8, Region::where('parent_id', $jatinegara->region_id)->count());
        $this->assertSame(5, Region::where('parent_id', $makasar->region_id)->count());
        $this->getJson('/api/wilayah?parent_id='.$jatinegara->region_id)->assertOk()->assertJsonFragment(['name' => 'Kampung Melayu']);
    }

    public function test_seeder_bisa_dijalankan_ulang_dan_menghubungkan_terminal_ke_kelurahan(): void
    {
        $this->seed(RegionSeeder::class);
        $this->seed(RegionSeeder::class);
        $facility = $this->makeFacility(['name' => 'Terminal Kampung Melayu', 'region_id' => null]);

        $this->seed(PerbaikanDataDemoSeeder::class);

        $this->assertSame(1, Region::where('code', '31.75.10')->count());
        $this->assertSame('Kampung Melayu', Region::find($facility->fresh()->region_id)?->name);
    }
}
