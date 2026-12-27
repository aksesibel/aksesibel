<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-02: hapus kategori dan pindahkan fasilitasnya dari panel Admin. */
class CategoryDeletionTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['role_name' => Role::ADMIN]);
        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    public function test_facilities_are_moved_before_the_category_is_deleted(): void
    {
        $facility = $this->makeFacility();
        $category = $facility->category;
        $target = $this->makeCategory();

        $this->delete(route('admin.categories.destroy', $category), ['move_to' => $target->category_id])
            ->assertRedirectToRoute('admin.categories.index')
            ->assertSessionHas('toast_success');

        $this->assertModelMissing($category);
        $this->assertSame($target->category_id, $facility->fresh()->category_id);
    }

    public function test_facilities_cannot_be_moved_to_the_category_being_deleted(): void
    {
        $facility = $this->makeFacility();

        $this->delete(route('admin.categories.destroy', $facility->category), ['move_to' => $facility->category_id])
            ->assertRedirectToRoute('admin.categories.index')
            ->assertSessionHas('toast_error', 'Kategori tujuan harus berbeda dari kategori yang dihapus.');

        $this->assertModelExists($facility->category);
    }

    public function test_target_category_sent_as_an_array_is_ignored(): void
    {
        $facility = $this->makeFacility();
        $target = $this->makeCategory();

        $this->delete(route('admin.categories.destroy', $facility->category), ['move_to' => [$target->category_id]])
            ->assertRedirectToRoute('admin.categories.index')
            ->assertSessionHas('toast_error');

        $this->assertModelExists($facility->category);
    }
}
