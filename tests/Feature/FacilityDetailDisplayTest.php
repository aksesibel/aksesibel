<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class FacilityDetailDisplayTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_ikon_sarana_mengikuti_kondisinya(): void
    {
        $facility = $this->makeFacility();
        FacilityAccessibility::create([
            'facility_id' => $facility->getKey(),
            'accessibility_type_id' => AccessibilityType::create(['type_name' => 'Ramp'])->getKey(),
            'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
            'condition_status' => FacilityAccessibility::CONDITION_MINOR_DAMAGE,
        ]);

        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSee('Rusak ringan')
            ->assertSee('mt-0.5 shrink-0 text-amber-700', false)
            ->assertDontSee('mt-0.5 shrink-0 text-emerald-700', false);
    }
}
