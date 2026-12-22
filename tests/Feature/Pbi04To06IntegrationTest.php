<?php

namespace Tests\Feature;

use App\Models\AccessibilityType;
use App\Models\FacilityAccessibility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

class Pbi04To06IntegrationTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_pbi_04_accessibility_type_crud_consistency_and_public_sync(): void
    {
        $adminRole = Role::create(['role_name' => Role::FACILITY_MANAGER]);
        $admin = User::factory()->create([
            'role_id' => $adminRole->getKey(),
            'account_status' => 'active',
        ]);

        // 1. Create
        $this->actingAs($admin)
            ->post(route('accessibility-types.store'), [
                'type_name' => 'Ramp Landai',
                'description' => 'Jalur landai untuk pengguna kursi roda',
            ])
            ->assertRedirectToRoute('accessibility-types.index');

        $type = AccessibilityType::where('type_name', 'Ramp Landai')->firstOrFail();

        // 2. Read (Admin & Public Filter)
        $this->actingAs($admin)
            ->get(route('accessibility-types.index'))
            ->assertOk()
            ->assertSee('Ramp Landai');

        $this->get(route('facilities.index'))
            ->assertOk()
            ->assertSee('Ramp Landai');

        // 3. Link to Facility & verify consistency (cannot delete when used)
        $facility = $this->makeFacility(['name' => 'Perpustakaan Daerah']);
        FacilityAccessibility::create([
            'facility_id' => $facility->getKey(),
            'accessibility_type_id' => $type->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);

        $this->actingAs($admin)
            ->delete(route('accessibility-types.destroy', $type))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('accessibility_types', [
            'accessibility_type_id' => $type->getKey(),
        ]);

        // 4. Update & verify sync on public facility list & detail
        $this->actingAs($admin)
            ->put(route('accessibility-types.update', $type), [
                'type_name' => 'Ramp Kursi Roda',
                'description' => 'Jalur landai standar aksesibilitas',
            ])
            ->assertRedirectToRoute('accessibility-types.index');

        $this->get(route('facilities.index'))
            ->assertOk()
            ->assertSee('Ramp Kursi Roda');

        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSee('Ramp Kursi Roda');

        // 5. Delete unused type
        $unusedType = AccessibilityType::create(['type_name' => 'Handrail Sementara']);
        $this->actingAs($admin)
            ->delete(route('accessibility-types.destroy', $unusedType))
            ->assertRedirectToRoute('accessibility-types.index');

        $this->assertDatabaseMissing('accessibility_types', [
            'accessibility_type_id' => $unusedType->getKey(),
        ]);
    }

    public function test_pbi_05_facility_accessibility_links_and_displays_on_detail_and_public_views(): void
    {
        $managerRole = Role::create(['role_name' => Role::FACILITY_MANAGER]);
        $manager = User::factory()->create([
            'role_id' => $managerRole->getKey(),
            'account_status' => 'active',
        ]);

        $facility = $this->makeFacility(['name' => 'Stasiun Pusat']);
        $type = AccessibilityType::create(['type_name' => 'Guiding Block']);

        // Store facility accessibility
        $this->actingAs($manager)
            ->post(route('facility-accessibilities.store'), [
                'facility_id' => $facility->getKey(),
                'accessibility_type_id' => $type->getKey(),
                'availability_status' => 'available',
                'condition_status' => 'good',
                'location_description' => 'Sepanjang peron utama',
            ])
            ->assertRedirectToRoute('facility-accessibilities.index');

        $accessibility = FacilityAccessibility::where('facility_id', $facility->getKey())
            ->where('accessibility_type_id', $type->getKey())
            ->firstOrFail();

        // Check detail page for facility manager
        $this->actingAs($manager)
            ->get(route('facility-accessibilities.show', $accessibility))
            ->assertOk()
            ->assertSee('Stasiun Pusat')
            ->assertSee('Guiding Block')
            ->assertSee('Sepanjang peron utama');

        // Check public/masyarakat facility detail page
        $this->get(route('facilities.show', $facility))
            ->assertOk()
            ->assertSee('Stasiun Pusat')
            ->assertSee('Guiding Block')
            ->assertSee('Sepanjang peron utama');
    }

    public function test_pbi_06_facility_manager_can_record_inspection_and_view_history(): void
    {
        $managerRole = Role::create(['role_name' => Role::FACILITY_MANAGER]);
        // Pengguna lain dibuat lebih dulu agar id pengelola bukan id pertama.
        User::factory()->create(['role_id' => $managerRole->getKey()]);
        $manager = User::factory()->create([
            'role_id' => $managerRole->getKey(),
            'account_status' => 'active',
        ]);

        $facility = $this->makeFacility(['name' => 'Rumah Sakit Umum']);
        $type = AccessibilityType::create(['type_name' => 'Toilet Aksesibel']);
        $accessibility = FacilityAccessibility::create([
            'facility_id' => $facility->getKey(),
            'accessibility_type_id' => $type->getKey(),
            'availability_status' => 'available',
            'condition_status' => 'good',
        ]);

        $this->actingAs($manager)
            ->post(route('facility-accessibilities.inspections.store', $accessibility), [
                'inspection_date' => '2026-12-01',
                'condition_result' => 'good',
                'notes' => 'Pegangan tangan kokoh dan pintu cukup lebar',
                'information_source' => 'Pemeriksaan Lapangan',
            ])
            ->assertRedirectToRoute('facility-accessibilities.show', $accessibility);

        $this->assertDatabaseHas('accessibility_inspections', [
            'facility_accessibility_id' => $accessibility->getKey(),
            'inspector_id' => $manager->getKey(),
            'condition_result' => 'good',
            'notes' => 'Pegangan tangan kokoh dan pintu cukup lebar',
            'information_source' => 'Pemeriksaan Lapangan',
        ]);

        $this->actingAs($manager)
            ->get(route('facility-accessibilities.show', $accessibility))
            ->assertOk()
            ->assertSee('Pegangan tangan kokoh dan pintu cukup lebar')
            ->assertSee('Pemeriksaan Lapangan');

        $this->actingAs($manager)
            ->post(route('facility-accessibilities.inspections.store', $accessibility), [
                'inspection_date' => now()->addDay()->toDateString(),
                'condition_result' => 'good',
            ])
            ->assertSessionHasErrors('inspection_date');

        $this->assertDatabaseCount('accessibility_inspections', 1);

        // Pemeriksaan bertanggal lama masuk riwayat tanpa menimpa kondisi terkini.
        $this->actingAs($manager)
            ->post(route('facility-accessibilities.inspections.store', $accessibility), [
                'inspection_date' => '2026-11-01',
                'condition_result' => 'major_damage',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('accessibility_inspections', 2);
        $this->assertSame('good', $accessibility->fresh()->condition_status);
    }

    public function test_search_query_ignores_non_string_array_input(): void
    {
        $managerRole = Role::create(['role_name' => Role::FACILITY_MANAGER]);
        $manager = User::factory()->create([
            'role_id' => $managerRole->getKey(),
            'account_status' => 'active',
        ]);

        $this->actingAs($manager)
            ->get(route('accessibility-types.index', ['q' => ['invalid']]))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('facility-accessibilities.index', ['q' => ['invalid']]))
            ->assertOk();
    }
}
