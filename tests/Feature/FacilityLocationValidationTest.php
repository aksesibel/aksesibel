<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * Validasi lokasi pada form tambah/ubah fasilitas (admin).
 */
class FacilityLocationValidationTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Fasilitas Lokasi Uji',
            'description' => 'Deskripsi uji lokasi.',
            'category_id' => $this->makeCategory()->category_id,
            'address' => 'Jl. Uji No. 10',
            'accessibility_status' => Facility::STATUS_AKSES_PENUH,
        ], $overrides);
    }

    public function test_latitude_di_luar_rentang_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'latitude' => 95,
            'longitude' => 106.8,
        ]))->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_longitude_di_luar_rentang_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'latitude' => -6.2,
            'longitude' => 200,
        ]))->assertSessionHasErrors('longitude');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_hanya_latitude_diisi_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'latitude' => -6.2,
        ]))->assertSessionHasErrors('longitude');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_hanya_longitude_diisi_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'longitude' => 106.8,
        ]))->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_kode_pos_bukan_5_digit_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'postal_code' => '12',
        ]))->assertSessionHasErrors('postal_code');

        $this->post(route('admin.facilities.store'), $this->payload([
            'postal_code' => 'ABCDE',
        ]))->assertSessionHasErrors('postal_code');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_kode_pos_5_digit_diterima(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'postal_code' => '10110',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_hierarki_wilayah_tidak_konsisten_ditolak(): void
    {
        $chain = $this->makeRegionChain();
        $otherDistrict = $this->makeRegion(Region::LEVEL_KECAMATAN, 'Kecamatan Lain', $chain['city']->region_id);
        $otherVillage = $this->makeRegion(Region::LEVEL_KELURAHAN, 'Kelurahan Lain', $otherDistrict->region_id);

        // Kelurahan berasal dari kecamatan lain → hierarki tidak konsisten
        $this->post(route('admin.facilities.store'), $this->payload([
            'province_id' => $chain['province']->region_id,
            'city_region_id' => $chain['city']->region_id,
            'district_id' => $chain['district']->region_id,
            'region_id' => $otherVillage->region_id,
        ]))->assertSessionHasErrors('region_id');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_provinsi_harus_berupa_wilayah_tingkat_provinsi(): void
    {
        $chain = $this->makeRegionChain();
        $facility = $this->makeFacilityWithRegions();
        $payload = $this->payload(['province_id' => $chain['village']->region_id]);
        $error = ['province_id' => 'Provinsi yang dipilih tidak valid.'];

        $this->post(route('admin.facilities.store'), $payload)->assertSessionHasErrors($error);
        $this->put(route('admin.facilities.update', $facility), $payload)->assertSessionHasErrors($error);

        $this->assertDatabaseCount('facilities', 1);
        $this->assertNotSame($chain['village']->region_id, $facility->fresh()->province_id);
    }

    public function test_wilayah_yang_tidak_ada_ditolak(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload(['province_id' => 999999]))
            ->assertSessionHasErrors(['province_id' => 'Provinsi yang dipilih tidak valid.']);
    }

    public function test_wilayah_berbentuk_array_ditolak_tanpa_merusak_form(): void
    {
        $this->from(route('admin.facilities.create'))
            ->followingRedirects()
            ->post(route('admin.facilities.store'), $this->payload(['province_id' => ['1'], 'city_region_id' => ['2']]))
            ->assertOk()
            ->assertSee('Provinsi yang dipilih tidak valid.')
            ->assertSee('Kota/Kabupaten yang dipilih tidak valid.');

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_hierarki_wilayah_konsisten_diterima(): void
    {
        $chain = $this->makeRegionChain();

        $this->post(route('admin.facilities.store'), $this->payload([
            'province_id' => $chain['province']->region_id,
            'city_region_id' => $chain['city']->region_id,
            'district_id' => $chain['district']->region_id,
            'region_id' => $chain['village']->region_id,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_koordinat_di_luar_indonesia_hanya_memberi_peringatan(): void
    {
        $response = $this->post(route('admin.facilities.store'), $this->payload([
            'latitude' => 10,
            'longitude' => 50,
        ]));

        // Bukan error — fasilitas tetap tersimpan, tetapi diberi peringatan.
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('coord_warning');
        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_peringatan_koordinat_tampil_di_daftar_fasilitas_setelah_disimpan(): void
    {
        $facility = $this->makeFacility();
        $outside = $this->payload(['latitude' => 10, 'longitude' => 50]);
        $warning = 'Koordinat yang dimasukkan berada di luar wilayah Indonesia.';

        $this->followingRedirects()
            ->post(route('admin.facilities.store'), $outside)
            ->assertSee('Fasilitas berhasil ditambahkan.')
            ->assertSee($warning);

        $this->followingRedirects()
            ->put(route('admin.facilities.update', $facility), $outside)
            ->assertSee('Fasilitas berhasil diperbarui.')
            ->assertSee($warning);

        $this->get(route('admin.facilities.index'))->assertOk()->assertDontSee($warning);
    }

    public function test_koordinat_valid_menyimpan_waktu_pembaruan_koordinat(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload([
            'latitude' => -6.2,
            'longitude' => 106.8,
        ]))->assertSessionHasNoErrors();

        $facility = Facility::first();

        $this->assertNotNull($facility);
        $this->assertTrue($facility->hasCoordinates());
        $this->assertNotNull($facility->coordinate_updated_at);
        $this->assertNull(session('coord_warning'));
    }

    public function test_fasilitas_di_garis_khatulistiwa_mencatat_waktu_koordinat(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload(['latitude' => '0', 'longitude' => '109.3225']))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('coord_warning');

        $facility = Facility::firstOrFail();

        $this->assertTrue($facility->hasCoordinates());
        $this->assertNotNull($facility->coordinate_updated_at);
    }

    public function test_waktu_koordinat_tidak_berubah_jika_titiknya_sama(): void
    {
        $facility = $this->makeFacilityWithOldCoordinates();

        foreach ([['latitude' => '-6.2000000', 'longitude' => '106.8'], []] as $coordinates) {
            $this->put(route('admin.facilities.update', $facility), $this->payload(['name' => 'Nama Baru'] + $coordinates))
                ->assertSessionHasNoErrors();

            $this->assertSame('2026-01-02', $facility->fresh()->coordinate_updated_at?->toDateString());
        }
    }

    public function test_waktu_koordinat_berubah_jika_titiknya_dipindah(): void
    {
        $this->freezeSecond();
        $facility = $this->makeFacilityWithOldCoordinates();

        $this->put(route('admin.facilities.update', $facility), $this->payload(['latitude' => -6.2, 'longitude' => 106.9]))
            ->assertSessionHasNoErrors();

        $this->assertEquals(now(), $facility->fresh()->coordinate_updated_at);
    }

    public function test_waktu_koordinat_dikosongkan_jika_titiknya_dihapus(): void
    {
        $facility = $this->makeFacilityWithOldCoordinates();

        $this->put(route('admin.facilities.update', $facility), $this->payload(['latitude' => '', 'longitude' => '']))
            ->assertSessionHasNoErrors();

        $this->assertFalse($facility->fresh()->hasCoordinates());
        $this->assertNull($facility->fresh()->coordinate_updated_at);
    }

    private function makeFacilityWithOldCoordinates(): Facility
    {
        return $this->makeFacility(['latitude' => -6.2, 'longitude' => 106.8, 'coordinate_updated_at' => '2026-01-02 08:00:00']);
    }

    public function test_sumber_koordinat_kosong_disimpan_sebagai_input_manual(): void
    {
        foreach ([[], ['latitude' => -6.2, 'longitude' => 106.8]] as $coordinates) {
            $this->post(route('admin.facilities.store'), $this->payload(['coordinate_source' => ''] + $coordinates))
                ->assertRedirectToRoute('admin.facilities.index')
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(['MANUAL', 'MANUAL'], Facility::pluck('coordinate_source')->all());
    }

    public function test_sumber_koordinat_kosong_tidak_mengubah_sumber_tersimpan(): void
    {
        $facility = $this->makeFacility(['latitude' => -6.2, 'longitude' => 106.8, 'coordinate_source' => 'PIN_PETA']);

        $this->put(route('admin.facilities.update', $facility), $this->payload(['coordinate_source' => '']))
            ->assertRedirectToRoute('admin.facilities.index')
            ->assertSessionHasNoErrors();

        $this->assertSame('PIN_PETA', $facility->fresh()->coordinate_source);
    }

    public function test_halaman_form_tambah_menampilkan_pemilih_lokasi(): void
    {
        $chain = $this->makeRegionChain();

        $this->get(route('admin.facilities.create'))
            ->assertOk()
            ->assertSee('Lokasi')
            ->assertSee('Wilayah Administratif')
            ->assertSee('Geser titik tanpa mouse')
            ->assertSee($chain['province']->name);
    }

    public function test_halaman_form_ubah_menampilkan_koordinat_tersimpan(): void
    {
        $chain = $this->makeRegionChain();
        $facility = $this->makeFacility([
            'latitude' => -6.2,
            'longitude' => 106.8,
            'province_id' => $chain['province']->region_id,
            'city_region_id' => $chain['city']->region_id,
            'district_id' => $chain['district']->region_id,
            'region_id' => $chain['village']->region_id,
        ]);

        $this->get(route('admin.facilities.edit', $facility->facility_id))
            ->assertOk()
            ->assertSee('Geser titik tanpa mouse')
            ->assertSee('-6.2', false);
    }

    /** Dropdown yang nonaktif di form tidak ikut terkirim oleh browser. */
    public function test_ganti_provinsi_mengosongkan_wilayah_lama_di_bawahnya(): void
    {
        $facility = $this->makeFacilityWithRegions();
        $newProvince = $this->makeRegion(Region::LEVEL_PROVINSI, 'Provinsi Baru');

        $this->put(route('admin.facilities.update', $facility), $this->payload([
            'province_id' => $newProvince->region_id,
            'city_region_id' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertRegions($facility, [$newProvince->region_id, null, null, null]);
    }

    public function test_mengosongkan_provinsi_mengosongkan_semua_wilayah(): void
    {
        $facility = $this->makeFacilityWithRegions();

        $this->put(route('admin.facilities.update', $facility), $this->payload(['province_id' => '']))
            ->assertSessionHasNoErrors();

        $this->assertRegions($facility, [null, null, null, null]);
    }

    public function test_wilayah_tetap_jika_tidak_ikut_dikirim(): void
    {
        $facility = $this->makeFacilityWithRegions();
        $regions = array_values($facility->only(['province_id', 'city_region_id', 'district_id', 'region_id']));

        $this->put(route('admin.facilities.update', $facility), $this->payload())->assertSessionHasNoErrors();

        $this->assertRegions($facility, $regions);
    }

    public function test_pilihan_wilayah_tetap_ada_setelah_form_tambah_gagal_divalidasi(): void
    {
        $chain = $this->makeRegionChain();
        $regions = $this->regionInput($chain);

        $this->from(route('admin.facilities.create'))
            ->followingRedirects()
            ->post(route('admin.facilities.store'), $this->payload(['name' => ''] + $regions))
            ->assertOk()
            ->assertViewHas('selectedRegions', $regions)
            ->assertViewHas('cities', fn ($cities) => $cities->contains($chain['city']))
            ->assertViewHas('districts', fn ($districts) => $districts->contains($chain['district']))
            ->assertViewHas('villages', fn ($villages) => $villages->contains($chain['village']));
    }

    public function test_form_ubah_memakai_wilayah_yang_baru_dipilih_setelah_gagal_divalidasi(): void
    {
        $facility = $this->makeFacilityWithRegions();
        $newProvince = $this->makeRegion(Region::LEVEL_PROVINSI, 'Provinsi Baru');
        $newCity = $this->makeRegion(Region::LEVEL_KOTA_KABUPATEN, 'Kota Baru', $newProvince->region_id);

        $this->from(route('admin.facilities.edit', $facility))
            ->followingRedirects()
            ->put(route('admin.facilities.update', $facility), $this->payload([
                'name' => '',
                'province_id' => $newProvince->region_id,
                'city_region_id' => '',
            ]))
            ->assertOk()
            ->assertViewHas('selectedRegions', [
                'province_id' => $newProvince->region_id,
                'city_region_id' => null,
                'district_id' => null,
                'region_id' => null,
            ])
            ->assertViewHas('cities', fn ($cities) => $cities->modelKeys() === [$newCity->region_id])
            ->assertViewHas('districts', fn ($districts) => $districts->isEmpty());
    }

    /**
     * @param  array{province: Region, city: Region, district: Region, village: Region}  $chain
     * @return array<string, int>
     */
    private function regionInput(array $chain): array
    {
        return [
            'province_id' => $chain['province']->region_id,
            'city_region_id' => $chain['city']->region_id,
            'district_id' => $chain['district']->region_id,
            'region_id' => $chain['village']->region_id,
        ];
    }

    private function makeFacilityWithRegions(): Facility
    {
        $chain = $this->makeRegionChain();

        return $this->makeFacility([
            'province_id' => $chain['province']->region_id,
            'city_region_id' => $chain['city']->region_id,
            'district_id' => $chain['district']->region_id,
            'region_id' => $chain['village']->region_id,
        ]);
    }

    /** @param list<int|null> $expected provinsi, kota, kecamatan, kelurahan */
    private function assertRegions(Facility $facility, array $expected): void
    {
        $facility->refresh();

        $this->assertSame($expected, [
            $facility->province_id, $facility->city_region_id, $facility->district_id, $facility->region_id,
        ]);
    }
}
