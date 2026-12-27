<?php

namespace Tests\Browser;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-01 dan PBI-02: Admin mengelola kategori dan fasilitas publik. */
class AdminFacilityTest extends DuskTestCase
{
    public function test_admin_dapat_menambah_dan_menonaktifkan_kategori(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/kategori/baru')
                ->type('category_name', 'Pasar Uji')
                ->clear('slug')->type('slug', 'pasar-uji')
                ->type('description', 'Kategori dari uji Dusk.');
            $this->choose($browser, 'input[name=icon][value=MapPin]');
            $browser->press('Tambah Kategori')->pause(800);

            $this->eventually(fn () => FacilityCategory::where('slug', 'pasar-uji')->exists(), 'Kategori tidak tersimpan.');

            $category = FacilityCategory::where('slug', 'pasar-uji')->firstOrFail();
            $browser->visit('/admin/kategori')->assertSee('Pasar Uji');
            $this->submit($browser, 'button[aria-label="Nonaktifkan Pasar Uji"]');

            $this->eventually(fn () => ! $category->fresh()->is_active, 'Kategori tidak nonaktif.');
        });
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_fasilitas(): void
    {
        $category = FacilityCategory::firstOrFail();

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->admin)
                ->visit('/admin/fasilitas/baru')
                ->type('name', 'Halte Uji Dusk')
                ->type('description', 'Fasilitas dari uji Dusk.')
                ->select('category_id', (string) $category->getKey())
                ->select('accessibility_status', 'AKSES_SEBAGIAN')
                ->type('address', 'Jalan Uji No. 1, Jakarta')
                ->press('Tambah Fasilitas')
                ->pause(800);

            $this->eventually(fn () => Facility::where('name', 'Halte Uji Dusk')->exists(), 'Fasilitas tidak tersimpan.');
            $facility = Facility::where('name', 'Halte Uji Dusk')->firstOrFail();

            $browser->visit('/admin/fasilitas/'.$facility->getKey().'/ubah')
                ->clear('name')->type('name', 'Halte Uji Diubah')
                ->press('Simpan Perubahan')
                ->pause(800);

            $this->eventually(fn () => $facility->fresh()->name === 'Halte Uji Diubah', 'Perubahan fasilitas tidak tersimpan.');

            $browser->visit('/admin/fasilitas?q=Halte+Uji')
                ->click('button[aria-label="Hapus Halte Uji Diubah"]')
                ->waitForText('Hapus fasilitas ini?')
                ->press('Ya, Hapus')
                ->pause(800);

            $this->eventually(fn () => ! Facility::where('name', 'Halte Uji Diubah')->exists(), 'Fasilitas tidak terhapus.');
        });
    }

    public function test_sumber_koordinat_mengikuti_cara_titik_diubah(): void
    {
        $facility = $this->facility();
        $facility->update(['latitude' => -6.19, 'longitude' => 106.83, 'coordinate_source' => 'LOKASI_PERANGKAT']);

        $this->browse(function (Browser $browser) use ($facility) {
            $browser->loginAs($this->admin)
                ->visit('/admin/fasilitas/'.$facility->getKey().'/ubah')
                ->waitFor('#facility-map .leaflet-marker-icon')
                ->assertInputValue('coordinate_source', 'LOKASI_PERANGKAT')
                ->click('button[aria-label="Geser ke utara"]')
                ->assertInputValue('coordinate_source', 'PIN_PETA')
                ->type('latitude', '-6.2')
                ->assertInputValue('coordinate_source', 'MANUAL')
                ->press('Simpan Perubahan')
                ->pause(800);

            $this->eventually(fn () => $facility->fresh()->coordinate_source === 'MANUAL', 'Sumber koordinat tidak tersimpan.');
        });
    }
}
