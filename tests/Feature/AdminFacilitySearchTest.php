<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: pencarian fasilitas di panel Admin. */
class AdminFacilitySearchTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    /** @return array<string, array{string}> */
    public static function searches(): array
    {
        return [
            'nama' => ['Balai Warga'],
            'alamat' => ['Jl. Mawar'],
            'kota' => ['Bandung'],
            'kode pos' => ['40111'],
            'provinsi' => ['Provinsi Uji'],
            'kelurahan' => ['Kelurahan Uji'],
        ];
    }

    #[DataProvider('searches')]
    public function test_admin_can_search_facilities_by_every_location_field(string $search): void
    {
        $role = Role::create(['role_name' => Role::ADMIN]);
        $admin = User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);
        $chain = $this->makeRegionChain();

        $this->makeFacility([
            'name' => 'Balai Warga',
            'address' => 'Jl. Mawar No. 5',
            'city' => 'Bandung',
            'postal_code' => '40111',
            'province_id' => $chain['province']->region_id,
            'region_id' => $chain['village']->region_id,
        ]);
        $this->makeFacility(['name' => 'Halte Lain']);

        $this->actingAs($admin)
            ->get(route('admin.facilities.index', ['q' => $search]))
            ->assertOk()
            ->assertViewHas('facilities', fn ($facilities) => $facilities->pluck('name')->all() === ['Balai Warga']);
    }
}
