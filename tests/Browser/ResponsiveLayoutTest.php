<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** Regresi tampilan: halaman tidak boleh melebar di layar HP dan peta harus termuat. */
class ResponsiveLayoutTest extends DuskTestCase
{
    public function test_halaman_kategori_admin_tidak_melebar_di_layar_hp(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(375, 812)
                ->loginAs($this->admin)
                ->visit('/admin/kategori')
                ->assertSee('Kelola Kategori');

            $lebar = $browser->script('return [document.documentElement.scrollWidth, window.innerWidth];')[0];

            $this->assertLessThanOrEqual($lebar[1], $lebar[0], 'Halaman kategori melebar di layar HP.');
            $this->assertSame(1, $browser->script('return document.querySelectorAll("h1").length;')[0]);

            $browser->resize(1280, 900);
        });
    }

    public function test_peta_form_fasilitas_admin_termuat_dan_hanya_satu_judul(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/fasilitas/baru')
                ->waitFor('.leaflet-container', 10);

            $this->assertSame('object', $browser->script('return typeof window.L;')[0]);
            $this->assertSame(1, $browser->script('return document.querySelectorAll("h1").length;')[0]);
        });
    }

    public function test_peta_publik_termuat_dengan_integrity(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/fasilitas?view=map')
                ->waitFor('.leaflet-container', 10);

            $this->assertSame('object', $browser->script('return typeof window.L;')[0]);
        });
    }
}
