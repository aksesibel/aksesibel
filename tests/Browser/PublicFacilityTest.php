<?php

namespace Tests\Browser;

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
}
