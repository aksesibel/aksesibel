<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_halaman_404_berbahasa_indonesia_dan_punya_tautan_kembali(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke beranda')
            ->assertSee(route('home'), false);
    }

    public function test_halaman_403_menampilkan_alasan_penolakan(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::create(['role_name' => 'Peran Tidak Dikenal'])->getKey(),
            'account_status' => 'active',
        ]);

        $this->actingAs($user)->get(route('account'))
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Peran akun belum memiliki akses internal')
            ->assertSee('Kembali ke halaman sebelumnya');
    }

    public function test_respons_json_tetap_json(): void
    {
        $this->getJson('/api/wilayah/999999')->assertNotFound()->assertJsonStructure(['message']);
    }
}
