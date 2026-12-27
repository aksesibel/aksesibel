<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * Regresi: parameter berbentuk array (mis. ?q[]=x) dulu memicu error 500
 * "Array to string conversion". Sekarang nilai seperti itu diabaikan.
 */
class InputHardeningTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    /** @return array<string, array{string}> */
    public static function publicArrayQueries(): array
    {
        return [
            'cari fasilitas q[]' => ['/fasilitas?q[]=x'],
            'cari fasilitas wilayah[]' => ['/fasilitas?province_id[]=1&city_id[]=2'],
            'cari fasilitas status[]' => ['/fasilitas?accessibility_status[]=x&category_id[]=1'],
            'data peta q[]' => ['/api/fasilitas/peta?q[]=x'],
            'data peta kategori[]' => ['/api/fasilitas/peta?category[]=x&status[]=y'],
            'wilayah level[]' => ['/api/wilayah?level[]=x'],
            'wilayah parent_id[]' => ['/api/wilayah?parent_id[]=1'],
        ];
    }

    #[DataProvider('publicArrayQueries')]
    public function test_public_pages_ignore_array_query_values(string $url): void
    {
        $this->get($url)->assertStatus(200);
    }

    public function test_category_page_ignores_array_query_values_but_still_searches_text(): void
    {
        $facility = $this->makeFacility(['name' => 'Halte Mawar']);
        $this->makeFacility(['name' => 'Halte Melati', 'category_id' => $facility->category_id]);
        $url = route('categories.show', $facility->category->slug);

        $this->get($url.'?q[]=x&accessibility_status[]=y')->assertOk()->assertSee('Halte Mawar')->assertSee('Halte Melati');
        $this->get($url.'?q=Mawar')->assertOk()->assertSee('value="Mawar"', false)->assertSee('Halte Mawar')->assertDontSee('Halte Melati');
    }

    public function test_map_data_rejects_array_bbox_with_validation_error(): void
    {
        $this->getJson('/api/fasilitas/peta?bbox[]=1')->assertStatus(422);
    }

    public function test_admin_facility_list_ignores_array_query_values(): void
    {
        $role = Role::firstOrCreate(['role_name' => Role::ADMIN]);
        $admin = User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']);

        $this->actingAs($admin)
            ->get('/admin/fasilitas?q[]=x&accessibility_status[]=y')
            ->assertOk();
    }

    public function test_login_with_array_email_is_rejected_without_server_error(): void
    {
        $this->post(route('login.store'), ['email' => ['x'], 'password' => 'apa-saja'])
            ->assertSessionHasErrors('email');
    }

    public function test_registration_stores_email_in_lowercase(): void
    {
        Role::firstOrCreate(['role_name' => Role::PUBLIC]);

        $this->post(route('register.store'), [
            'name' => 'Pengguna Baru',
            'email' => '  Baru.Pengguna@Example.COM ',
            'password' => 'Aksesibel-Aman-2026',
            'password_confirmation' => 'Aksesibel-Aman-2026',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'baru.pengguna@example.com']);
    }

    public function test_manager_created_user_email_is_stored_in_lowercase(): void
    {
        $managerRole = Role::firstOrCreate(['role_name' => Role::FACILITY_MANAGER]);
        $publicRole = Role::firstOrCreate(['role_name' => Role::PUBLIC]);
        $manager = User::factory()->create(['role_id' => $managerRole->getKey(), 'account_status' => 'active']);

        $this->actingAs($manager)->post(route('manage.users.store'), [
            'name' => 'Pengguna Kelola',
            'email' => ' Kelola.Baru@Example.COM ',
            'role_id' => $publicRole->getKey(),
            'account_status' => 'active',
            'password' => 'Aksesibel-Aman-2026',
            'password_confirmation' => 'Aksesibel-Aman-2026',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'kelola.baru@example.com']);
    }

    public function test_email_that_differs_only_in_case_is_rejected_as_duplicate(): void
    {
        $managerRole = Role::firstOrCreate(['role_name' => Role::FACILITY_MANAGER]);
        $publicRole = Role::firstOrCreate(['role_name' => Role::PUBLIC]);
        $manager = User::factory()->create(['role_id' => $managerRole->getKey(), 'account_status' => 'active']);
        User::factory()->create(['email' => 'sudah.ada@example.com', 'role_id' => $publicRole->getKey()]);

        $this->actingAs($manager)->post(route('manage.users.store'), [
            'name' => 'Duplikat',
            'email' => 'SUDAH.ADA@example.com',
            'role_id' => $publicRole->getKey(),
            'account_status' => 'active',
            'password' => 'Aksesibel-Aman-2026',
            'password_confirmation' => 'Aksesibel-Aman-2026',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'sudah.ada@example.com')->count());
    }

    public function test_profile_update_stores_email_in_lowercase(): void
    {
        $publicRole = Role::firstOrCreate(['role_name' => Role::PUBLIC]);
        $user = User::factory()->create(['role_id' => $publicRole->getKey(), 'account_status' => 'active']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => '  Profil.Baru@Example.COM',
        ])->assertSessionHasNoErrors();

        $this->assertSame('profil.baru@example.com', $user->fresh()->email);
    }
}
