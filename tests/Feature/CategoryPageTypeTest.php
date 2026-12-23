<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPageTypeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_admin' => true]);
    }

    public function test_locked_categories_keep_their_canonical_page_type(): void
    {
        $admin = $this->admin();

        $cases = [
            ['name' => 'Visa', 'slug' => 'visa', 'page_type' => 'catalog', 'is_catalog' => true],
            ['name' => 'Fotografer', 'slug' => 'fotografer', 'page_type' => 'form', 'is_catalog' => false],
            ['name' => 'Penukaran Uang', 'slug' => 'penukaran-uang', 'page_type' => 'form', 'is_catalog' => false],
        ];

        foreach ($cases as $data) {
            $category = Category::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'page_type' => $data['page_type'],
                'is_catalog' => $data['is_catalog'],
            ]);

            $this->actingAs($admin)
                ->get(route('admin.categories.edit', $category))
                ->assertOk()
                ->assertDontSee('Mode Tampilan Halaman Publik')
                ->assertDontSee('Mode tampilan kategori ini dikunci');

            $this->actingAs($admin)
                ->put(route('admin.categories.update', $category), [
                    'name' => $data['name'],
                    'page_type' => 'cards',
                ])
                ->assertRedirect(route('admin.categories.index'));

            $category->refresh();

            $this->assertSame($data['page_type'], $category->page_type);
            $this->assertSame($data['is_catalog'], $category->is_catalog);
        }
    }

    public function test_category_forms_do_not_expose_page_type_picker(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertDontSee('Mode Tampilan Halaman Publik')
            ->assertDontSee('name="page_type"', false);

        $category = Category::create([
            'name' => 'Jastip Viral',
            'slug' => 'jastip-viral',
            'page_type' => 'cards',
            'is_catalog' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertDontSee('Mode Tampilan Halaman Publik')
            ->assertDontSee('name="page_type"', false);
    }

    public function test_generic_category_keeps_its_page_type_when_form_is_submitted(): void
    {
        $admin = $this->admin();

        $category = Category::create([
            'name' => 'Jastip Viral',
            'slug' => 'jastip-viral',
            'page_type' => 'catalog',
            'is_catalog' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Jastip Viral',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('catalog', $category->page_type);
        $this->assertTrue($category->is_catalog);
    }

    public function test_new_locked_slug_is_created_with_canonical_page_type(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Penukaran Uang',
                'page_type' => 'cards',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'penukaran-uang')->firstOrFail();

        $this->assertSame('form', $category->page_type);
        $this->assertFalse($category->is_catalog);
    }
}
