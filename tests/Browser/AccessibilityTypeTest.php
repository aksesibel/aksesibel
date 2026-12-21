<?php

namespace Tests\Browser;

use App\Models\AccessibilityType;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-04: Pengujian browser untuk pengelolaan jenis aksesibilitas.
 */
class AccessibilityTypeTest extends DuskTestCase
{
    public function test_index(): void
    {
        AccessibilityType::firstOrCreate(['type_name' => 'Ramp Uji Daftar']);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/accessibility-types?q=Ramp+Uji+Daftar')
                ->assertSee('Ramp Uji Daftar');
        });
    }

    public function test_create(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/accessibility-types/create')
                ->type('type_name', 'Toilet Uji Baru')
                ->type('description', 'Toilet ramah pengguna kursi roda');

            $this->submit($browser, 'main form button[type=submit]');

            $this->eventually(
                fn () => AccessibilityType::where('type_name', 'Toilet Uji Baru')->exists(),
                'Jenis aksesibilitas baru tidak tersimpan.'
            );
        });
    }

    public function test_edit(): void
    {
        $type = AccessibilityType::create([
            'type_name' => 'Handrail Lama',
            'description' => 'Deskripsi awal',
        ]);

        $this->browse(function (Browser $browser) use ($type) {
            $browser->loginAs($this->manager)
                ->visit('/accessibility-types/'.$type->getKey().'/edit')
                ->clear('type_name')
                ->type('type_name', 'Handrail Diperbarui');

            $this->submit($browser, 'main form button[type=submit]');

            $this->eventually(
                fn () => $type->fresh()->type_name === 'Handrail Diperbarui',
                'Perubahan jenis aksesibilitas tidak tersimpan.'
            );
        });
    }

    public function test_delete(): void
    {
        $type = AccessibilityType::create([
            'type_name' => 'Sarana Hapus Uji',
        ]);

        $this->browse(function (Browser $browser) use ($type) {
            $browser->loginAs($this->manager)
                ->visit('/accessibility-types?q=Sarana+Hapus+Uji')
                ->press('Hapus')
                ->acceptDialog()
                ->pause(800);

            $this->eventually(
                fn () => ! AccessibilityType::whereKey($type->getKey())->exists(),
                'Jenis aksesibilitas tidak terhapus.'
            );
        });
    }
}
