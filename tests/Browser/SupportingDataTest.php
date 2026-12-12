<?php

namespace Tests\Browser;

use App\Models\FacilityCategory;
use App\Models\IssueCategory;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-08 serta PBI-16 sampai PBI-18: data pendukung dan statistik. */
class SupportingDataTest extends DuskTestCase
{
    public function test_pbi16_pengelola_dapat_menambah_dan_menangguhkan_pengguna(): void
    {
        $role = Role::where('role_name', 'Masyarakat')->firstOrFail();

        $this->browse(function (Browser $browser) use ($role) {
            $browser->loginAs($this->manager)
                ->visit('/pengelola/users/create')
                ->select('role_id', (string) $role->getKey())
                ->type('name', 'Akun Baru Uji')
                ->type('email', 'akunbaru@dusk.test')
                ->type('password', self::PASSWORD)
                ->type('password_confirmation', self::PASSWORD)
                ->select('account_status', 'active');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => User::where('email', 'akunbaru@dusk.test')->exists(), 'Pengguna tidak tersimpan.');

            $user = User::where('email', 'akunbaru@dusk.test')->firstOrFail();
            $browser->visit('/pengelola/users/'.$user->getKey())->select('#account_status', 'suspended');
            $browser->press('Ubah status')->acceptDialog()->pause(800);
            $this->eventually(fn () => $user->fresh()->account_status === 'suspended', 'Status akun tidak berubah.');

            $browser->visit('/pengelola/users?q=akunbaru')->assertSee('Akun Baru Uji');
        });
    }

    public function test_pbi17_pengelola_dapat_mengelola_kategori_fasilitas(): void
    {
        $this->assertCategoryCrud('/pengelola/facility-categories', FacilityCategory::class, 'Kategori Fasilitas Uji');
    }

    public function test_pbi08_pengelola_dapat_mengelola_kategori_kendala(): void
    {
        $this->assertCategoryCrud('/pengelola/issue-categories', IssueCategory::class, 'Kendala Uji');
    }

    private function assertCategoryCrud(string $base, string $model, string $name): void
    {
        $this->browse(function (Browser $browser) use ($base, $model, $name) {
            $browser->loginAs($this->manager)
                ->visit($base.'/create')
                ->type('category_name', $name)
                ->select('is_active', '1');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => $model::where('category_name', $name)->exists(), 'Kategori tidak tersimpan.');

            $record = $model::where('category_name', $name)->firstOrFail();
            $browser->visit($base.'/'.$record->getKey().'/edit')->clear('category_name')->type('category_name', $name.' Diubah');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => $record->fresh()->category_name === $name.' Diubah', 'Perubahan kategori tidak tersimpan.');

            $browser->visit($base.'/'.$record->getKey())->press('Hapus kategori')->acceptDialog()->pause(800);
            $this->eventually(fn () => ! $model::whereKey($record->getKey())->exists(), 'Kategori tidak terhapus.');
        });
    }

    public function test_pbi18_pengelola_dapat_mengelola_periode_pelaporan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/pengelola/reporting-periods/create')
                ->type('period_name', 'Periode Dusk')
                ->value('#start_date', '2027-03-01')
                ->value('#end_date', '2027-03-31');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => ReportingPeriod::where('period_name', 'Periode Dusk')->exists(), 'Periode tidak tersimpan.');

            // Periode yang bertabrakan harus ditolak.
            $browser->visit('/pengelola/reporting-periods/create')
                ->type('period_name', 'Periode Bentrok')
                ->value('#start_date', '2027-03-15')
                ->value('#end_date', '2027-04-15');
            $this->submit($browser, 'main form button[type=submit]');
            $this->assertFalse(ReportingPeriod::where('period_name', 'Periode Bentrok')->exists(), 'Periode bentrok diterima.');

            $period = ReportingPeriod::where('period_name', 'Periode Dusk')->firstOrFail();
            $browser->visit('/pengelola/reporting-periods/'.$period->getKey())->press('Hapus periode')->acceptDialog()->pause(800);
            $this->eventually(fn () => ! ReportingPeriod::whereKey($period->getKey())->exists(), 'Periode tidak terhapus.');
        });
    }

    public function test_pengelola_melihat_rekap_statistik(): void
    {
        $this->makeReport('Menunggu Verifikasi');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->manager)
                ->visit('/pengelola/statistics')
                ->assertSee('Rekap dan Statistik')
                ->assertSee('Jumlah laporan sesuai filter');
        });
    }
}
