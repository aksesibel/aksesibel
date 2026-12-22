<?php

namespace Tests\Browser;

use App\Models\AccessibilityType;
use App\Models\Facility;
use App\Models\FacilityAccessibility;
use App\Models\FacilityCategory;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use App\Models\User;
use App\Models\VerificationStatus;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-07 — Kelola Laporan Kendala (TC-07-01 s.d. TC-07-12).
 */
class ReportManagementTest extends DuskTestCase
{
    /**
     * @return array{
     *     reporter: User,
     *     facility: Facility,
     *     otherFacility: Facility,
     *     accessibilityItem: FacilityAccessibility,
     *     issueCategory: IssueCategory,
     *     otherIssueCategory: IssueCategory,
     *     pendingStatus: VerificationStatus,
     *     verifiedStatus: VerificationStatus,
     *     period: ReportingPeriod
     * }
     */
    private function seedReportContext(): array
    {
        $reporter = $this->citizen;

        $pendingStatus = VerificationStatus::firstOrCreate(['status_name' => 'Menunggu Verifikasi']);
        $verifiedStatus = VerificationStatus::firstOrCreate(['status_name' => 'Terverifikasi']);
        VerificationStatus::firstOrCreate(['status_name' => 'Ditolak']);
        VerificationStatus::firstOrCreate(['status_name' => 'Selesai']);

        $period = ReportingPeriod::firstOrCreate(
            ['period_name' => 'Periode Uji Laporan'],
            [
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->endOfMonth()->toDateString(),
            ]
        );

        $facilityCategory = FacilityCategory::firstOrCreate(
            ['category_name' => 'Rumah Sakit'],
            [
                'slug' => 'rumah-sakit',
                'icon' => 'Hospital',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        $facility = Facility::firstOrCreate(
            ['name' => 'RSUD Tarakan Jakarta'],
            [
                'category_id' => $facilityCategory->category_id,
                'address' => 'Jl. Kyai Caringin No.7',
                'facility_status' => 'active',
                'accessibility_status' => Facility::STATUS_AKSES_SEBAGIAN,
            ]
        );

        $otherFacility = Facility::firstOrCreate(
            ['name' => 'Taman Literasi Blok M'],
            [
                'category_id' => $facilityCategory->category_id,
                'address' => 'Jl. Sisingamangaraja',
                'facility_status' => 'active',
                'accessibility_status' => Facility::STATUS_AKSES_PENUH,
            ]
        );

        $rampType = AccessibilityType::firstOrCreate(['type_name' => 'Ramp / Jalur Kursi Roda']);
        $toiletType = AccessibilityType::firstOrCreate(['type_name' => 'Toilet Difabel']);

        $accessibilityItem = FacilityAccessibility::firstOrCreate(
            [
                'facility_id' => $facility->facility_id,
                'accessibility_type_id' => $rampType->accessibility_type_id,
            ],
            [
                'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
                'condition_status' => FacilityAccessibility::CONDITION_GOOD,
                'location_description' => 'Pintu masuk IGD',
            ]
        );

        FacilityAccessibility::firstOrCreate(
            [
                'facility_id' => $facility->facility_id,
                'accessibility_type_id' => $toiletType->accessibility_type_id,
            ],
            [
                'availability_status' => FacilityAccessibility::AVAILABILITY_AVAILABLE,
                'condition_status' => FacilityAccessibility::CONDITION_MINOR_DAMAGE,
                'location_description' => 'Lantai 1 poliklinik',
            ]
        );

        $issueCategory = IssueCategory::firstOrCreate(
            ['category_name' => 'Akses terhalang'],
            ['is_active' => true]
        );

        $otherIssueCategory = IssueCategory::firstOrCreate(
            ['category_name' => 'Fasilitas rusak'],
            ['is_active' => true]
        );

        return compact(
            'reporter',
            'facility',
            'otherFacility',
            'accessibilityItem',
            'issueCategory',
            'otherIssueCategory',
            'pendingStatus',
            'verifiedStatus',
            'period'
        );
    }

    /**
     * TC-07-01: Membuka formulir laporan.
     */
    public function test_tc_07_01_membuka_formulir_laporan(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitForText('Buat laporan kendala akses')
                ->assertPresent('#facility_id')
                ->assertPresent('#facility_accessibility_id')
                ->assertPresent('#incident_date')
                ->assertPresent('#issue_category_id')
                ->assertPresent('#report_title')
                ->assertPresent('#specific_location')
                ->assertPresent('#description')
                ->assertPresent('#evidences')
                ->assertPresent('#is_anonymous')
                ->assertEnabled('#submit-report');
        });
    }

    /**
     * TC-07-02: Memilih fasilitas.
     */
    public function test_tc_07_02_memilih_fasilitas(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#facility_id')
                ->select('#facility_id', (string) $ctx['facility']->facility_id)
                ->assertSelected('#facility_id', (string) $ctx['facility']->facility_id);
        });
    }

    /**
     * TC-07-03: Memilih kategori kendala.
     */
    public function test_tc_07_03_memilih_kategori_kendala(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#issue_category_id')
                ->select('#issue_category_id', (string) $ctx['issueCategory']->issue_category_id)
                ->assertSelected('#issue_category_id', (string) $ctx['issueCategory']->issue_category_id);
        });
    }

    /**
     * TC-07-04: Memuat item aksesibilitas sesuai fasilitas yang dipilih.
     */
    public function test_tc_07_04_memuat_item_aksesibilitas(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#facility_id')
                ->select('#facility_id', (string) $ctx['facility']->facility_id)
                ->waitUntilEnabled('#facility_accessibility_id')
                ->assertSeeIn('#facility_accessibility_id', 'Ramp / Jalur Kursi Roda')
                ->assertSeeIn('#facility_accessibility_id', 'Toilet Difabel');
        });
    }

    /**
     * TC-07-05: Memilih item aksesibilitas.
     */
    public function test_tc_07_05_memilih_item_aksesibilitas(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#facility_id')
                ->select('#facility_id', (string) $ctx['facility']->facility_id)
                ->waitUntilEnabled('#facility_accessibility_id')
                ->select('#facility_accessibility_id', (string) $ctx['accessibilityItem']->facility_accessibility_id)
                ->assertSelected('#facility_accessibility_id', (string) $ctx['accessibilityItem']->facility_accessibility_id);
        });
    }

    /**
     * TC-07-06: Mengisi data laporan dengan benar dan mengirimnya.
     */
    public function test_tc_07_06_mengisi_data_laporan_dengan_benar(): void
    {
        $ctx = $this->seedReportContext();
        $incidentDate = now()->toDateString();

        $this->browse(function (Browser $browser) use ($ctx, $incidentDate): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#facility_id')
                ->select('#facility_id', (string) $ctx['facility']->facility_id)
                ->waitUntilEnabled('#facility_accessibility_id')
                ->select('#facility_accessibility_id', (string) $ctx['accessibilityItem']->facility_accessibility_id)
                ->select('#issue_category_id', (string) $ctx['issueCategory']->issue_category_id)
                ->type('#report_title', 'Ramp pintu IGD terhalang kendaraan')
                ->type('#specific_location', 'Dekat pintu masuk IGD sisi utara')
                ->type('#description', 'Terdapat kendaraan parkir tepat di depan jalur kursi roda sehingga pengguna kursi roda kesulitan melintas.');

            $browser->script("document.getElementById('incident_date').value = '{$incidentDate}'; document.getElementById('incident_date').dispatchEvent(new Event('change', { bubbles: true }));");

            $browser->press('#submit-report')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForText('Laporan berhasil dikirim.')
                ->assertSee('Ramp pintu IGD terhalang kendaraan')
                ->assertSee('RSUD Tarakan Jakarta')
                ->assertSee('Ramp / Jalur Kursi Roda')
                ->assertSee('Menunggu Verifikasi');
        });
    }

    /**
     * TC-07-07: Mengosongkan field wajib pada formulir.
     */
    public function test_tc_07_07_mengosongkan_field_wajib(): void
    {
        $ctx = $this->seedReportContext();

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#facility_id')
                ->select('#facility_id', (string) $ctx['facility']->facility_id)
                ->select('#issue_category_id', (string) $ctx['issueCategory']->issue_category_id)
                ->type('#description', 'Deskripsi terisi tetapi judul dikosongkan.')
                ->press('#submit-report')
                ->assertPathIs('/reports/create');

            $isValid = $browser->script("return document.getElementById('report_title').checkValidity();")[0];
            $this->assertFalse($isValid);
        });
    }

    /**
     * TC-07-08: Mengisi deskripsi melebihi batas maksimal 5.000 karakter.
     */
    public function test_tc_07_08_mengisi_deskripsi_melebihi_batas(): void
    {
        $ctx = $this->seedReportContext();
        $prefix = str_repeat('a', 4995);

        $this->browse(function (Browser $browser) use ($ctx, $prefix): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports/create')
                ->waitFor('#description');

            $browser->script("
                const el = document.getElementById('description');
                el.value = '{$prefix}';
                el.dispatchEvent(new Event('input', { bubbles: true }));
            ");

            $browser->append('#description', str_repeat('b', 20))
                ->assertSeeIn('#description-count', '5000/5000 karakter');

            $actualLength = $browser->script("return document.getElementById('description').value.length;")[0];
            $this->assertSame(5000, $actualLength);
        });
    }

    /**
     * TC-07-09: Melihat daftar laporan beserta informasi statusnya.
     */
    public function test_tc_07_09_melihat_daftar_laporan(): void
    {
        $ctx = $this->seedReportContext();

        Report::create([
            'report_number' => 'LAP-20261217-UJI00001',
            'report_title' => 'Jalur pemandu rusak di selasar',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['facility']->facility_id,
            'issue_category_id' => $ctx['issueCategory']->issue_category_id,
            'status_id' => $ctx['pendingStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Ubin taktil terlepas di depan lobi.',
            'incident_date' => now()->toDateString(),
            'created_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports')
                ->waitForText('Laporan saya dan pemantauan')
                ->assertSee('LAP-20261217-UJI00001')
                ->assertSee('Jalur pemandu rusak di selasar')
                ->assertSee('RSUD Tarakan Jakarta')
                ->assertSee('Menunggu Verifikasi');
        });
    }

    /**
     * TC-07-10: Mencari laporan berdasarkan nomor, judul, atau nama fasilitas.
     */
    public function test_tc_07_10_mencari_laporan(): void
    {
        $ctx = $this->seedReportContext();

        Report::create([
            'report_number' => 'LAP-20261217-CARI0001',
            'report_title' => 'Lift utama mati total',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['facility']->facility_id,
            'issue_category_id' => $ctx['otherIssueCategory']->issue_category_id,
            'status_id' => $ctx['pendingStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Lift tidak dapat digunakan pengunjung kursi roda.',
            'incident_date' => now()->toDateString(),
            'created_at' => now(),
        ]);

        Report::create([
            'report_number' => 'LAP-20261217-LAIN0002',
            'report_title' => 'Pintu taman terkunci',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['otherFacility']->facility_id,
            'issue_category_id' => $ctx['issueCategory']->issue_category_id,
            'status_id' => $ctx['pendingStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Akses masuk sisi timur terkunci.',
            'incident_date' => now()->toDateString(),
            'created_at' => now()->subMinute(),
        ]);

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports')
                ->waitFor('#report-search')
                ->type('#report-search', 'Lift utama')
                ->press('Filter')
                ->waitForText('LAP-20261217-CARI0001')
                ->assertSee('Lift utama mati total')
                ->assertDontSee('LAP-20261217-LAIN0002');
        });
    }

    /**
     * TC-07-11: Memfilter status laporan.
     */
    public function test_tc_07_11_memfilter_status_laporan(): void
    {
        $ctx = $this->seedReportContext();

        Report::create([
            'report_number' => 'LAP-20261217-VERIF001',
            'report_title' => 'Ramp licin saat hujan',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['facility']->facility_id,
            'issue_category_id' => $ctx['otherIssueCategory']->issue_category_id,
            'status_id' => $ctx['verifiedStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Permukaan ramp tidak memiliki lapisan anti-selip.',
            'incident_date' => now()->toDateString(),
            'created_at' => now(),
        ]);

        Report::create([
            'report_number' => 'LAP-20261217-TUNGGU02',
            'report_title' => 'Toilet difabel terkunci',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['otherFacility']->facility_id,
            'issue_category_id' => $ctx['issueCategory']->issue_category_id,
            'status_id' => $ctx['pendingStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Pintu toilet tidak dapat dibuka.',
            'incident_date' => now()->toDateString(),
            'created_at' => now()->subMinute(),
        ]);

        $this->browse(function (Browser $browser) use ($ctx): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports')
                ->waitFor('#report-status')
                ->select('#report-status', (string) $ctx['verifiedStatus']->status_id)
                ->press('Filter')
                ->waitForText('LAP-20261217-VERIF001')
                ->assertSee('Ramp licin saat hujan')
                ->assertDontSee('LAP-20261217-TUNGGU02');
        });
    }

    /**
     * TC-07-12: Melihat detail laporan.
     */
    public function test_tc_07_12_melihat_detail_laporan(): void
    {
        $ctx = $this->seedReportContext();

        $report = Report::create([
            'report_number' => 'LAP-20261217-DETAIL01',
            'report_title' => 'Pegangan tangga goyah',
            'user_id' => $ctx['reporter']->id,
            'facility_id' => $ctx['facility']->facility_id,
            'facility_accessibility_id' => $ctx['accessibilityItem']->facility_accessibility_id,
            'issue_category_id' => $ctx['otherIssueCategory']->issue_category_id,
            'status_id' => $ctx['pendingStatus']->status_id,
            'period_id' => $ctx['period']->period_id,
            'description' => 'Baut pegangan kendur di sisi kanan.',
            'specific_location' => 'Tangga lobi depan',
            'incident_date' => now()->toDateString(),
            'created_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($ctx, $report): void {
            $browser->loginAs($ctx['reporter'])
                ->visit('/reports')
                ->waitForText('LAP-20261217-DETAIL01')
                ->clickLink('Lihat kronologi')
                ->waitForLocation("/reports/{$report->report_id}")
                ->waitForText('Detail Laporan')
                ->assertSee('LAP-20261217-DETAIL01')
                ->assertSee('Pegangan tangga goyah')
                ->assertSee('Baut pegangan kendur di sisi kanan.')
                ->assertSee('Tangga lobi depan')
                ->assertSee('Kronologi laporan');
        });
    }
}
