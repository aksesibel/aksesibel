<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-10 sampai PBI-12: antrean, keputusan, riwayat, dan status verifikasi. */
class VerificationTest extends DuskTestCase
{
    public function test_admin_dapat_memverifikasi_lalu_meneruskan_laporan(): void
    {
        $report = $this->makeReport('Menunggu Verifikasi');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->admin)->visit('/verifikasi/antrean')->assertSee($report->report_number);
            $this->choose($browser, '#rincian-laporan input[name=status_id][value="'.$this->statusId('Terverifikasi').'"]');
            $this->submit($browser, '#rincian-laporan button[type=submit]');
            $this->eventually(fn () => (int) $report->fresh()->status_id === $this->statusId('Terverifikasi'), 'Laporan tidak terverifikasi.');

            $browser->visit('/verifikasi/riwayat')->assertSee($report->report_number)
                ->visit('/verifikasi/status?kelola='.$report->getKey());
            $this->choose($browser, 'input[name=status_id][value="'.$this->statusId('Dalam Tindak Lanjut').'"]');
            $browser->press('Simpan perubahan')->pause(500);
            $this->eventually(fn () => (int) $report->fresh()->status_id === $this->statusId('Dalam Tindak Lanjut'), 'Status tidak berubah.');
        });

        $this->assertDatabaseHas('verification_histories', ['actor_id' => $this->admin->getKey(), 'new_status_id' => $this->statusId('Dalam Tindak Lanjut')]);
    }

    public function test_admin_dapat_menolak_laporan(): void
    {
        $report = $this->makeReport('Menunggu Verifikasi');

        $this->browse(function (Browser $browser) use ($report) {
            $browser->loginAs($this->admin)->visit('/verifikasi/antrean')->assertSee($report->report_number);
            $this->choose($browser, '#rincian-laporan input[name=status_id][value="'.$this->statusId('Ditolak').'"]');
            $browser->type('#rincian-laporan textarea[name=notes]', 'Bukti tidak sesuai dengan lokasi.');
            $this->submit($browser, '#rincian-laporan button[type=submit]');
            $this->eventually(fn () => (int) $report->fresh()->status_id === $this->statusId('Ditolak'), 'Laporan tidak ditolak.');
        });
    }
}
