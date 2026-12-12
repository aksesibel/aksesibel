<?php

namespace Tests\Browser;

use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** Akses: daftar, masuk, keluar, dan pembatasan halaman per peran. */
class AuthTest extends DuskTestCase
{
    public function test_tamu_dapat_mendaftar_sebagai_masyarakat(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')
                ->type('name', 'Warga Baru')
                ->type('email', 'baru@dusk.test')
                ->type('password', self::PASSWORD)
                ->type('password_confirmation', self::PASSWORD)
                ->press('Buat akun')
                ->waitForLocation('/account');
        });

        $this->assertSame('Masyarakat', User::where('email', 'baru@dusk.test')->firstOrFail()->role->role_name);
    }

    public function test_setiap_peran_dapat_masuk_dan_keluar(): void
    {
        foreach ([$this->admin, $this->manager, $this->officer, $this->citizen] as $user) {
            $this->browse(function (Browser $browser) use ($user) {
                $browser->visit('/login')
                    ->type('email', $user->email)
                    ->type('password', self::PASSWORD)
                    ->press('Masuk')
                    ->pause(800)
                    ->assertPathIsNot('/login')
                    ->assertAuthenticatedAs($user)
                    ->logout()
                    ->assertGuest();
            });
        }
    }

    public function test_sandi_salah_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', $this->citizen->email)
                ->type('password', 'bukan-sandi-yang-benar')
                ->press('Masuk')
                ->pause(800)
                ->assertPathIs('/login')
                ->assertGuest();
        });
    }

    public function test_akun_ditangguhkan_tidak_dapat_masuk(): void
    {
        $this->citizen->update(['account_status' => 'suspended']);

        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', $this->citizen->email)
                ->type('password', self::PASSWORD)
                ->press('Masuk')
                ->pause(800)
                ->assertGuest();
        });
    }

    public function test_halaman_dibatasi_sesuai_peran(): void
    {
        $forbidden = [
            [$this->citizen, ['/admin/fasilitas', '/verifikasi/antrean', '/follow-up-assignments', '/pengelola/users']],
            [$this->officer, ['/admin/fasilitas', '/verifikasi/antrean', '/follow-up-assignments/create', '/pengelola/statistics']],
            [$this->manager, ['/admin/fasilitas', '/verifikasi/antrean']],
            [$this->admin, ['/pengelola/users', '/accessibility-types']],
        ];

        $this->browse(function (Browser $browser) use ($forbidden) {
            foreach ($forbidden as [$user, $paths]) {
                $browser->loginAs($user);

                foreach ($paths as $path) {
                    $browser->visit($path)->assertSee('403');
                }
            }

            $browser->logout()->visit('/admin/fasilitas')->assertPathIs('/login');
        });
    }
}
