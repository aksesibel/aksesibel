<?php

namespace Tests\Browser;

use App\Models\Report;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationHistory;
use App\Models\VerificationStatus;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Dusk scenarios for:
 * - PBI-10: Kelola Verifikasi Laporan
 * - PBI-11: Kelola Riwayat Verifikasi
 * - PBI-12: Kelola Status Verifikasi
 *
 * Data uji (laporan, riwayat verifikasi, akun Admin) dibuat di setUp().
 * DUSK_VERIFIER_EMAIL opsional untuk memakai akun verifikator lain.
 *
 * Run:
 * php artisan dusk tests/Browser/VerificationWorkflowTest.php
 */
class VerificationWorkflowTest extends DuskTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Data uji dibuat sendiri karena database Dusk dikosongkan setiap tes:
        // satu laporan yang sudah punya riwayat verifikasi, lalu satu laporan
        // terbaru yang masih menunggu verifikasi.
        $verified = $this->makeReport('Terverifikasi', title: 'Laporan dengan riwayat verifikasi');
        $verification = Verification::create([
            'report_id' => $verified->getKey(),
            'verifier_id' => $this->admin->getKey(),
            'verification_result' => 'Terverifikasi',
            'notes' => 'Laporan sesuai dengan bukti.',
            'verified_at' => now(),
        ]);
        VerificationHistory::create([
            'verification_id' => $verification->getKey(),
            'actor_id' => $this->admin->getKey(),
            'previous_status_id' => $this->statusId('Menunggu Verifikasi'),
            'new_status_id' => $this->statusId('Terverifikasi'),
            'notes' => 'Laporan sesuai dengan bukti.',
            'changed_at' => now(),
        ]);
        $this->travel(1)->minutes();
        $this->makeReport('Menunggu Verifikasi', title: 'Laporan menunggu verifikasi');
        $this->travelBack();
    }

    /**
     * PBI-10 — Verifikator dapat membuka antrean dan memeriksa detail laporan.
     */
    public function test_verifikator_can_open_queue_and_review_report_details(): void
    {
        $this->loginAsVerifier(function (Browser $browser): void {
            $report = Report::whereHas('status', function ($query): void {
                $query->where('status_name', 'Menunggu Verifikasi');
            })->latest()->firstOrFail();

            $browser->visit(route('verifikasi.antrean'))
                ->assertSee('Verifikasi laporan masyarakat')
                ->assertSee('Menunggu verifikasi')
                ->assertSee($report->report_number);

            // Buka rincian laporan yang dipilih.
            $browser->visit(route('verifikasi.antrean', [
                'laporan' => $report->getKey(),
            ]).'#rincian-laporan')
                ->assertSee('Daftar pemeriksaan')
                ->assertSee('Keputusan verifikasi')
                ->assertSee('Fasilitas dan jenis sarana sesuai')
                ->assertSee('Lokasi kejadian dapat dikenali')
                ->assertSee('Bukti menunjukkan kendala yang dilaporkan');
        });
    }

    /**
     * PBI-10 — Verifikator dapat menerima laporan setelah mengisi pemeriksaan.
     *
     * Catatan: skenario ini mengubah status data laporan menjadi Terverifikasi.
     */
    public function test_verifikator_can_accept_report_after_review_checklist(): void
    {
        $report = Report::whereHas('status', function ($query): void {
            $query->where('status_name', 'Menunggu Verifikasi');
        })->latest()->firstOrFail();

        $acceptedStatus = VerificationStatus::where('status_name', 'Terverifikasi')
            ->firstOrFail();

        $this->loginAsVerifier(function (Browser $browser) use ($report, $acceptedStatus): void {
            $browser->visit(route('verifikasi.antrean', [
                'laporan' => $report->getKey(),
            ]).'#rincian-laporan')
                ->check('input[type="checkbox"][value="facility"]')
                ->check('input[type="checkbox"][value="location"]')
                ->check('input[type="checkbox"][value="evidence"]')
                ->radio('status_id', (string) $acceptedStatus->getKey())
                ->type('notes', 'Laporan telah diperiksa dan memenuhi kriteria verifikasi.');

            $browser->press('Simpan keputusan')
                ->waitForLocation('/verifikasi/status')
                ->assertPathIs('/verifikasi/status');
        });

        $this->assertDatabaseHas('reports', [
            'report_id' => $report->getKey(),
            'status_id' => $acceptedStatus->getKey(),
        ]);
    }

    /**
     * PBI-11 — Verifikator dapat mencari riwayat dan membuka detail keputusan.
     */
    public function test_verifikator_can_filter_history_and_open_history_detail(): void
    {
        $history = VerificationHistory::with('verification.report')
            ->latest('changed_at')
            ->firstOrFail();

        $report = $history->verification?->report;
        $this->assertNotNull($report, 'Riwayat harus terhubung dengan laporan.');

        $this->loginAsVerifier(function (Browser $browser) use ($history, $report): void {
            $browser->visit(route('verifikasi.riwayat'))
                ->assertSee('Riwayat Verifikasi Laporan')
                ->assertSee('Daftar riwayat verifikasi')
                ->assertSee('Hasil verifikasi')
                ->assertSee('Nama verifikator');

            // Cari riwayat berdasarkan nomor laporan.
            $browser->type('search', $report->report_number);
            $browser->waitForReload(fn (Browser $browser): Browser => $browser->press('Filter'));
            $browser->assertSee($report->report_number);

            // Buka detail riwayat yang dipilih.
            $browser->visit(route('verifikasi.riwayat', [
                'detail' => $history->getKey(),
            ]).'#detail-verifikasi')
                ->assertSee('Detail verifikasi laporan')
                ->assertSee('Petugas pemeriksa')
                ->assertSee('Waktu pemeriksaan')
                ->assertSee('Hasil keputusan')
                ->assertSee('Catatan verifikasi');
        });
    }

    /**
     * PBI-12 — Verifikator dapat mencari laporan dan membuka form kelola status.
     */
    public function test_verifikator_can_search_report_and_open_status_management(): void
    {
        $report = Report::latest()->firstOrFail();

        $this->loginAsVerifier(function (Browser $browser) use ($report): void {
            $browser->visit(route('verifikasi.status'))
                ->assertSee('Kelola Status Verifikasi')
                ->assertSee('Daftar status laporan')
                ->assertSee('Status verifikasi')
                ->assertSee('Terakhir diperbarui');

            $browser->type('search', $report->report_number);
            $browser->waitForReload(fn (Browser $browser): Browser => $browser->press('Cari'));
            $browser->assertSee($report->report_number);

            $browser->visit(route('verifikasi.status', [
                'kelola' => $report->getKey(),
            ]).'#ubah-status')
                ->assertSee('Detail laporan dan perubahan status')
                ->assertSee('Status saat ini')
                ->assertSee('Ubah status menjadi')
                ->assertSee('Catatan perubahan status');
        });
    }

    /**
     * PBI-12 — Verifikator dapat menyimpan perubahan status laporan.
     *
     * Catatan: skenario ini memperbarui data laporan dan membuat catatan riwayat
     * sesuai implementasi controller/model changeStatus() pada aplikasi.
     */
    public function test_verifikator_can_update_report_status(): void
    {
        $report = Report::latest()->firstOrFail();

        $newStatus = VerificationStatus::where('status_id', '!=', $report->status_id)
            ->firstOrFail();

        $this->loginAsVerifier(function (Browser $browser) use ($report, $newStatus): void {
            $browser->visit(route('verifikasi.status', [
                'kelola' => $report->getKey(),
            ]).'#ubah-status')
                ->radio('status_id', (string) $newStatus->getKey())
                ->type('notes', 'Perubahan status dilakukan untuk pengujian Dusk.');

            $browser->press('Simpan perubahan')
                ->waitForLocation('/verifikasi/status')
                ->assertPathIs('/verifikasi/status');
        });

        $this->assertDatabaseHas('reports', [
            'report_id' => $report->getKey(),
            'status_id' => $newStatus->getKey(),
        ]);
    }

    /**
     * Login menggunakan akun verifikator yang disiapkan pada database testing.
     * Menggunakan akun yang sudah ada agar test tidak mengasumsikan struktur
     * role/permission maupun field wajib pada UserFactory.
     */
    private function loginAsVerifier(callable $callback): void
    {
        // Pakai akun dari DUSK_VERIFIER_EMAIL bila diisi, selain itu akun Admin uji.
        $email = env('DUSK_VERIFIER_EMAIL');
        $verifier = $email ? User::where('email', $email)->firstOrFail() : $this->admin;

        $this->browse(function (Browser $browser) use ($verifier, $callback): void {
            $browser->loginAs($verifier)
                ->visit('/')
                ->waitForLocation('/');

            $callback($browser);
        });
    }
}
