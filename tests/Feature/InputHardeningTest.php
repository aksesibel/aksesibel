<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regresi: parameter berbentuk array (mis. ?q[]=x) dulu memicu error 500
 * "Array to string conversion". Sekarang nilai seperti itu diabaikan.
 */
class InputHardeningTest extends TestCase
{
    use LazilyRefreshDatabase;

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
}
