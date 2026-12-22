<?php

namespace Tests\Browser;

use App\Models\FollowUpAssignment;
use App\Models\FollowUpEvidence;
use App\Models\FollowUpProgress;
use App\Models\Role;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-13 sampai PBI-15: penugasan, progres, dan bukti tindak lanjut. */
class FollowUpTest extends DuskTestCase
{
    public function test_alur_penugasan_progres_dan_bukti(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->admin)
                ->visit('/follow-up-assignments/create?report_id='.$report->getKey())
                ->select('assigned_to', (string) $this->officer->getKey())
                ->value('input[name=due_date]', now()->addWeek()->toDateString())
                ->type('assignment_notes', 'Segera tangani.');
            $this->submit($browser, 'main form button[type=submit]');
            $this->eventually(fn () => FollowUpAssignment::where('report_id', $report->getKey())->exists(), 'Penugasan tidak tersimpan.');

            $assignment = FollowUpAssignment::firstOrFail();
            $browser->assertSee('Status: Ditugaskan');

            $browser->loginAs($this->officer)
                ->visit('/follow-up-assignments')
                ->assertSee($report->report_number)
                ->assertSee('Ditugaskan')
                ->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_status', 'Sedang Dikerjakan')
                ->type('action_description', 'Barang penghalang sudah dipindahkan.')
                ->press('Simpan Catatan Progres')
                ->pause(800);
            $this->eventually(fn () => FollowUpProgress::count() === 1, 'Progres tidak tersimpan.');
            $browser->assertSee('Barang penghalang sudah dipindahkan.')
                ->assertSee('Status: Dalam penanganan');

            $browser->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_id', (string) FollowUpProgress::firstOrFail()->getKey())
                ->attach('photos[]', $this->imagePath())
                ->press('Unggah Bukti')
                ->pause(1000);
            $this->eventually(fn () => FollowUpEvidence::count() === 1, 'Bukti tidak tersimpan.');

            $evidence = FollowUpEvidence::firstOrFail();
            $evidenceUrl = '/evidence/'.$evidence->getKey();
            $browser->assertPresent('img[src$="'.$evidenceUrl.'"]');

            $authorizedStatus = $browser->script("return fetch('{$evidenceUrl}').then(r => r.status);")[0];
            $this->assertSame(200, $authorizedStatus);

            $browser->loginAs($this->citizen);
            $unauthorizedStatus = $browser->visit('/reports')
                ->script("return fetch('{$evidenceUrl}').then(r => r.status);")[0];
            $this->assertSame(403, $unauthorizedStatus);

            $browser->loginAs($this->officer)
                ->visit('/follow-up-assignments/'.$assignment->getKey())
                ->select('progress_status', 'Selesai')
                ->type('action_description', 'Perbaikan selesai dan akses sudah aman.')
                ->press('Simpan Catatan Progres')
                ->pause(800);
            $this->eventually(
                fn () => $assignment->fresh()->assignment_status === 'completed',
                'Status penugasan tidak berubah menjadi completed.'
            );
            $browser->assertSee('Status: Selesai');

            $browser->loginAs($this->admin)
                ->visit('/follow-up-assignments/ready-reports?stage=review')
                ->assertSee($report->report_number)
                ->check('#konfirmasi-penyelesaian input[type=checkbox]')
                ->type('#confirmation_notes', 'Hasil perbaikan sudah sesuai standar aksesibilitas.')
                ->press('Konfirmasi penyelesaian')
                ->pause(800);
            $this->eventually(
                fn () => $report->fresh()->status?->status_name === 'Selesai',
                'Status laporan tidak berubah menjadi Selesai.'
            );
        });
    }

    public function test_penugasan_ganda_ditolak(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->manager)
                ->visit('/follow-up-assignments/create?report_id='.$report->getKey())
                ->select('assigned_to', (string) $this->officer->getKey());

            // Simulasikan penugasan dibuat lebih dulu sebelum formulir ini dikirim
            FollowUpAssignment::create([
                'report_id' => $report->getKey(),
                'assigned_to' => $this->officer->getKey(),
                'assigned_by' => $this->admin->getKey(),
                'assignment_status' => 'assigned',
                'assigned_at' => now(),
            ]);

            $this->submit($browser, 'main form button[type=submit]');

            $browser->assertSee('Laporan ini masih memiliki penugasan yang berjalan.');
        });

        $this->assertDatabaseCount('follow_up_assignments', 1);
    }

    public function test_admin_meminta_rework_dan_validasi_penugasan(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');
        $completedAssignment = FollowUpAssignment::create([
            'report_id' => $report->getKey(),
            'assigned_to' => $this->officer->getKey(),
            'assigned_by' => $this->admin->getKey(),
            'assignment_status' => 'completed',
            'assigned_at' => now()->subDay(),
        ]);

        $this->browse(function (Browser $browser) use ($report, $completedAssignment) {
            // Validasi kosong pada form penugasan ditolak
            $openReport = $this->makeReport('Dalam Tindak Lanjut');
            $browser->loginAs($this->admin)
                ->visit('/follow-up-assignments/create?report_id='.$openReport->getKey());
            $browser->script("document.querySelector('main form').noValidate = true;");
            $this->submit($browser, 'main form button[type=submit]');
            $browser->assertSee('Petugas wajib dipilih.');

            // Admin meminta pengerjaan ulang (rework)
            $browser->visit('/follow-up-assignments/ready-reports?stage=review')
                ->assertSee($report->report_number)
                ->select('#rework_assigned_to', (string) $this->officer->getKey())
                ->type('#rework_assignment_notes', 'Permukaan ramp masih perlu diratakan ulang.')
                ->press('Kirim permintaan pengerjaan ulang')
                ->pause(800);

            $this->eventually(
                fn () => FollowUpAssignment::where('rework_of_assignment_id', $completedAssignment->getKey())->exists(),
                'Penugasan pengerjaan ulang tidak tersimpan.'
            );

            // Pengguna tanpa akses (Masyarakat) ditolak
            $browser->loginAs($this->citizen)
                ->visit('/follow-up-assignments')
                ->assertSee('403');
        });
    }

    public function test_validasi_progres_dan_bukti_tidak_valid_serta_akses_ditolak(): void
    {
        $report = $this->makeReport('Dalam Tindak Lanjut');
        $assignment = FollowUpAssignment::create([
            'report_id' => $report->getKey(),
            'assigned_to' => $this->officer->getKey(),
            'assigned_by' => $this->admin->getKey(),
            'assignment_status' => 'in_progress',
            'assigned_at' => now()->subHour(),
        ]);
        $progress = FollowUpProgress::create([
            'assignment_id' => $assignment->getKey(),
            'actor_id' => $this->officer->getKey(),
            'progress_status' => 'Sedang Dikerjakan',
            'action_description' => 'Pemeriksaan awal lokasi telah dilakukan.',
            'recorded_at' => now()->subMinutes(30),
        ]);

        $otherOfficer = $this->makeUser(Role::FOLLOW_UP_OFFICER, 'Petugas Lain', 'petugas-lain@dusk.test');
        $invalidFile = sys_get_temp_dir().'/dusk-bukan-foto.txt';
        file_put_contents($invalidFile, 'bukan gambar');

        try {
            $this->browse(function (Browser $browser) use ($assignment, $progress, $otherOfficer, $invalidFile) {
                // Progres tidak valid ditolak
                $browser->loginAs($this->officer)
                    ->visit('/follow-up-assignments/'.$assignment->getKey());
                $browser->script("document.querySelector('form[action*=\"/progress\"]').noValidate = true;");
                $browser->type('action_description', 'abc')
                    ->press('Simpan Catatan Progres')
                    ->pause(500)
                    ->assertSee('Status progres wajib dipilih.');

                // File invalid ditolak saat unggah bukti
                $browser->visit('/follow-up-assignments/'.$assignment->getKey())
                    ->select('progress_id', (string) $progress->getKey())
                    ->attach('photos[]', $invalidFile)
                    ->press('Unggah Bukti')
                    ->pause(600)
                    ->assertSee('Format foto harus JPG atau PNG.');
                $this->assertDatabaseCount('follow_up_evidences', 0);

                // Petugas lain ditolak mengakses penugasan milik petugas ini
                $browser->loginAs($otherOfficer)
                    ->visit('/follow-up-assignments/'.$assignment->getKey())
                    ->assertSee('403');
            });
        } finally {
            if (file_exists($invalidFile)) {
                unlink($invalidFile);
            }
        }
    }
}
