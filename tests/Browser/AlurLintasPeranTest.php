<?php

namespace Tests\Browser;

use App\Models\FollowUpAssignment;
use App\Models\FollowUpEvidence;
use App\Models\FollowUpProgress;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Alur ujung ke ujung lintas peran dalam satu laporan:
 * Masyarakat melapor -> Admin memverifikasi dan meneruskan -> Admin menugaskan
 * -> Petugas menangani dan mengunggah bukti -> Admin mengonfirmasi selesai
 * -> Masyarakat melihat hasil -> Pengelola melihat rekap statistik.
 */
class AlurLintasPeranTest extends DuskTestCase
{
    public function test_satu_laporan_mengalir_dari_masyarakat_sampai_selesai(): void
    {
        ReportingPeriod::firstOrCreate(
            ['period_name' => 'Periode Uji Alur'],
            ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()],
        );

        $this->browse(function (Browser $browser) {
            // 1. Masyarakat mengirim laporan dengan foto.
            $browser->loginAs($this->citizen)
                ->visit('/reports/create')
                ->select('facility_id', (string) $this->facility()->getKey())
                ->select('issue_category_id', (string) IssueCategory::firstOrFail()->getKey())
                ->value('#incident_date', now()->toDateString())
                ->type('report_title', 'Alur lintas peran: ramp terhalang')
                ->type('description', 'Ramp di pintu masuk tertutup barang dagangan.')
                ->attach('evidences[]', $this->imagePath());
            $this->submit($browser, '#submit-report');
            $browser->waitForText('Laporan berhasil dikirim.')
                ->assertSee('Menunggu Verifikasi');

            $report = Report::where('report_title', 'Alur lintas peran: ramp terhalang')->firstOrFail();
            $this->assertSame(1, $report->evidences()->count());

            // 2. Admin memverifikasi laporan tersebut.
            $browser->loginAs($this->admin)
                ->visit(route('verifikasi.antrean'))
                ->assertSee($report->report_number)
                ->visit(route('verifikasi.antrean', ['laporan' => $report->getKey()]).'#rincian-laporan')
                ->check('input[type="checkbox"][value="facility"]')
                ->check('input[type="checkbox"][value="location"]')
                ->check('input[type="checkbox"][value="evidence"]')
                ->radio('status_id', (string) $this->statusId('Terverifikasi'))
                ->type('notes', 'Bukti foto sesuai, laporan diterima.')
                ->press('Simpan keputusan')
                ->waitForLocation('/verifikasi/status');
            $this->eventually(fn () => $report->fresh()->status?->status_name === 'Terverifikasi', 'Laporan tidak menjadi Terverifikasi.');

            // 3. Admin meneruskan laporan ke tindak lanjut.
            $browser->visit(route('verifikasi.status', ['kelola' => $report->getKey()]).'#ubah-status')
                ->radio('status_id', (string) $this->statusId('Dalam Tindak Lanjut'))
                ->type('notes', 'Diteruskan ke petugas tindak lanjut.')
                ->press('Simpan perubahan')
                ->waitForLocation('/verifikasi/status');
            $this->eventually(fn () => $report->fresh()->status?->status_name === 'Dalam Tindak Lanjut', 'Laporan tidak diteruskan ke tindak lanjut.');

            // 4. Admin menugaskan petugas.
            $browser->visit('/follow-up-assignments/create?report_id='.$report->getKey())
                ->select('assigned_to', (string) $this->officer->getKey())
                ->value('input[name=due_date]', now()->addWeek()->toDateString())
                ->type('assignment_notes', 'Mohon dipindahkan hari ini.');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => FollowUpAssignment::where('report_id', $report->getKey())->exists(), 'Penugasan tidak tersimpan.');
            $assignment = FollowUpAssignment::where('report_id', $report->getKey())->firstOrFail();

            // 5. Petugas melihat tugas, mencatat progres, dan mengunggah bukti.
            $browser->loginAs($this->officer)
                ->visit('/follow-up-assignments')
                ->assertSee($report->report_number)
                ->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_status', 'Sedang Dikerjakan')
                ->type('action_description', 'Barang dagangan sudah dipindahkan dari ramp.')
                ->press('Simpan Catatan Progres')
                ->pause(800);
            $this->eventually(fn () => FollowUpProgress::where('assignment_id', $assignment->getKey())->exists(), 'Progres tidak tersimpan.');

            $browser->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_id', (string) FollowUpProgress::where('assignment_id', $assignment->getKey())->firstOrFail()->getKey())
                ->attach('photos[]', $this->imagePath())
                ->press('Unggah Bukti')
                ->pause(1000);
            $this->eventually(fn () => FollowUpEvidence::count() === 1, 'Bukti tindak lanjut tidak tersimpan.');

            $browser->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_status', 'Selesai')
                ->type('action_description', 'Ramp sudah bisa dilalui kursi roda.')
                ->press('Simpan Catatan Progres')
                ->pause(800);
            $this->eventually(fn () => $assignment->fresh()->assignment_status === 'completed', 'Penugasan tidak selesai.');

            // 6. Admin mengonfirmasi penyelesaian.
            $browser->loginAs($this->admin)
                ->visit('/follow-up-assignments/ready-reports?stage=review')
                ->assertSee($report->report_number)
                ->check('#konfirmasi-penyelesaian input[type=checkbox]')
                ->type('#confirmation_notes', 'Hasil perbaikan sudah dicek dan sesuai.')
                ->press('Konfirmasi penyelesaian')
                ->pause(800);
            $this->eventually(fn () => $report->fresh()->status?->status_name === 'Selesai', 'Laporan tidak menjadi Selesai.');

            // 7. Masyarakat melihat laporannya sudah selesai.
            $browser->loginAs($this->citizen)
                ->visit('/reports')
                ->assertSee('Alur lintas peran: ramp terhalang')
                ->assertSee('Selesai');

            // 8. Pengelola fasilitas melihat rekap statistik.
            $browser->loginAs($this->manager)
                ->visit('/pengelola/statistics')
                ->assertSee('Rekap dan Statistik')
                ->assertSee('Jumlah laporan sesuai filter');
        });
    }
}
