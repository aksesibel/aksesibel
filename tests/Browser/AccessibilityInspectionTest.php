<?php

namespace Tests\Browser;

use App\Models\AccessibilityInspection;
use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-06: Pengujian browser untuk pencatatan & riwayat pemeriksaan aksesibilitas.
 */
class AccessibilityInspectionTest extends DuskTestCase
{
    private function makeAccessibility(): FacilityAccessibility
    {
        return FacilityAccessibility::create([
            'facility_id' => $this->facility()->getKey(),
            'accessibility_type_id' => AccessibilityType::firstOrCreate(['type_name' => 'Ramp Inspeksi Uji'])->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);
    }

    public function test_record_inspection(): void
    {
        $item = $this->makeAccessibility();

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities/'.$item->getKey())
                ->value('#inspection_date', now()->toDateString())
                ->select('condition_result', 'major_damage')
                ->type('information_source', 'Uji lapangan');

            $this->submit($browser, 'main form button[type=submit]');
            $browser->assertSee('Hasil pemeriksaan berhasil dicatat.');
        });

        $this->assertSame($this->manager->getKey(), (int) AccessibilityInspection::firstOrFail()->inspector_id);
        $this->assertSame('major_damage', $item->fresh()->condition_status);
    }

    public function test_reject_future_date(): void
    {
        $item = $this->makeAccessibility();

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities/'.$item->getKey());

            // Lepas atribut max di browser agar validasi server yang diuji.
            $browser->script('document.querySelector("#inspection_date").removeAttribute("max")');
            $browser->value('#inspection_date', now()->addDays(3)->toDateString())
                ->select('condition_result', 'good');

            $this->submit($browser, 'main form button[type=submit]');
            $browser->assertSee('Tanggal pemeriksaan tidak boleh di masa depan.');
        });

        $this->assertDatabaseCount('accessibility_inspections', 0);
    }

    public function test_keep_latest_condition(): void
    {
        $item = $this->makeAccessibility();

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager);

            foreach ([[now(), 'good'], [now()->subMonth(), 'major_damage']] as [$date, $result]) {
                $browser->visit('/facility-accessibilities/'.$item->getKey())
                    ->value('#inspection_date', $date->toDateString())
                    ->select('condition_result', $result);

                $this->submit($browser, 'main form button[type=submit]');
            }
        });

        $this->assertDatabaseCount('accessibility_inspections', 2);
        $this->assertSame('good', $item->fresh()->condition_status);
    }
}
