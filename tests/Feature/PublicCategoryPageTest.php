<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class PublicCategoryPageTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_halaman_kategori_menampilkan_jumlah_sarana_berfungsi(): void
    {
        $category = $this->makeCategory();
        $facility = $this->makeFacility(['category_id' => $category->getKey(), 'name' => 'Stasiun Uji']);
        foreach (['Ramp', 'Lift'] as $index => $name) {
            FacilityAccessibility::create([
                'facility_id' => $facility->getKey(),
                'accessibility_type_id' => AccessibilityType::create(['type_name' => $name])->getKey(),
                'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
                'condition_status' => $index === 0 ? FacilityAccessibility::CONDITION_GOOD : FacilityAccessibility::CONDITION_MINOR_DAMAGE,
            ]);
        }

        $this->get(route('categories.show', $category->slug))
            ->assertOk()
            ->assertSee('Stasiun Uji')
            ->assertSee('1 dari 2 sarana berfungsi')
            ->assertDontSee('Informasi sarana belum tercatat');
    }
}
