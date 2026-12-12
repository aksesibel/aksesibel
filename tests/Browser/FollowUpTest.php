<?php

namespace Tests\Browser;

use App\Models\FollowUpAssignment;
use App\Models\FollowUpEvidence;
use App\Models\FollowUpProgress;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-13 sampai PBI-15: penugasan, progres, dan bukti tindak lanjut. */
class FollowUpTest extends DuskTestCase
{
    public function test_alur_penugasan_progres_dan_bukti(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->manager)
                ->visit('/follow-up-assignments/create?report_id='.$report->getKey())
                ->select('assigned_to', (string) $this->officer->getKey())
                ->value('input[name=due_date]', now()->addWeek()->toDateString())
                ->type('assignment_notes', 'Segera tangani.');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => FollowUpAssignment::where('report_id', $report->getKey())->exists(), 'Penugasan tidak tersimpan.');

            $assignment = FollowUpAssignment::firstOrFail();

            $browser->loginAs($this->officer)
                ->visit('/follow-up-assignments')
                ->assertSee($report->report_number)
                ->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_status', 'Sedang Dikerjakan')
                ->type('action_description', 'Barang penghalang sudah dipindahkan.')
                ->press('Simpan Catatan Progres')
                ->pause(800);
            $this->eventually(fn () => FollowUpProgress::count() === 1, 'Progres tidak tersimpan.');

            $browser->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_id', (string) FollowUpProgress::firstOrFail()->getKey())
                ->attach('photos[]', $this->imagePath())
                ->press('Unggah Bukti')
                ->pause(1000);
            $this->eventually(fn () => FollowUpEvidence::count() === 1, 'Bukti tidak tersimpan.');
        });

        $this->assertSame('in_progress', FollowUpAssignment::firstOrFail()->assignment_status);
    }

    public function test_penugasan_ganda_ditolak(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->manager);

            foreach ([1, 2] as $attempt) {
                $browser->visit('/follow-up-assignments/create?report_id='.$report->getKey())
                    ->select('assigned_to', (string) $this->officer->getKey());
                $this->submit($browser, 'main form button[type=submit]');
            }

            $browser->assertSee('Laporan ini masih memiliki penugasan yang berjalan.');
        });

        $this->assertDatabaseCount('follow_up_assignments', 1);
    }
}
