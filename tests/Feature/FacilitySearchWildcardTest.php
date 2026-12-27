<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** Regresi: % dan _ di pencarian fasilitas dulu dianggap wildcard dan menampilkan semua data. */
class FacilitySearchWildcardTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    /** @return array<string, array{string, list<string>}> */
    public static function searches(): array
    {
        return [
            'persen' => ['%', ['Diskon 50% Mart']],
            'garis bawah' => ['_', ['Halte_Uji']],
            'tanda seru' => ['!', ['Ayo! Taman']],
            'garis miring terbalik' => ['\\', ['Blok A\\B']],
            'teks biasa' => ['halte', ['Halte_Uji']],
        ];
    }

    /** @param list<string> $expected */
    #[DataProvider('searches')]
    public function test_special_characters_are_searched_literally(string $search, array $expected): void
    {
        $role = Role::create(['role_name' => Role::ADMIN]);
        $admin = User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);
        $chain = $this->makeRegionChain();
        $category = $this->makeCategory();

        foreach (['Diskon 50% Mart', 'Halte_Uji', 'Ayo! Taman', 'Blok A\\B'] as $name) {
            $this->makeFacility([
                'name' => $name,
                'category_id' => $category->category_id,
                'province_id' => $chain['province']->region_id,
                'latitude' => -6.2,
                'longitude' => 106.8,
            ]);
        }

        $isExpected = fn ($facilities) => $facilities->pluck('name')->all() === $expected;

        $this->get(route('facilities.index', ['q' => $search]))->assertOk()->assertViewHas('facilities', $isExpected);
        $this->get(route('categories.show', ['slug' => $category->slug, 'q' => $search]))->assertOk()->assertViewHas('facilities', $isExpected);
        $this->actingAs($admin)->get(route('admin.facilities.index', ['q' => $search]))->assertOk()->assertViewHas('facilities', $isExpected);

        $map = $this->getJson(route('api.facilities.map', ['q' => $search]))->assertOk();
        $this->assertSame($expected, $map->json('features.*.properties.name'));
    }
}
