<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use App\Models\IssueCategory;
use App\Models\ReportEvidence;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\VerificationStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-07: jalur gagal saat pengiriman laporan. */
class ReportSubmissionRejectionTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_guest_is_asked_to_sign_in_before_sending_a_report(): void
    {
        $this->from(route('reports.create'))->post(route('reports.store'))
            ->assertRedirectToRoute('reports.create')
            ->assertSessionHasErrors(['authentication' => 'Silakan login terlebih dahulu sebelum mengirim laporan.']);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_missing_initial_status_is_reported(): void
    {
        $reporter = $this->createReporter();
        $this->createCurrentPeriod();

        $this->actingAs($reporter)->from(route('reports.create'))->post(route('reports.store'))
            ->assertRedirectToRoute('reports.create')
            ->assertSessionHasErrors(['status' => 'Status awal laporan belum tersedia.']);
    }

    public function test_accessibility_item_must_belong_to_the_chosen_facility(): void
    {
        [$reporter, $payload] = $this->validSubmission();
        $item = FacilityAccessibility::create([
            'facility_id' => $this->makeFacility()->getKey(),
            'accessibility_type_id' => AccessibilityType::create(['type_name' => 'Ramp'])->getKey(),
            'location_description' => 'Pintu barat',
        ]);

        $this->assertRejected($reporter, $payload + ['facility_accessibility_id' => $item->getKey()], [
            'facility_accessibility_id' => 'Item aksesibilitas tidak sesuai dengan fasilitas yang dipilih.',
        ]);
    }

    public function test_inactive_facility_is_rejected(): void
    {
        [$reporter, $payload] = $this->validSubmission();
        $payload['facility_id'] = $this->makeFacility(['facility_status' => 'inactive'])->getKey();

        $this->assertRejected($reporter, $payload, [
            'facility_id' => 'Fasilitas tidak tersedia atau sudah tidak aktif.',
        ]);
    }

    public function test_inactive_issue_category_is_rejected(): void
    {
        [$reporter, $payload] = $this->validSubmission();
        $payload['issue_category_id'] = IssueCategory::create([
            'category_name' => 'Kategori lama',
            'is_active' => false,
        ])->getKey();

        $this->assertRejected($reporter, $payload, [
            'issue_category_id' => 'Kategori kendala tidak tersedia atau sudah tidak aktif.',
        ]);
    }

    public function test_failed_save_removes_uploaded_evidence(): void
    {
        Storage::fake('public');
        [$reporter, $payload] = $this->validSubmission();
        ReportEvidence::creating(function (): void {
            throw new RuntimeException('Simulasi gagal simpan bukti.');
        });

        $this->assertRejected($reporter, $payload + ['evidences' => [UploadedFile::fake()->image('ramp.jpg')]], [
            'submission' => 'Laporan gagal disimpan. Silakan coba kembali.',
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function createReporter(): User
    {
        $role = Role::firstOrCreate(['role_name' => Role::PUBLIC]);

        return User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);
    }

    private function createCurrentPeriod(): void
    {
        ReportingPeriod::create([
            'period_name' => 'Periode uji',
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->endOfMonth(),
        ]);
    }

    /**
     * @return array{User, array<string, mixed>}
     */
    private function validSubmission(): array
    {
        $reporter = $this->createReporter();
        $this->createCurrentPeriod();
        VerificationStatus::create(['status_name' => 'Menunggu Verifikasi']);

        return [$reporter, [
            'report_title' => 'Ramp terhalang',
            'description' => 'Pot tanaman menghalangi ramp.',
            'facility_id' => $this->makeFacility()->getKey(),
            'issue_category_id' => IssueCategory::create(['category_name' => 'Akses terhalang'])->getKey(),
            'incident_date' => now()->toDateString(),
        ]];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $errors
     */
    private function assertRejected(User $reporter, array $payload, array $errors): void
    {
        $this->actingAs($reporter)->from(route('reports.create'))->post(route('reports.store'), $payload)
            ->assertRedirectToRoute('reports.create')
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('reports', 0);
    }
}
