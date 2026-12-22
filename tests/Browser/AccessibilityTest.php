<?php

namespace Tests\Browser;

use App\Models\AccessibilityInspection;
use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-04, PBI-05, PBI-06: jenis, sarana, dan pemeriksaan aksesibilitas. */
class AccessibilityTest extends DuskTestCase
{
    private function makeAccessibility(): FacilityAccessibility
    {
        return FacilityAccessibility::create([
            'facility_id' => $this->facility()->getKey(),
            'accessibility_type_id' => AccessibilityType::firstOrCreate(['type_name' => 'Ramp Uji'])->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);
    }

    public function test_pbi04_pengelola_dapat_mengelola_jenis_aksesibilitas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/accessibility-types/create')
                ->type('type_name', 'Toilet Uji');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => AccessibilityType::where('type_name', 'Toilet Uji')->exists(), 'Jenis tidak tersimpan.');

            $type = AccessibilityType::where('type_name', 'Toilet Uji')->firstOrFail();
            $browser->visit('/accessibility-types/'.$type->getKey().'/edit')
                ->clear('type_name')->type('type_name', 'Toilet Uji Diubah');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => $type->fresh()->type_name === 'Toilet Uji Diubah', 'Perubahan jenis tidak tersimpan.');

            $browser->visit('/accessibility-types?q=Toilet+Uji')->press('Hapus')->acceptDialog()->pause(800);
            $this->eventually(fn () => ! AccessibilityType::whereKey($type->getKey())->exists(), 'Jenis tidak terhapus.');
        });
    }

    public function test_pbi05_pengelola_dapat_menambah_dan_mengubah_sarana(): void
    {
        $type = AccessibilityType::create(['type_name' => 'Lift Uji']);

        $this->browse(function (Browser $browser) use ($type) {
            $browser->loginAs($this->manager)
                ->visit('/facility-accessibilities/create')
                ->select('facility_id', (string) $this->facility()->getKey())
                ->select('accessibility_type_id', (string) $type->getKey())
                ->select('availability_status', 'available')
                ->select('condition_status', 'good')
                ->type('location_description', 'Dekat pintu utama');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => FacilityAccessibility::where('accessibility_type_id', $type->getKey())->exists(), 'Sarana tidak tersimpan.');

            $item = FacilityAccessibility::where('accessibility_type_id', $type->getKey())->firstOrFail();
            $browser->visit('/facility-accessibilities/'.$item->getKey().'/edit')
                ->select('condition_status', 'minor_damage');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => $item->fresh()->condition_status === 'minor_damage', 'Perubahan sarana tidak tersimpan.');
        });
    }

    public function test_pbi06_pemeriksaan_dicatat_atas_nama_pengelola(): void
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

    public function test_pbi06_tanggal_masa_depan_ditolak(): void
    {
        $item = $this->makeAccessibility();

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->manager)->visit('/facility-accessibilities/'.$item->getKey());
            // Lepas batas di browser agar validasi server yang diuji.
            $browser->script('document.querySelector("#inspection_date").removeAttribute("max")');
            $browser->value('#inspection_date', now()->addDays(3)->toDateString())->select('condition_result', 'good');
            $this->submit($browser, 'main form button[type=submit]');
            $browser->assertSee('Tanggal pemeriksaan tidak boleh di masa depan.');
        });

        $this->assertDatabaseCount('accessibility_inspections', 0);
    }

    public function test_pbi06_pemeriksaan_lama_tidak_menimpa_kondisi_terkini(): void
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
        $this->assertSame('good', $item->fresh()->condition_status, 'Pemeriksaan bertanggal lama menimpa kondisi terkini.');
    }
}
