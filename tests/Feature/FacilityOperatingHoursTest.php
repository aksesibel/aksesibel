<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: jam operasional fasilitas pada form admin dan halaman detail. */
class FacilityOperatingHoursTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    public function test_closed_and_24_hour_days_are_kept_after_creating_a_facility(): void
    {
        $this->post(route('admin.facilities.store'), $this->payload())->assertSessionHasNoErrors();

        $this->assertHoursAreShown(Facility::firstOrFail());
    }

    public function test_closed_and_24_hour_days_are_kept_after_updating_a_facility(): void
    {
        $facility = $this->makeFacility();

        $this->put(route('admin.facilities.update', $facility), $this->payload())->assertSessionHasNoErrors();

        $this->assertHoursAreShown($facility->fresh());
    }

    public function test_hours_already_stored_in_the_form_format_are_still_readable(): void
    {
        $this->assertHoursAreShown($this->makeFacility([
            'operating_hours' => json_encode($this->payload()['operating_hours']),
        ]));
    }

    public function test_chosen_hours_are_kept_in_the_form_when_validation_fails(): void
    {
        $this->from(route('admin.facilities.create'))
            ->followingRedirects()
            ->post(route('admin.facilities.store'), ['name' => ''] + $this->payload())
            ->assertSee("mode: 'tutup'", false)
            ->assertSee("mode: '24jam'", false);
    }

    private function assertHoursAreShown(Facility $facility): void
    {
        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSeeInOrder(['Senin', '08:00 – 16:00', 'Selasa', 'Buka 24 Jam', 'Rabu', 'Tutup']);

        $this->get(route('admin.facilities.edit', $facility))
            ->assertOk()
            ->assertSeeInOrder(["mode: 'custom'", "mode: '24jam'", "mode: 'tutup'"], false);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'name' => 'Fasilitas Jam Uji',
            'description' => 'Deskripsi uji jam operasional.',
            'category_id' => $this->makeCategory()->category_id,
            'address' => 'Jl. Uji No. 10',
            'accessibility_status' => Facility::STATUS_AKSES_PENUH,
            'operating_hours' => [
                'senin' => ['type' => 'custom', 'open' => '08:00', 'close' => '16:00'],
                'selasa' => ['type' => '24jam', 'open' => null, 'close' => null],
                'rabu' => ['type' => 'tutup', 'open' => null, 'close' => null],
            ],
        ];
    }
}
