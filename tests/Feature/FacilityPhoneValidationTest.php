<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: nomor telepon pada form fasilitas. */
class FacilityPhoneValidationTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    /** @return array<string, array{string, string}> */
    public static function validPhones(): array
    {
        return [
            'telepon rumah dengan kode area' => ['(021) 3140050', 'tel:0213140050'],
            'dengan tanda hubung' => ['0812-3456-789', 'tel:08123456789'],
            'kode negara dengan spasi' => ['+62 21 3140050', 'tel:+62213140050'],
            'hanya angka' => ['08123456789', 'tel:08123456789'],
        ];
    }

    #[DataProvider('validPhones')]
    public function test_common_phone_formats_are_accepted_and_callable(string $phone, string $link): void
    {
        $this->post(route('admin.facilities.store'), $this->payload($phone))->assertSessionHasNoErrors();

        $facility = Facility::firstOrFail();
        $this->assertSame($phone, $facility->phone);
        $this->get(route('facilities.show', $facility))->assertSee('href="'.$link.'"', false)->assertSee($phone);
    }

    /** @return array<string, array{string}> */
    public static function invalidPhones(): array
    {
        return [
            'huruf' => ['telepon'],
            'huruf di antara angka' => ['0812abc3456789'],
            'terlalu pendek' => ['(021) 123'],
            'terlalu panjang' => ['0812345678901234'],
            'awalan tidak dikenal' => ['99 3140050'],
            'hanya tanda baca' => ['(---) ---- ----'],
        ];
    }

    #[DataProvider('invalidPhones')]
    public function test_invalid_phone_is_rejected(string $phone): void
    {
        $this->post(route('admin.facilities.store'), $this->payload($phone))->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('facilities', 0);
    }

    /** @return array<string, mixed> */
    private function payload(string $phone): array
    {
        return [
            'name' => 'Fasilitas Telepon Uji',
            'description' => 'Deskripsi uji telepon.',
            'category_id' => $this->makeCategory()->category_id,
            'address' => 'Jl. Uji No. 10',
            'accessibility_status' => Facility::STATUS_AKSES_PENUH,
            'phone' => $phone,
        ];
    }
}
