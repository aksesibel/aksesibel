<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use App\Services\OperatingHours;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function invalidHours(): array
    {
        return [
            'jam di luar rentang' => [['type' => 'custom', 'open' => '08:00', 'close' => '99:99'], 'close', 'Jam tutup Senin harus berformat JJ:MM, misalnya 08:00.'],
            'jam berupa teks' => [['type' => 'custom', 'open' => 'pagi', 'close' => '16:00'], 'open', 'Jam buka Senin harus berformat JJ:MM, misalnya 08:00.'],
            'jam berupa array' => [['type' => 'custom', 'open' => ['08:00'], 'close' => '16:00'], 'open', 'Jam buka Senin harus berformat JJ:MM, misalnya 08:00.'],
            'jam tutup kosong' => [['type' => 'custom', 'open' => '08:00', 'close' => ''], 'close', 'Jam tutup Senin wajib diisi.'],
            'jam buka kosong' => [['type' => 'custom', 'open' => '', 'close' => '16:00'], 'open', 'Jam buka Senin wajib diisi.'],
            'pilihan tidak dikenal' => [['type' => 'libur'], 'type', 'Pilihan jam Senin tidak valid.'],
        ];
    }

    /** @param array<string, mixed> $monday */
    #[DataProvider('invalidHours')]
    public function test_invalid_hours_are_rejected_and_the_form_still_opens(array $monday, string $field, string $message): void
    {
        $payload = ['operating_hours' => ['senin' => $monday]] + $this->payload();

        $this->post(route('admin.facilities.store'), $payload)
            ->assertSessionHasErrors(["operating_hours.senin.{$field}" => $message]);

        $this->from(route('admin.facilities.create'))
            ->followingRedirects()
            ->post(route('admin.facilities.store'), $payload)
            ->assertOk()
            ->assertSee($message);

        $this->assertDatabaseCount('facilities', 0);
    }

    public function test_unknown_days_are_rejected(): void
    {
        $this->post(route('admin.facilities.store'), ['operating_hours' => ['libur' => ['type' => 'tutup']]] + $this->payload())
            ->assertSessionHasErrors('operating_hours');
    }

    public function test_leftover_times_are_ignored_for_closed_and_24_hour_days(): void
    {
        $hours = [
            'senin' => ['type' => 'tutup', 'open' => '08:00', 'close' => ''],
            'selasa' => ['type' => '24jam', 'open' => '', 'close' => '16:00'],
        ];

        $this->post(route('admin.facilities.store'), ['operating_hours' => $hours] + $this->payload())->assertSessionHasNoErrors();

        $this->assertSame(
            ['senin' => ['closed' => true], 'selasa' => ['buka_24_jam' => true]],
            json_decode(Facility::firstOrFail()->operating_hours, true),
        );
    }

    public function test_overnight_and_empty_hours_are_accepted(): void
    {
        $hours = [
            'senin' => ['type' => 'custom', 'open' => '18:00', 'close' => '02:00'],
            'selasa' => ['type' => 'custom', 'open' => '', 'close' => ''],
        ];

        $this->post(route('admin.facilities.store'), ['operating_hours' => $hours] + $this->payload())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_midnight_closing_time_can_be_edited(): void
    {
        $facility = $this->makeFacility(['operating_hours' => json_encode(['senin' => ['open' => '05:00', 'close' => '24:00']])]);

        $this->get(route('admin.facilities.edit', $facility))->assertOk()->assertSee('value="00:00"', false)->assertDontSee('value="24:00"', false);
    }

    public function test_hours_section_is_hidden_when_every_day_is_empty(): void
    {
        $empty = ['type' => 'custom', 'open' => '', 'close' => ''];

        $this->post(route('admin.facilities.store'), ['operating_hours' => array_fill_keys(OperatingHours::DAYS, $empty)] + $this->payload())
            ->assertSessionHasNoErrors();

        $this->get(route('facilities.show', Facility::firstOrFail()))->assertOk()->assertDontSee('Jam Operasional');
    }

    public function test_empty_day_is_shown_as_not_filled_in(): void
    {
        $facility = $this->makeFacility(['operating_hours' => json_encode([
            'senin' => ['open' => '08:00', 'close' => '16:00'],
            'selasa' => ['open' => null, 'close' => null],
            'rabu' => ['closed' => true],
        ])]);

        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSeeInOrder(['Senin', '08:00 – 16:00', 'Selasa', 'Belum diisi', 'Rabu', 'Tutup'])
            ->assertDontSee('– – –');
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
