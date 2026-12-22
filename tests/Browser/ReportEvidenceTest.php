<?php

namespace Tests\Browser;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\IssueCategory;
use App\Models\ReportingPeriod;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-09 — Kelola Bukti Laporan (TC-09-01 s.d. TC-09-11).
 */
class ReportEvidenceTest extends DuskTestCase
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private const JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    private const WEBP_BASE64 = 'UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=';

    /** @var array<int, string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->temporaryFiles = [];

        parent::tearDown();
    }

    private function seedEvidenceContext(): User
    {
        ReportingPeriod::firstOrCreate(
            ['period_name' => 'Periode Uji Bukti'],
            [
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->endOfMonth()->toDateString(),
            ]
        );

        $category = FacilityCategory::firstOrCreate(
            ['category_name' => 'Transportasi'],
            [
                'slug' => 'transportasi',
                'icon' => 'Train',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Facility::firstOrCreate(
            ['name' => 'Stasiun MRT Dukuh Atas'],
            [
                'category_id' => $category->category_id,
                'address' => 'Jl. Jend. Sudirman',
                'facility_status' => 'active',
                'accessibility_status' => Facility::STATUS_AKSES_PENUH,
            ]
        );

        IssueCategory::firstOrCreate(
            ['category_name' => 'Fasilitas rusak'],
            ['is_active' => true]
        );

        return $this->citizen;
    }

    private function createTestFile(string $filename, string $binaryContent, ?int $targetBytes = null): string
    {
        $directory = storage_path('framework/testing/dusk-fixtures');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $content = $binaryContent;

        if ($targetBytes !== null && strlen($content) < $targetBytes) {
            $content .= str_repeat("\0", $targetBytes - strlen($content));
        }

        file_put_contents($path, $content);
        $realPath = realpath($path) ?: $path;
        $this->temporaryFiles[] = $realPath;

        return $realPath;
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function attachMultiple(Browser $browser, array $paths): Browser
    {
        $browser->element('#evidences')->sendKeys(implode("\n", $paths));

        return $browser;
    }

    /**
     * TC-09-01: Mengunggah gambar JPG.
     */
    public function test_tc_09_01_mengunggah_gambar_jpg(): void
    {
        $reporter = $this->seedEvidenceContext();
        $file = $this->createTestFile('bukti-jpg.jpg', base64_decode(self::JPEG_BASE64));

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '1 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-preview', 'bukti-jpg.jpg')
                ->assertSeeIn('#evidence-error', '');
        });
    }

    /**
     * TC-09-02: Mengunggah gambar JPEG.
     */
    public function test_tc_09_02_mengunggah_gambar_jpeg(): void
    {
        $reporter = $this->seedEvidenceContext();
        $file = $this->createTestFile('bukti-jpeg.jpeg', base64_decode(self::JPEG_BASE64));

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '1 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-preview', 'bukti-jpeg.jpeg')
                ->assertSeeIn('#evidence-error', '');
        });
    }

    /**
     * TC-09-03: Mengunggah gambar PNG.
     */
    public function test_tc_09_03_mengunggah_gambar_png(): void
    {
        $reporter = $this->seedEvidenceContext();
        $file = $this->createTestFile('bukti-png.png', base64_decode(self::PNG_BASE64));

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '1 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-preview', 'bukti-png.png')
                ->assertSeeIn('#evidence-error', '');
        });
    }

    /**
     * TC-09-04: Mengunggah gambar WEBP.
     */
    public function test_tc_09_04_mengunggah_gambar_webp(): void
    {
        $reporter = $this->seedEvidenceContext();
        $file = $this->createTestFile('bukti-webp.webp', base64_decode(self::WEBP_BASE64));

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '1 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-preview', 'bukti-webp.webp')
                ->assertSeeIn('#evidence-error', '');
        });
    }

    /**
     * TC-09-05: Mengunggah format tidak didukung.
     */
    public function test_tc_09_05_mengunggah_format_tidak_didukung(): void
    {
        $reporter = $this->seedEvidenceContext();
        $file = $this->createTestFile('dokumen.txt', 'Bukan file gambar.');

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitForTextIn('#evidence-error', 'Format file tidak didukung.')
                ->assertSeeIn('#evidence-error', 'dokumen.txt: Format file tidak didukung.')
                ->assertSeeIn('#evidence-count', '0 dari 5 foto dipilih');

            $previewCount = $browser->script("return document.querySelectorAll('#evidence-preview img').length;")[0];
            $this->assertSame(0, $previewCount);
        });
    }

    /**
     * TC-09-06: Mengunggah file melebihi 2 MB.
     */
    public function test_tc_09_06_mengunggah_file_melebihi_2mb(): void
    {
        $reporter = $this->seedEvidenceContext();
        $oversizedBytes = (2 * 1024 * 1024) + 1024;
        $file = $this->createTestFile('terlalu-besar.png', base64_decode(self::PNG_BASE64), $oversizedBytes);

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitForTextIn('#evidence-error', 'Ukuran file melebihi 2 MB.')
                ->assertSeeIn('#evidence-error', 'terlalu-besar.png: Ukuran file melebihi 2 MB.')
                ->assertSeeIn('#evidence-count', '0 dari 5 foto dipilih');

            $previewCount = $browser->script("return document.querySelectorAll('#evidence-preview img').length;")[0];
            $this->assertSame(0, $previewCount);
        });
    }

    /**
     * TC-09-07: Mengunggah file maksimal tepat 2 MB.
     */
    public function test_tc_09_07_mengunggah_file_maksimal_2mb(): void
    {
        $reporter = $this->seedEvidenceContext();
        $exactLimitBytes = 2 * 1024 * 1024;
        $file = $this->createTestFile('pas-2mb.png', base64_decode(self::PNG_BASE64), $exactLimitBytes);

        $this->browse(function (Browser $browser) use ($reporter, $file): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->attach('#evidences', $file)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '1 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-preview', 'pas-2mb.png')
                ->assertSeeIn('#evidence-error', '');
        });
    }

    /**
     * TC-09-08: Mengunggah maksimal 5 file yang valid.
     */
    public function test_tc_09_08_mengunggah_maksimal_5_file(): void
    {
        $reporter = $this->seedEvidenceContext();
        $files = [];
        for ($i = 1; $i <= 5; $i++) {
            $files[] = $this->createTestFile("foto-{$i}.png", base64_decode(self::PNG_BASE64));
        }

        $this->browse(function (Browser $browser) use ($reporter, $files): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading');

            $this->attachMultiple($browser, $files)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '5 dari 5 foto dipilih')
                ->assertSeeIn('#evidence-error', '');

            $previewCount = $browser->script("return document.querySelectorAll('#evidence-preview img').length;")[0];
            $this->assertSame(5, $previewCount);
        });
    }

    /**
     * TC-09-09: Mengunggah lebih dari 5 file (6 file) ditolak.
     */
    public function test_tc_09_09_mengunggah_lebih_dari_5_file(): void
    {
        $reporter = $this->seedEvidenceContext();
        $files = [];
        for ($i = 1; $i <= 6; $i++) {
            $files[] = $this->createTestFile("lebih-{$i}.png", base64_decode(self::PNG_BASE64));
        }

        $this->browse(function (Browser $browser) use ($reporter, $files): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading');

            $this->attachMultiple($browser, $files)
                ->waitForTextIn('#evidence-error', 'Maksimal hanya 5 foto yang dapat diunggah.')
                ->assertSeeIn('#evidence-count', '0 dari 5 foto dipilih');

            $previewCount = $browser->script("return document.querySelectorAll('#evidence-preview img').length;")[0];
            $this->assertSame(0, $previewCount);
        });
    }

    /**
     * TC-09-10: Melihat jumlah file yang dipilih dari maksimal 5 file.
     */
    public function test_tc_09_10_melihat_jumlah_file(): void
    {
        $reporter = $this->seedEvidenceContext();
        $files = [
            $this->createTestFile('jumlah-1.png', base64_decode(self::PNG_BASE64)),
            $this->createTestFile('jumlah-2.jpg', base64_decode(self::JPEG_BASE64)),
            $this->createTestFile('jumlah-3.webp', base64_decode(self::WEBP_BASE64)),
        ];

        $this->browse(function (Browser $browser) use ($reporter, $files): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading')
                ->assertSeeIn('#evidence-count', '0 dari 5 foto dipilih');

            $this->attachMultiple($browser, $files)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-count', '3 dari 5 foto dipilih');
        });
    }

    /**
     * TC-09-11: Melihat preview gambar sebelum laporan dikirim.
     */
    public function test_tc_09_11_melihat_preview_gambar(): void
    {
        $reporter = $this->seedEvidenceContext();
        $files = [
            $this->createTestFile('preview-satu.png', base64_decode(self::PNG_BASE64)),
            $this->createTestFile('preview-dua.jpg', base64_decode(self::JPEG_BASE64)),
        ];

        $this->browse(function (Browser $browser) use ($reporter, $files): void {
            $browser->loginAs($reporter)
                ->visit('/reports/create')
                ->waitFor('#evidence-heading');

            $this->attachMultiple($browser, $files)
                ->waitFor('#evidence-preview img')
                ->assertSeeIn('#evidence-preview', 'preview-satu.png')
                ->assertSeeIn('#evidence-preview', 'preview-dua.jpg');

            $previewSrcs = $browser->script("return [...document.querySelectorAll('#evidence-preview img')].map((img) => img.getAttribute('src'));")[0];
            $this->assertCount(2, $previewSrcs);
            foreach ($previewSrcs as $src) {
                $this->assertStringStartsWith('blob:', $src);
            }
        });
    }
}
