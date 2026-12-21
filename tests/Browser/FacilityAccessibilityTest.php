<?php

namespace Tests\Browser;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-05: Pengujian browser untuk pengelolaan data aksesibilitas fasilitas.
 */
class FacilityAccessibilityTest extends DuskTestCase
{
    public function test_index(): void
    {
        $type = AccessibilityType::firstOrCreate(['type_name' => 'Guiding Block Daftar']);

        FacilityAccessibility::create([
            'facility_id' => $this->facility()->getKey(),
            'accessibility_type_id' => $type->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities?q=Guiding+Block+Daftar')
                ->assertSee('Guiding Block Daftar');
        });
    }

    public function test_create(): void
    {
        $type = AccessibilityType::create(['type_name' => 'Lift Uji Baru']);

        $this->browse(function (Browser $browser) use ($type) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities/create')
                ->select('facility_id', (string) $this->facility()->getKey())
                ->select('accessibility_type_id', (string) $type->getKey())
                ->select('availability_status', 'available')
                ->select('condition_status', 'good')
                ->type('location_description', 'Dekat lobi utama');

            $this->submit($browser, 'main form button[type=submit]');

            $this->eventually(
                fn () => FacilityAccessibility::where('accessibility_type_id', $type->getKey())->exists(),
                'Data sarana aksesibilitas tidak tersimpan.'
            );
        });
    }

    public function test_edit(): void
    {
        $type = AccessibilityType::create(['type_name' => 'Parkir Uji Edit']);

        $item = FacilityAccessibility::create([
            'facility_id' => $this->facility()->getKey(),
            'accessibility_type_id' => $type->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities/'.$item->getKey().'/edit')
                ->select('condition_status', 'minor_damage');

            $this->submit($browser, 'main form button[type=submit]');

            $this->eventually(
                fn () => $item->fresh()->condition_status === 'minor_damage',
                'Perubahan data sarana aksesibilitas tidak tersimpan.'
            );
        });
    }

    public function test_delete(): void
    {
        $type = AccessibilityType::create(['type_name' => 'Ramp Uji Hapus']);

        $item = FacilityAccessibility::create([
            'facility_id' => $this->facility()->getKey(),
            'accessibility_type_id' => $type->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities?q=Ramp+Uji+Hapus')
                ->press('Hapus')
                ->acceptDialog()
                ->pause(800);

            $this->eventually(
                fn () => ! FacilityAccessibility::whereKey($item->getKey())->exists(),
                'Data sarana aksesibilitas tidak terhapus.'
            );
        });
    }
}
