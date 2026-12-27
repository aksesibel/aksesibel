<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** Notifikasi hasil aksi harus terlihat di panel Admin (PBI-01 dan PBI-02). */
class AdminToastTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    public function test_success_message_is_shown_in_the_admin_panel(): void
    {
        $this->followingRedirects()
            ->delete(route('admin.facilities.destroy', $this->makeFacility()))
            ->assertOk()
            ->assertSee('Fasilitas berhasil dihapus.');
    }

    public function test_error_message_is_shown_in_the_admin_panel(): void
    {
        $facility = $this->makeFacility();

        $this->followingRedirects()
            ->delete(route('admin.categories.destroy', $facility->category_id))
            ->assertOk()
            ->assertSee('masih memiliki 1 fasilitas');
    }
}
