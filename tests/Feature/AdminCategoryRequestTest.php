<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Js;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/** PBI-01: validasi form kategori pada panel Admin. */
class AdminCategoryRequestTest extends TestCase
{
    use CreatesTestData, LazilyRefreshDatabase;

    public function test_creating_a_category_rejects_a_taken_name_and_slug(): void
    {
        $this->actingAsAdmin();
        $existing = $this->makeCategory();

        $this->post(route('admin.categories.store'), $this->payload($existing->category_name, $existing->slug))
            ->assertSessionHasErrors([
                'category_name' => 'Nama kategori sudah digunakan.',
                'slug' => 'Slug sudah digunakan oleh kategori lain.',
            ]);

        $this->post(route('admin.categories.store'), $this->payload('Pasar Uji', 'pasar-uji'))
            ->assertRedirectToRoute('admin.categories.index');
        $this->assertDatabaseHas('facility_categories', ['slug' => 'pasar-uji', 'is_active' => true, 'sort_order' => 0]);
    }

    public function test_updating_a_category_keeps_its_own_name_but_not_another_ones(): void
    {
        $this->actingAsAdmin();
        $category = $this->makeCategory();
        $other = $this->makeCategory();
        $url = route('admin.categories.update', $category);

        $this->put($url, $this->payload($category->category_name, $category->slug))
            ->assertSessionHasNoErrors()
            ->assertRedirectToRoute('admin.categories.index');

        $this->put($url, $this->payload($other->category_name, $other->slug))
            ->assertSessionHasErrors([
                'category_name' => 'Nama kategori sudah digunakan.',
                'slug' => 'Slug sudah digunakan oleh kategori lain.',
            ]);
    }

    public function test_category_actions_are_not_nested_inside_the_reorder_form(): void
    {
        $this->actingAsAdmin();
        $this->makeCategory();
        $this->makeCategory();

        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<form[^>]*id="reorder-form"[^>]*>(.*?)<\/form>/s', $html, $reorderForm));
        $this->assertStringNotContainsString('<form', $reorderForm[1]);
        $this->assertStringNotContainsString('open-delete-category', $reorderForm[1]);
        $this->assertMatchesRegularExpression('/<button type="submit" form="reorder-form"[^>]*>.*?Simpan Urutan/s', $html);
        $this->assertStringContainsString('<input type="hidden" form="reorder-form" :name="\'order[\' + idx + \']\'"', $html);
    }

    public function test_category_form_supports_names_with_quotes(): void
    {
        $this->actingAsAdmin();
        $category = $this->makeCategory(['category_name' => "Balai Jum'at"]);
        $url = route('admin.categories.edit', $category);

        $this->get($url)->assertOk()->assertSee('name: '.Js::from("Balai Jum'at"), false);

        $newName = 'Balai "Jum\'at" \\ Baru';

        $this->from($url)
            ->followingRedirects()
            ->put(route('admin.categories.update', $category), ['icon' => 'TidakAda'] + $this->payload($newName, $category->slug))
            ->assertSee('name: '.Js::from($newName), false);
    }

    public function test_empty_sort_order_is_saved_as_zero(): void
    {
        $this->actingAsAdmin();
        $emptyOrder = ['sort_order' => ''];

        $this->post(route('admin.categories.store'), $this->payload('Pasar Uji', 'pasar-uji') + $emptyOrder)
            ->assertSessionHasNoErrors()
            ->assertRedirectToRoute('admin.categories.index');
        $this->assertDatabaseHas('facility_categories', ['slug' => 'pasar-uji', 'sort_order' => 0]);

        $category = $this->makeCategory(['sort_order' => 5]);

        $this->put(route('admin.categories.update', $category), $this->payload($category->category_name, $category->slug) + $emptyOrder)
            ->assertSessionHasNoErrors()
            ->assertRedirectToRoute('admin.categories.index');
        $this->assertSame(0, $category->fresh()->sort_order);
    }

    private function actingAsAdmin(): void
    {
        $role = Role::firstOrCreate(['role_name' => 'Admin']);

        $this->actingAs(User::factory()->create(['role_id' => $role->getKey(), 'account_status' => 'active']));
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $name, string $slug): array
    {
        return ['category_name' => $name, 'slug' => $slug, 'icon' => 'Bus'];
    }
}
