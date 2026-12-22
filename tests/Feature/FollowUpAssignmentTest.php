<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FollowUpAssignment;
use App\Models\IssueCategory;
use App\Models\Report;
use App\Models\ReportingPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationHistory;
use App\Models\VerificationStatus;
use App\Services\FollowUpAssignmentManagement;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FollowUpAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $officer;

    private User $citizen;

    private Report $reportInFollowUp;

    private Report $reportVerified;

    private VerificationStatus $statusDalamTindakLanjut;

    private VerificationStatus $statusTerverifikasi;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles
        $roleAdmin = Role::create(['role_name' => 'Admin']);
        $roleOfficer = Role::create(['role_name' => 'Petugas Tindak Lanjut']);
        $roleCitizen = Role::create(['role_name' => 'Masyarakat']);

        // Users
        $this->admin = User::factory()->create([
            'role_id' => $roleAdmin->role_id,
            'account_status' => 'active',
        ]);
        $this->officer = User::factory()->create([
            'role_id' => $roleOfficer->role_id,
            'account_status' => 'active',
        ]);
        $this->citizen = User::factory()->create([
            'role_id' => $roleCitizen->role_id,
            'account_status' => 'active',
        ]);

        // Statuses
        $this->statusDalamTindakLanjut = VerificationStatus::create(['status_name' => 'Dalam Tindak Lanjut']);
        $this->statusTerverifikasi = VerificationStatus::create(['status_name' => 'Terverifikasi']);

        // Reports (membutuhkan facility, issue_category, period — buat minimal)
        $this->reportInFollowUp = $this->createReport($this->statusDalamTindakLanjut->status_id);
        $this->reportVerified = $this->createReport($this->statusTerverifikasi->status_id);
    }

    // ── Otorisasi ──────────────────────────────────────────────

    public function test_guest_cannot_access_assignments(): void
    {
        $this->get(route('follow-up-assignments.index'))
            ->assertRedirect(route('login'));
    }

    public function test_citizen_cannot_access_assignments(): void
    {
        $this->actingAs($this->citizen)
            ->get(route('follow-up-assignments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_index(): void
    {
        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.index'))
            ->assertOk();
    }

    public function test_officer_can_access_index(): void
    {
        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.index'))
            ->assertOk();
    }

    public function test_admin_can_access_ready_reports(): void
    {
        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports'))
            ->assertOk();
    }

    public function test_officer_cannot_access_ready_reports(): void
    {
        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.ready-reports'))
            ->assertForbidden();
    }

    public function test_admin_can_access_create_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.create', ['report_id' => $this->reportInFollowUp->report_id]))
            ->assertOk();
    }

    public function test_create_form_only_offers_eligible_reports_without_active_or_unreviewed_assignments(): void
    {
        $available = $this->createReport($this->statusDalamTindakLanjut->getKey());
        $active = $this->createReport($this->statusDalamTindakLanjut->getKey());
        $completed = $this->createReport($this->statusDalamTindakLanjut->getKey());

        foreach ([[$active, 'in_progress'], [$completed, 'completed']] as [$report, $status]) {
            FollowUpAssignment::create([
                'report_id' => $report->getKey(),
                'assigned_to' => $this->officer->getKey(),
                'assigned_by' => $this->admin->getKey(),
                'assignment_status' => $status,
                'assigned_at' => now(),
            ]);
        }

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.create'))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => $reports->contains('report_id', $available->getKey())
                && $reports->contains('report_id', $this->reportInFollowUp->getKey())
                && ! $reports->contains('report_id', $active->getKey())
                && ! $reports->contains('report_id', $completed->getKey()));
    }

    // ── Buat penugasan ─────────────────────────────────────────

    public function test_admin_can_create_assignment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportInFollowUp->report_id,
                'assigned_to' => $this->officer->id,
                'assignment_notes' => 'Segera tangani jalur kursi roda.',
                'due_date' => now()->addDays(7)->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('follow_up_assignments', [
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $this->officer->id,
            'assigned_by' => $this->admin->id,
            'assignment_status' => 'assigned',
            'assignment_notes' => 'Segera tangani jalur kursi roda.',
        ]);
    }

    public function test_report_with_active_or_unreviewed_assignment_cannot_be_assigned_again(): void
    {
        $payload = [
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $this->officer->id,
        ];

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), $payload)
            ->assertSessionHasNoErrors();

        foreach (['assigned', 'in_progress'] as $openStatus) {
            FollowUpAssignment::query()->update(['assignment_status' => $openStatus]);

            $this->actingAs($this->admin)
                ->post(route('follow-up-assignments.store'), $payload)
                ->assertSessionHasErrors('report_id');
        }

        $this->assertDatabaseCount('follow_up_assignments', 1);

        // Hasil selesai harus diputuskan Admin sebelum penugasan baru dibuat.
        FollowUpAssignment::query()->update(['assignment_status' => 'completed']);

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), $payload)
            ->assertSessionHasErrors('report_id');

        $source = FollowUpAssignment::query()->sole();
        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.rework', $source), [
                'assigned_to' => $this->officer->getKey(),
                'assignment_notes' => 'Perbaiki kembali jalur yang masih terhalang.',
            ])
            ->assertRedirect();

        $rework = FollowUpAssignment::query()->where('rework_of_assignment_id', $source->getKey())->sole();
        $this->assertSame('assigned', $rework->assignment_status);
        $this->assertSame($source->getKey(), $rework->rework_of_assignment_id);
        $this->assertSame('Perbaiki kembali jalur yang masih terhalang.', $rework->assignment_notes);
        $this->assertDatabaseCount('follow_up_assignments', 2);

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.show', $rework))
            ->assertOk()
            ->assertSee('Riwayat pengerjaan ulang')
            ->assertSee(route('follow-up-assignments.show', $source));

        $this->get(route('follow-up-assignments.show', $source))
            ->assertOk()
            ->assertSee(route('follow-up-assignments.show', $rework));

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.rework', $source), [
                'assigned_to' => $this->officer->getKey(),
                'assignment_notes' => 'Percobaan pengerjaan ulang kedua.',
            ])
            ->assertSessionHasErrors('assignment_status');

        $this->assertDatabaseCount('follow_up_assignments', 2);
    }

    public function test_admin_cannot_request_rework_for_an_assignment_that_is_not_completed(): void
    {
        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->getKey(),
            'assigned_to' => $this->officer->getKey(),
            'assigned_by' => $this->admin->getKey(),
            'assignment_status' => 'in_progress',
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.rework', $assignment), [
                'assigned_to' => $this->officer->getKey(),
                'assignment_notes' => 'Perbaiki bagian yang masih rusak.',
            ])
            ->assertSessionHasErrors('assignment_status');

        $this->assertDatabaseCount('follow_up_assignments', 1);
    }

    public function test_manager_cannot_request_rework(): void
    {
        $manager = User::factory()->create([
            'role_id' => Role::create(['role_name' => Role::FACILITY_MANAGER])->getKey(),
            'account_status' => 'active',
        ]);
        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->getKey(),
            'assigned_to' => $this->officer->getKey(),
            'assigned_by' => $this->admin->getKey(),
            'assignment_status' => 'completed',
            'assigned_at' => now(),
        ]);

        $this->actingAs($manager)
            ->post(route('follow-up-assignments.rework', $assignment), [
                'assigned_to' => $this->officer->getKey(),
                'assignment_notes' => 'Perbaiki bagian yang masih rusak.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('follow_up_assignments', 1);
    }

    public function test_report_without_verified_forwarding_history_cannot_be_assigned_or_listed(): void
    {
        $report = $this->createReport($this->statusDalamTindakLanjut->getKey(), false);

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $report->getKey(),
                'assigned_to' => $this->officer->getKey(),
            ])
            ->assertSessionHasErrors('report_id');

        $this->get(route('follow-up-assignments.ready-reports', ['stage' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => ! $reports->contains('report_id', $report->getKey()));

        $this->get(route('follow-up-assignments.create'))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => ! $reports->contains('report_id', $report->getKey()));

        $this->assertDatabaseCount('follow_up_assignments', 0);
    }

    public function test_assignment_service_rechecks_report_eligibility_after_request_validation(): void
    {
        $this->reportInFollowUp->update(['status_id' => $this->statusTerverifikasi->getKey()]);

        try {
            app(FollowUpAssignmentManagement::class)->create($this->admin, [
                'report_id' => $this->reportInFollowUp->getKey(),
                'assigned_to' => $this->officer->getKey(),
            ]);

            $this->fail('A report that is no longer eligible must not be assigned.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('report_id', $exception->errors());
        }

        $this->assertDatabaseCount('follow_up_assignments', 0);
    }

    public function test_assignment_service_rechecks_officer_eligibility_after_request_validation(): void
    {
        $this->officer->update(['account_status' => 'inactive']);

        try {
            app(FollowUpAssignmentManagement::class)->create($this->admin, [
                'report_id' => $this->reportInFollowUp->getKey(),
                'assigned_to' => $this->officer->getKey(),
            ]);

            $this->fail('An inactive officer must not receive an assignment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('assigned_to', $exception->errors());
        }

        $this->assertDatabaseCount('follow_up_assignments', 0);
    }

    public function test_admin_cannot_confirm_completion_without_a_completed_assignment(): void
    {
        $completed = VerificationStatus::create(['status_name' => 'Selesai']);

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.complete', $this->reportInFollowUp), [
                'notes' => 'Diperiksa.',
            ])
            ->assertSessionHasErrors('assignment_status');

        $this->assertDatabaseHas('reports', [
            'report_id' => $this->reportInFollowUp->getKey(),
            'status_id' => $this->statusDalamTindakLanjut->getKey(),
        ]);
        $this->assertDatabaseCount('verification_histories', 1);
    }

    public function test_officer_cannot_create_assignment(): void
    {
        $this->actingAs($this->officer)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportInFollowUp->report_id,
                'assigned_to' => $this->officer->id,
            ])
            ->assertForbidden();
    }

    public function test_facility_manager_can_access_and_create_assignment(): void
    {
        $roleManager = Role::firstOrCreate(['role_name' => 'Pengelola Fasilitas']);
        $manager = User::factory()->create([
            'role_id' => $roleManager->role_id,
            'account_status' => 'active',
        ]);

        $this->actingAs($manager)
            ->get(route('follow-up-assignments.ready-reports'))
            ->assertOk();

        $this->actingAs($manager)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportInFollowUp->report_id,
                'assigned_to' => $this->officer->id,
                'assignment_notes' => 'Instruksi pengelola fasilitas.',
                'due_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('follow_up_assignments', [
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_by' => $manager->id,
            'assigned_to' => $this->officer->id,
        ]);
    }

    // ── Validasi ────────────────────────────────────────────────

    public function test_cannot_assign_report_not_in_follow_up_status(): void
    {
        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportVerified->report_id,
                'assigned_to' => $this->officer->id,
            ])
            ->assertSessionHasErrors('report_id');
    }

    public function test_cannot_assign_to_non_officer_role(): void
    {
        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportInFollowUp->report_id,
                'assigned_to' => $this->citizen->id,
            ])
            ->assertSessionHasErrors('assigned_to');
    }

    public function test_due_date_cannot_be_in_past(): void
    {
        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.store'), [
                'report_id' => $this->reportInFollowUp->report_id,
                'assigned_to' => $this->officer->id,
                'due_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('due_date');
    }

    // ── Lihat detail ────────────────────────────────────────────

    public function test_admin_can_see_any_assignment(): void
    {
        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $this->officer->id,
            'assigned_by' => $this->admin->id,
            'assignment_status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.show', $assignment->assignment_id))
            ->assertOk();
    }

    public function test_officer_can_see_own_assignment(): void
    {
        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $this->officer->id,
            'assigned_by' => $this->admin->id,
            'assignment_status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.show', $assignment->assignment_id))
            ->assertOk();
    }

    public function test_officer_cannot_see_others_assignment(): void
    {
        $otherOfficer = User::factory()->create([
            'role_id' => Role::where('role_name', 'Petugas Tindak Lanjut')->first()->role_id,
            'account_status' => 'active',
        ]);

        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $otherOfficer->id,
            'assigned_by' => $this->admin->id,
            'assignment_status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.show', $assignment->assignment_id))
            ->assertForbidden();
    }

    public function test_inactive_admin_cannot_access_index(): void
    {
        $this->admin->update(['account_status' => 'inactive']);

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.index'))
            ->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_inactive_officer_cannot_access_index(): void
    {
        $this->officer->update(['account_status' => 'inactive']);

        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.index'))
            ->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_access_ready_reports(): void
    {
        $this->admin->update(['account_status' => 'inactive']);

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports'))
            ->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_access_create_form(): void
    {
        $this->admin->update(['account_status' => 'inactive']);

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.create'))
            ->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_inactive_officer_cannot_access_show(): void
    {
        $assignment = FollowUpAssignment::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'assigned_to' => $this->officer->id,
            'assigned_by' => $this->admin->id,
            'assignment_status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $this->officer->update(['account_status' => 'inactive']);

        $this->actingAs($this->officer)
            ->get(route('follow-up-assignments.show', $assignment->assignment_id))
            ->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_coordination_queue_distinguishes_open_assignments_from_results_ready_for_confirmation(): void
    {
        $pending = $this->createReport($this->statusDalamTindakLanjut->status_id);
        $handling = $this->createReport($this->statusDalamTindakLanjut->status_id);
        $review = $this->reportInFollowUp;
        $completed = VerificationStatus::create(['status_name' => 'Selesai']);

        foreach ([[$review, 'completed'], [$handling, 'completed'], [$handling, 'in_progress'], [$pending, 'cancelled']] as [$report, $status]) {
            FollowUpAssignment::create([
                'report_id' => $report->getKey(),
                'assigned_to' => $this->officer->getKey(),
                'assigned_by' => $this->admin->getKey(),
                'assignment_status' => $status,
                'assigned_at' => now(),
            ]);
        }

        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['stage' => 'unassigned']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => $reports->pluck('report_id')->all() === [$pending->getKey()])
            ->assertViewHas('counts', ['unassigned' => 1, 'handling' => 1, 'review' => 1]);

        $this->get(route('follow-up-assignments.ready-reports', ['stage' => 'review']))
            ->assertOk()
            ->assertViewHas('reports', fn ($reports) => $reports->pluck('report_id')->all() === [$review->getKey()])
            ->assertSee(route('follow-up-assignments.complete', $review));

        $reviewAssignment = FollowUpAssignment::query()
            ->where('report_id', $review->getKey())
            ->where('assignment_status', 'completed')
            ->firstOrFail();
        $this->get(route('follow-up-assignments.ready-reports', ['stage' => 'review']))
            ->assertOk()
            ->assertSee(route('follow-up-assignments.rework', $reviewAssignment));

        $manager = User::factory()->create([
            'role_id' => Role::create(['role_name' => Role::FACILITY_MANAGER])->getKey(),
            'account_status' => 'active',
        ]);
        $this->actingAs($manager)
            ->get(route('follow-up-assignments.ready-reports', ['stage' => 'review']))
            ->assertOk()
            ->assertDontSee(route('follow-up-assignments.complete', $review))
            ->assertDontSee(route('follow-up-assignments.rework', $reviewAssignment));

        $this->post(route('follow-up-assignments.complete', $review), [
            'notes' => 'Konfirmasi oleh pengelola fasilitas.',
        ])->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.complete', $handling), [
                'notes' => 'Ada penugasan yang masih berjalan.',
            ])
            ->assertSessionHasErrors('assignment_status');

        $this->actingAs($this->admin)
            ->post(route('follow-up-assignments.complete', $review), [
                'notes' => 'Hasil penanganan sudah diperiksa.',
            ])->assertRedirectToRoute('follow-up-assignments.ready-reports', ['stage' => 'review']);

        $this->assertDatabaseHas('reports', [
            'report_id' => $review->getKey(),
            'status_id' => $completed->getKey(),
        ]);
        $this->assertDatabaseHas('verification_histories', [
            'actor_id' => $this->admin->getKey(),
            'previous_status_id' => $this->statusDalamTindakLanjut->getKey(),
            'new_status_id' => $completed->getKey(),
            'notes' => 'Hasil penanganan sudah diperiksa.',
        ]);

        $this->get(route('follow-up-assignments.ready-reports', ['stage' => 'review']))
            ->assertOk()
            ->assertViewHas('counts', ['unassigned' => 1, 'handling' => 1, 'review' => 0]);
    }

    public function test_ready_reports_does_not_expose_reporter_identity(): void
    {
        $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]))
            ->assertOk()
            ->assertSee($this->reportInFollowUp->report_number)
            ->assertSee($this->reportInFollowUp->facility->name)
            ->assertDontSee($this->citizen->name)
            ->assertDontSee($this->citizen->email)
            ->assertDontSee('Rina W. (privat)')
            ->assertDontSee('Pintu masuk utara')
            ->assertDontSee('jalur-pemandu.jpg');
    }

    public function test_ready_reports_displays_not_recorded_when_verification_result_is_null_or_empty(): void
    {
        Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => null,
            'notes' => 'Menunggu verifikasi lapangan',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('Hasil verifikasi belum dicatat')
            ->assertSee('bg-gray-100 text-gray-700')
            ->assertDontSee('bg-green-100 text-green-800');
    }

    public function test_ready_reports_orders_verifications_by_verified_at_precedence(): void
    {
        $vNewer = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Hasil Terbaru Berdasarkan Tanggal',
            'notes' => 'Verifikasi tanggal baru',
            'verified_at' => Carbon::parse('2026-11-20 10:00:00'),
        ]);

        $vOlder = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Hasil Lama Berdasarkan Tanggal',
            'notes' => 'Verifikasi tanggal lama',
            'verified_at' => Carbon::parse('2026-11-10 10:00:00'),
        ]);

        $this->assertTrue($vOlder->verification_id > $vNewer->verification_id);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('Hasil Terbaru Berdasarkan Tanggal')
            ->assertDontSee('Hasil Lama Berdasarkan Tanggal');
    }

    public function test_ready_reports_uses_verification_id_as_tie_breaker_for_same_verified_at(): void
    {
        $sameTime = Carbon::parse('2026-11-20 12:00:00');

        $v1 = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Verifikasi ID Lama',
            'notes' => 'Catatan 1',
            'verified_at' => $sameTime,
        ]);

        $v2 = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Verifikasi ID Baru Tie Breaker',
            'notes' => 'Catatan 2',
            'verified_at' => $sameTime,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('Verifikasi ID Baru Tie Breaker')
            ->assertDontSee('Verifikasi ID Lama');
    }

    public function test_ready_reports_prioritizes_dated_verification_over_undated(): void
    {
        $vDated = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Verifikasi Memiliki Tanggal',
            'notes' => 'Catatan bertanggal',
            'verified_at' => Carbon::parse('2026-11-15 09:00:00'),
        ]);

        $vUndated = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Verifikasi Tanpa Tanggal ID Lebih Tinggi',
            'notes' => 'Catatan tanpa tanggal',
            'verified_at' => null,
        ]);

        $this->assertTrue($vUndated->verification_id > $vDated->verification_id);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('Verifikasi Memiliki Tanggal')
            ->assertDontSee('Verifikasi Tanpa Tanggal ID Lebih Tinggi');
    }

    public function test_ready_reports_picks_highest_id_when_all_verifications_are_undated(): void
    {
        $v1 = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Undated Verifikasi ID 1',
            'verified_at' => null,
        ]);

        $v2 = Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Undated Verifikasi ID 2 Fallback',
            'verified_at' => null,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('Undated Verifikasi ID 2 Fallback')
            ->assertDontSee('Undated Verifikasi ID 1');
    }

    public function test_ready_reports_displays_verified_at_in_asia_jakarta_timezone(): void
    {
        Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Valid',
            'notes' => 'Lolos verifikasi',
            'verified_at' => Carbon::parse('2026-11-22 17:00:00', 'Asia/Jakarta'),
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertSee('22 Nov 2026, 17:00 WIB')
            ->assertDontSee('22 Nov 2026, 10:00 WIB');
    }

    public function test_ready_reports_renders_dash_without_wib_when_verified_at_is_null(): void
    {
        Verification::create([
            'report_id' => $this->reportInFollowUp->report_id,
            'verifier_id' => $this->admin->id,
            'verification_result' => 'Sesuai',
            'notes' => 'Lolos verifikasi tanpa tanggal',
            'verified_at' => null,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('follow-up-assignments.ready-reports', ['selected_id' => $this->reportInFollowUp->report_id]));

        $response->assertOk()
            ->assertDontSee('- WIB');
    }

    // ── Helper ──────────────────────────────────────────────────

    /**
     * Buat Report minimal untuk testing.
     * Memerlukan tabel pendukung (facility_categories, facilities, issue_categories, reporting_periods).
     */
    private function createReport(int $statusId, bool $withForwardingHistory = true): Report
    {
        // Buat dependensi minimal jika belum ada
        $facilityCategory = FacilityCategory::firstOrCreate(
            ['category_name' => 'Test Category'],
        );
        $facility = Facility::firstOrCreate(
            ['name' => 'Test Facility'],
            ['category_id' => $facilityCategory->category_id],
        );
        $issueCategory = IssueCategory::firstOrCreate(
            ['category_name' => 'Test Issue'],
        );
        $period = ReportingPeriod::firstOrCreate(
            ['period_name' => 'Test Period'],
            ['start_date' => now()->startOfYear(), 'end_date' => now()->endOfYear()],
        );

        $report = Report::create([
            'report_number' => 'RPT-'.fake()->unique()->numerify('######'),
            'user_id' => $this->citizen->id,
            'facility_id' => $facility->facility_id,
            'issue_category_id' => $issueCategory->issue_category_id,
            'status_id' => $statusId,
            'period_id' => $period->period_id,
            'description' => 'Laporan tes.',
        ]);

        if ($withForwardingHistory && $statusId === $this->statusDalamTindakLanjut->getKey()) {
            $verification = Verification::create([
                'report_id' => $report->getKey(),
                'verifier_id' => $this->admin->getKey(),
                'verification_result' => 'Dalam Tindak Lanjut',
                'notes' => 'Laporan diverifikasi dan diteruskan.',
                'verified_at' => null,
            ]);

            VerificationHistory::create([
                'verification_id' => $verification->getKey(),
                'actor_id' => $this->admin->getKey(),
                'previous_status_id' => $this->statusTerverifikasi->getKey(),
                'new_status_id' => $this->statusDalamTindakLanjut->getKey(),
                'notes' => 'Laporan diverifikasi dan diteruskan.',
                'changed_at' => now(),
            ]);
        }

        return $report;
    }
}
