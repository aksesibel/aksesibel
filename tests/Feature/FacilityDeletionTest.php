<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\VerificationStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: hapus fasilitas dari panel Admin. */
class FacilityDeletionTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->admin = User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);
        $this->actingAs($this->admin);
    }

    public function test_facility_with_reports_cannot_be_deleted(): void
    {
        $facility = $this->makeFacility(['name' => 'Halte Berlaporan']);
        $report = $this->makeReport($facility);

        $this->delete(route('admin.facilities.destroy', $facility))
            ->assertRedirectToRoute('admin.facilities.index')
            ->assertSessionHas('toast_error', 'Fasilitas "Halte Berlaporan" tidak dapat dihapus karena memiliki 1 laporan masyarakat.')
            ->assertSessionMissing('toast_success');

        $this->assertModelExists($facility);
        $this->assertModelExists($report);
    }

    public function test_facility_without_reports_can_be_deleted(): void
    {
        $facility = $this->makeFacility();

        $this->delete(route('admin.facilities.destroy', $facility))
            ->assertRedirectToRoute('admin.facilities.index')
            ->assertSessionHas('toast_success', 'Fasilitas berhasil dihapus.');

        $this->assertModelMissing($facility);
    }

    private function makeReport(Facility $facility): Report
    {
        return Report::create([
            'report_number' => 'HAPUS-001',
            'user_id' => $this->admin->getKey(),
            'facility_id' => $facility->getKey(),
            'issue_category_id' => IssueCategory::create(['category_name' => 'Akses terhalang'])->getKey(),
            'status_id' => VerificationStatus::create(['status_name' => 'Menunggu Verifikasi'])->getKey(),
            'period_id' => ReportingPeriod::create(['period_name' => 'Desember', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31'])->getKey(),
            'description' => 'Akses terhalang.',
        ]);
    }
}
