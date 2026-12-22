<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-08 — Kelola Kategori Kendala (TC-08-01 s.d. TC-08-11).
 */
class IssueCategoryManagementTest extends DuskTestCase
{
    /**
     * @return array{manager: User, activeCategory: IssueCategory, inactiveCategory: IssueCategory}
     */
    private function seedCategoryContext(): array
    {
        $manager = $this->manager;

        $activeCategory = IssueCategory::firstOrCreate(
            ['category_name' => 'Akses terhalang'],
            [
                'description' => 'Jalur akses terhalang benda atau parkir liar.',
                'is_active' => true,
            ]
        );

        $inactiveCategory = IssueCategory::firstOrCreate(
            ['category_name' => 'Penerangan kurang'],
            [
                'description' => 'Area fasilitas minim pencahayaan.',
                'is_active' => false,
            ]
        );

        return compact('manager', 'activeCategory', 'inactiveCategory');
    }

    /**
     * TC-08-01: Membuka halaman kategori kendala.
     */
    public function test_tc_08_01_membuka_halaman_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitForText('Daftar kategori kendala')
                ->assertSee('Akses terhalang')
                ->assertSee('Penerangan kurang');
        });
    }

    /**
     * TC-08-02: Menambahkan kategori baru.
     */
    public function test_tc_08_02_menambahkan_kategori_baru(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->clickLink('Tambah kategori')
                ->waitFor('#category_name')
                ->type('#category_name', 'Permukaan licin')
                ->select('#is_active', '1')
                ->type('#description', 'Lantai atau ramp licin saat hujan.')
                ->press('Simpan kategori')
                ->waitForText('Kategori kendala berhasil ditambahkan.')
                ->assertSee('Permukaan licin')
                ->visit('/pengelola/issue-categories')
                ->waitForText('Permukaan licin')
                ->assertSee('Permukaan licin');
        });
    }

    /**
     * TC-08-03: Menambahkan kategori tanpa nama.
     */
    public function test_tc_08_03_menambahkan_kategori_tanpa_nama(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories/create')
                ->waitFor('#category_name')
                ->type('#description', 'Kategori tanpa nama harus ditolak.')
                ->press('Simpan kategori')
                ->assertPathIs('/pengelola/issue-categories/create');

            $isValid = $browser->script("return document.getElementById('category_name').checkValidity();")[0];
            $this->assertFalse($isValid);
        });
    }

    /**
     * TC-08-04: Mengubah kategori.
     */
    public function test_tc_08_04_mengubah_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitFor("a[aria-label='Edit kategori {$ctx['activeCategory']->category_name}']")
                ->click("a[aria-label='Edit kategori {$ctx['activeCategory']->category_name}']")
                ->waitFor('#category_name')
                ->clear('#category_name')
                ->type('#category_name', 'Akses jalur terhalang')
                ->clear('#description')
                ->type('#description', 'Deskripsi kategori diperbarui.')
                ->press('Simpan kategori')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Kategori kendala berhasil diperbarui.')
                ->assertSee('Akses jalur terhalang')
                ->assertSee('Deskripsi kategori diperbarui.');
        });
    }

    /**
     * TC-08-05: Mencari kategori.
     */
    public function test_tc_08_05_mencari_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitFor('#q')
                ->type('#q', 'Penerangan')
                ->press('Terapkan filter')
                ->waitForText('Penerangan kurang')
                ->assertSee('Penerangan kurang')
                ->assertDontSee('Akses terhalang');
        });
    }

    /**
     * TC-08-06: Memfilter kategori aktif.
     */
    public function test_tc_08_06_memfilter_kategori_aktif(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitFor('#status')
                ->select('#status', 'active')
                ->press('Terapkan filter')
                ->waitForText('Akses terhalang')
                ->assertSee('Akses terhalang')
                ->assertDontSee('Penerangan kurang');
        });
    }

    /**
     * TC-08-07: Memfilter kategori nonaktif.
     */
    public function test_tc_08_07_memfilter_kategori_nonaktif(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitFor('#status')
                ->select('#status', 'inactive')
                ->press('Terapkan filter')
                ->waitForText('Penerangan kurang')
                ->assertSee('Penerangan kurang')
                ->assertDontSee('Akses terhalang');
        });
    }

    /**
     * TC-08-08: Menonaktifkan kategori aktif.
     */
    public function test_tc_08_08_menonaktifkan_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit("/pengelola/issue-categories/{$ctx['activeCategory']->issue_category_id}")
                ->waitForText('Nonaktifkan kategori')
                ->press('Nonaktifkan kategori')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Kategori kendala berhasil diperbarui.')
                ->assertSeeIn('.badge', 'Nonaktif')
                ->assertSee('Aktifkan kategori');
        });
    }

    /**
     * TC-08-09: Mengaktifkan kategori nonaktif.
     */
    public function test_tc_08_09_mengaktifkan_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit("/pengelola/issue-categories/{$ctx['inactiveCategory']->issue_category_id}")
                ->waitForText('Aktifkan kategori')
                ->press('Aktifkan kategori')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Kategori kendala berhasil diperbarui.')
                ->assertSeeIn('.badge', 'Aktif')
                ->assertSee('Nonaktifkan kategori');
        });
    }

    /**
     * TC-08-10: Membatalkan perubahan status saat dialog konfirmasi muncul.
     */
    public function test_tc_08_10_membatalkan_perubahan_status(): void
    {
        $ctx = $this->seedCategoryContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['manager'])
                ->visit("/pengelola/issue-categories/{$ctx['activeCategory']->issue_category_id}")
                ->waitForText('Nonaktifkan kategori')
                ->press('Nonaktifkan kategori')
                ->waitForDialog()
                ->dismissDialog()
                ->pause(300)
                ->assertSeeIn('.badge', 'Aktif')
                ->assertSee('Nonaktifkan kategori');
        });

        $this->assertTrue($ctx['activeCategory']->fresh()->is_active);
    }

    /**
     * TC-08-11: Melihat statistik ringkasan kategori sesuai statusnya.
     */
    public function test_tc_08_11_melihat_statistik_kategori(): void
    {
        $ctx = $this->seedCategoryContext();

        IssueCategory::firstOrCreate(
            ['category_name' => 'Signage kurang jelas'],
            ['is_active' => true]
        );

        $expectedTotal = IssueCategory::count();
        $expectedActive = IssueCategory::where('is_active', true)->count();
        $expectedInactive = IssueCategory::where('is_active', false)->count();

        $this->browse(function (Browser $browser) use ($ctx, $expectedTotal, $expectedActive, $expectedInactive): void {
            $browser->loginAs($ctx['manager'])
                ->visit('/pengelola/issue-categories')
                ->waitFor("dl[aria-label='Ringkasan kategori kendala']")
                ->with("dl[aria-label='Ringkasan kategori kendala']", function (Browser $summary) use ($expectedTotal, $expectedActive, $expectedInactive): void {
                    $summary->assertSee('Total kategori kendala')
                        ->assertSee((string) $expectedTotal)
                        ->assertSee('Kategori aktif')
                        ->assertSee((string) $expectedActive)
                        ->assertSee('Kategori nonaktif')
                        ->assertSee((string) $expectedInactive);
                });
        });
    }
}
