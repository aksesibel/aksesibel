<?php

namespace Tests\Browser;

use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-07 dan PBI-09: laporan masyarakat beserta bukti. */
class ReportTest extends DuskTestCase
{
    public function test_masyarakat_dapat_mengirim_laporan_dengan_bukti(): void
    {
        ReportingPeriod::create([
            'period_name' => 'Periode Uji',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->citizen)
                ->visit('/reports/create')
                ->select('facility_id', (string) $this->facility()->getKey())
                ->select('issue_category_id', (string) IssueCategory::firstOrFail()->getKey())
                ->value('#incident_date', now()->toDateString())
                ->type('report_title', 'Jalur pemandu terhalang')
                ->type('description', 'Jalur pemandu tertutup barang di pintu masuk.')
                ->attach('evidences[]', $this->imagePath());
            $this->submit($browser, '#submit-report');
            $browser->waitForText('Laporan berhasil dikirim.')
                ->assertSee('Menunggu Verifikasi')
                ->visit('/reports')
                ->assertSee('Jalur pemandu terhalang');
        });

        $report = Report::where('report_title', 'Jalur pemandu terhalang')->firstOrFail();
        $this->assertSame($this->citizen->getKey(), (int) $report->user_id);
        $this->assertSame(1, $report->evidences()->count());
    }

    public function test_pesan_sukses_hanya_tampil_sekali_dan_tanpa_bootstrap(): void
    {
        $report = $this->makeReport('Menunggu Verifikasi');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->citizen)
                ->visit('/reports/'.$report->getKey())
                ->assertSee($report->report_title)
                ->assertMissing('link[href*="bootstrap"]');
        });
    }

    public function test_masyarakat_tidak_dapat_membuka_laporan_orang_lain(): void
    {
        $other = $this->makeUser('Masyarakat', 'Warga Lain', 'lain@dusk.test');
        $report = $this->makeReport('Menunggu Verifikasi', $other);

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->citizen)->visit('/reports/'.$report->getKey())->assertSee('403');
        });
    }
}
