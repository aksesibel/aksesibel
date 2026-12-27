<?php

namespace Tests\Browser;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-03: beranda, pencarian, detail, dan kategori fasilitas untuk umum. */
class PublicFacilityTest extends DuskTestCase
{
    public function test_tamu_dapat_mencari_dan_membuka_detail_fasilitas(): void
    {
        $facility = $this->facility();

        $this->browse(function (Browser $browser) use ($facility) {
            $browser->logout()
                ->visit('/')
                ->assertSee('Cari fasilitas')
                ->visit('/fasilitas?q='.urlencode($facility->name))
                ->assertSee($facility->name)
                ->visit('/fasilitas/'.$facility->getKey())
                ->assertSee($facility->name)
                ->visit('/kategori/'.$facility->category->slug)
                ->assertSee($facility->category->category_name)
                ->visit('/fasilitas?q=tidakadafasilitasini')
                ->assertDontSee($facility->name);
        });
    }

    public function test_peta_langsung_menampilkan_fasilitas_di_luar_jakarta(): void
    {
        $category = FacilityCategory::create(['category_name' => 'Kategori Peta Uji', 'slug' => 'kategori-peta-uji', 'icon' => 'MapPin', 'is_active' => true]);
        Facility::create([
            'category_id' => $category->getKey(),
            'name' => 'Balai Uji Bandung',
            'description' => 'Fasilitas dari uji Dusk.',
            'address' => 'Jalan Asia Afrika, Bandung',
            'latitude' => -6.9215,
            'longitude' => 107.6071,
            'accessibility_status' => Facility::STATUS_AKSES_PENUH,
        ]);

        $this->browse(function (Browser $browser) use ($category) {
            $browser->logout()
                ->visit('/fasilitas?view=map&category_id='.$category->getKey())
                ->waitForTextIn('#map-status', '1 fasilitas ditemukan di peta.', 10)
                ->assertSeeIn('#map-sheet-body', 'Balai Uji Bandung')
                ->waitFor('#list-map .leaflet-marker-icon');
        });
    }

    public function test_klik_hasil_di_samping_peta_membuka_popup_penanda_yang_berkelompok(): void
    {
        $category = FacilityCategory::create(['category_name' => 'Kategori Popup Uji', 'slug' => 'kategori-popup-uji', 'icon' => 'MapPin', 'is_active' => true]);

        foreach (['Halte Uji Satu' => 107.6071, 'Halte Uji Dua' => 107.6072] as $name => $longitude) {
            Facility::create([
                'category_id' => $category->getKey(),
                'name' => $name,
                'description' => 'Fasilitas dari uji Dusk.',
                'address' => 'Jalan Asia Afrika, Bandung',
                'latitude' => -6.9215,
                'longitude' => $longitude,
                'accessibility_status' => Facility::STATUS_AKSES_PENUH,
            ]);
        }

        $this->browse(function (Browser $browser) use ($category) {
            $browser->logout()
                ->visit('/fasilitas?view=map&category_id='.$category->getKey())
                ->waitForTextIn('#map-status', '2 fasilitas ditemukan di peta.', 10);

            foreach (['Halte Uji Satu', 'Halte Uji Dua'] as $name) {
                $browser->click("[aria-label='Tampilkan {$name} di peta'] span")
                    ->waitForTextIn('.leaflet-popup-content', $name, 10);
            }
        });
    }
}
