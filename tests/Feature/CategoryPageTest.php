<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\Facility;
use App\Models\FacilityAccessibility;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-02: halaman publik per kategori. */
class CategoryPageTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_card_shows_how_many_accessibility_items_work(): void
    {
        $facility = $this->makeFacility();
        $this->addAccessibility($facility, 'Ramp', FacilityAccessibility::CONDITION_GOOD);
        $this->addAccessibility($facility, 'Lift', FacilityAccessibility::CONDITION_MAJOR_DAMAGE);

        $this->get(route('categories.show', $facility->category->slug))
            ->assertOk()
            ->assertSee('1 dari 2 sarana berfungsi')
            ->assertDontSee('Informasi sarana belum tercatat.');
    }

    public function test_card_without_accessibility_items_says_so(): void
    {
        $facility = $this->makeFacility();

        $this->get(route('categories.show', $facility->category->slug))
            ->assertOk()
            ->assertSee('Informasi sarana belum tercatat.');
    }

    public function test_search_finds_region_names_and_postal_codes_within_the_category(): void
    {
        $regions = $this->makeRegionChain();
        $location = ['province_id' => $regions['province']->region_id, 'region_id' => $regions['village']->region_id, 'postal_code' => '40111'];
        $facility = $this->makeFacility(['name' => 'Halte Mawar'] + $location);
        $this->makeFacility(['name' => 'Halte Melati', 'category_id' => $facility->category_id]);
        $this->makeFacility(['name' => 'Taman Kategori Lain'] + $location);

        foreach (['Provinsi Uji', 'Kelurahan Uji', '40111'] as $search) {
            $this->get(route('categories.show', ['slug' => $facility->category->slug, 'q' => $search]))
                ->assertOk()
                ->assertViewHas('facilities', fn ($facilities) => $facilities->pluck('name')->all() === ['Halte Mawar']);
        }
    }

    public function test_query_count_does_not_grow_with_the_number_of_facilities(): void
    {
        $regions = $this->makeRegionChain();
        $attributes = [
            'category_id' => $this->makeCategory()->category_id,
            'city_region_id' => $regions['city']->region_id,
            'region_id' => $regions['village']->region_id,
        ];
        $url = route('categories.show', $this->makeFacility($attributes)->category->slug);

        $queriesForOne = $this->countQueries($url);

        foreach (range(1, 5) as $ignored) {
            $this->makeFacility($attributes);
        }

        $this->assertSame($queriesForOne, $this->countQueries($url));
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    private function addAccessibility(Facility $facility, string $type, string $condition): void
    {
        FacilityAccessibility::create([
            'facility_id' => $facility->facility_id,
            'accessibility_type_id' => AccessibilityType::create(['type_name' => $type])->getKey(),
            'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
            'condition_status' => $condition,
        ]);
    }
}
