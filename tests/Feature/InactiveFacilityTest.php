<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: fasilitas nonaktif tidak tampil di halaman publik, tetapi tetap dapat dikelola Admin. */
class InactiveFacilityTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    private Facility $active;

    private Facility $inactive;

    protected function setUp(): void
    {
        parent::setUp();

        $location = ['latitude' => -6.2, 'longitude' => 106.8];
        $this->active = $this->makeFacility(['name' => 'Halte Aktif'] + $location);
        $this->inactive = $this->makeFacility([
            'name' => 'Halte Tutup',
            'category_id' => $this->active->category_id,
            'facility_status' => 'inactive',
        ] + $location);
    }

    public function test_inactive_facilities_are_hidden_from_public_lists(): void
    {
        $pages = [
            route('home'),
            route('facilities.index'),
            route('facilities.index', ['q' => 'Halte']),
            route('categories.show', $this->active->category->slug),
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertSee('Halte Aktif')->assertDontSee('Halte Tutup');
        }

        $this->getJson(route('api.facilities.map'))
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.name', 'Halte Aktif');
    }

    public function test_public_totals_only_count_active_facilities(): void
    {
        $countsOne = fn ($categories) => $categories->sole()->facilities_count === 1;

        $this->get(route('home'))->assertOk()->assertViewHas('totalFacilities', 1)->assertViewHas('activeCategories', $countsOne);
        $this->get(route('facilities.index'))->assertOk()->assertViewHas('categories', $countsOne);
    }

    public function test_only_admins_can_open_the_detail_page_of_an_inactive_facility(): void
    {
        $this->get(route('facilities.show', $this->active))->assertOk();
        $this->get(route('facilities.show', $this->inactive))->assertNotFound();
        $this->actingAs($this->userWithRole('Masyarakat'))->get(route('facilities.show', $this->inactive))->assertNotFound();
        $this->actingAs($this->userWithRole(Role::ADMIN))->get(route('facilities.show', $this->inactive))->assertOk();
    }

    public function test_admins_still_see_inactive_facilities_in_the_admin_panel(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->get(route('admin.facilities.index'))
            ->assertOk()
            ->assertSee('Halte Aktif')
            ->assertSee('Halte Tutup');
    }

    private function userWithRole(string $name): User
    {
        $role = Role::firstOrCreate(['role_name' => $name]);

        return User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);
    }
}
