<?php

namespace Tests\Feature;

use App\Models\FollowUpAssignment;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\VerificationStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class ReportEvidenceAccessTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private Report $report;

    private ReportEvidence $evidence;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $reporter = $this->userWithRole(Role::PUBLIC);
        $this->report = Report::create([
            'report_number' => 'LAP-BUKTI',
            'user_id' => $reporter->getKey(),
            'facility_id' => $this->makeFacility()->getKey(),
            'issue_category_id' => IssueCategory::create(['category_name' => 'Fasilitas rusak'])->getKey(),
            'status_id' => VerificationStatus::create(['status_name' => 'Menunggu Verifikasi'])->getKey(),
            'period_id' => ReportingPeriod::create([
                'period_name' => 'Periode uji',
                'start_date' => now()->startOfMonth(),
                'end_date' => now()->endOfMonth(),
            ])->getKey(),
            'description' => 'Ramp retak.',
        ]);
        Storage::disk('local')->put('report-evidences/bukti.png', base64_decode(self::PNG));
        $this->evidence = ReportEvidence::create([
            'report_id' => $this->report->getKey(),
            'file_path' => 'report-evidences/bukti.png',
            'file_type' => 'image/png',
        ]);
    }

    public function test_public_storage_path_no_longer_serves_report_evidence(): void
    {
        Storage::disk('public')->put('report-evidences/lama.png', base64_decode(self::PNG));

        $this->get('/storage/report-evidences/lama.png')->assertNotFound();
        $this->get('/storage/report-evidences/bukti.png')->assertNotFound();
    }

    public function test_guest_other_citizen_and_unassigned_officer_cannot_open_evidence(): void
    {
        $this->get($this->evidence->url())->assertRedirect(route('login'));
        $this->actingAs($this->userWithRole(Role::PUBLIC))->get($this->evidence->url())->assertForbidden();
        $this->actingAs($this->userWithRole(Role::FOLLOW_UP_OFFICER))->get($this->evidence->url())->assertForbidden();
    }

    public function test_reporter_admin_manager_and_assigned_officer_can_open_evidence(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $officer = $this->userWithRole(Role::FOLLOW_UP_OFFICER);
        FollowUpAssignment::create([
            'report_id' => $this->report->getKey(),
            'assigned_to' => $officer->getKey(),
            'assigned_by' => $admin->getKey(),
            'assignment_status' => 'in_progress',
            'assigned_at' => now(),
        ]);

        foreach ([$this->report->user, $admin, $this->userWithRole(Role::FACILITY_MANAGER), $officer] as $user) {
            $this->actingAs($user)->get($this->evidence->url())->assertOk();
        }
    }

    public function test_evidence_must_belong_to_the_report_in_the_url(): void
    {
        $other = Report::create(['report_number' => 'LAP-LAIN'] + $this->report->only([
            'user_id', 'facility_id', 'issue_category_id', 'status_id', 'period_id', 'description',
        ]));

        $this->actingAs($this->report->user)
            ->get(route('reports.evidence', [$other->getKey(), $this->evidence->getKey()]))
            ->assertNotFound();
    }

    public function test_legacy_public_file_is_moved_to_private_disk_on_first_authorized_view(): void
    {
        Storage::disk('local')->delete('report-evidences/bukti.png');
        Storage::disk('public')->put('report-evidences/bukti.png', base64_decode(self::PNG));

        $this->actingAs($this->report->user)->get($this->evidence->url())->assertOk();

        Storage::disk('local')->assertExists('report-evidences/bukti.png');
        Storage::disk('public')->assertMissing('report-evidences/bukti.png');
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create([
            'role_id' => Role::firstOrCreate(['role_name' => $role])->getKey(),
            'account_status' => 'active',
        ]);
    }
}
