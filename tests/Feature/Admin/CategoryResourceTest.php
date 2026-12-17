<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_daftar_kategori_bisa_dibuka_admin(): void
    {
        Category::factory()->create([
            'name' => ['id' => 'Kesehatan Air', 'en' => 'Water Health'],
            'slug' => 'kesehatan-air',
        ]);

        $this->get('/admin/kategori')
            ->assertOk()
            ->assertSee('Kategori')
            ->assertSee('Kesehatan Air');
    }

    public function test_slug_terisi_otomatis_dari_nama_indonesia_dan_unik(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => ['id' => 'Kesehatan Air', 'en' => 'Water Health']])
            ->call('create')
            ->assertHasNoFormErrors();

        $pertama = Category::where('slug', 'kesehatan-air')->first();
        $this->assertNotNull($pertama);
        $this->assertSame('Kesehatan Air', $pertama->t('name', 'id'));
        $this->assertSame('Water Health', $pertama->t('name', 'en'));

        // Nama sama untuk kategori kedua -> slug dapat akhiran -2 (tetap unik).
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => ['id' => 'Kesehatan Air']])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'kesehatan-air-2']);
    }

    public function test_kategori_baru_masuk_urutan_terakhir(): void
    {
        Category::factory()->create(['sort_order' => 3]);
        Category::factory()->create(['sort_order' => 7]);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => ['id' => 'Lingkungan']])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(8, Category::where('slug', 'lingkungan')->value('sort_order'));
    }

    public function test_slug_bisa_diedit_manual(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['id' => 'Kesehatan Air'],
                'slug' => 'air-sehat',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'air-sehat']);
    }

    public function test_nama_indonesia_wajib_diisi(): void
    {
        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['id' => '', 'en' => 'Water Health'],
                'slug' => 'water-health',
            ])
            ->call('create')
            ->assertHasFormErrors(['name.id' => 'required']);

        $this->assertSame(0, Category::count());
    }

    public function test_slug_tidak_boleh_kembar_saat_diedit_manual(): void
    {
        Category::factory()->create(['slug' => 'kesehatan-air']);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['id' => 'Air Lain'],
                'slug' => 'kesehatan-air',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_ubah_kategori_tidak_mengubah_slug_sendiri(): void
    {
        $kategori = Category::factory()->create([
            'name' => ['id' => 'Kesehatan Air', 'en' => 'Water Health'],
            'slug' => 'kesehatan-air',
        ]);

        Livewire::test(EditCategory::class, ['record' => $kategori->getRouteKey()])
            ->fillForm(['name' => ['id' => 'Air dan Kesehatan']])
            ->call('save')
            ->assertHasNoFormErrors();

        $kategori->refresh();
        $this->assertSame('Air dan Kesehatan', $kategori->t('name', 'id'));
        $this->assertSame('kesehatan-air', $kategori->slug);
    }

    public function test_hapus_kategori_kosongkan_kategori_tulisan(): void
    {
        $kategori = Category::factory()->create(['slug' => 'kesehatan-air']);
        $post = Post::factory()->create(['category_id' => $kategori->id]);

        Livewire::test(ListCategories::class)
            ->callTableAction('delete', $kategori)
            ->assertHasNoTableActionErrors();

        $this->assertSoftDeleted('categories', ['id' => $kategori->id]);
        $this->assertNull($post->fresh()->category_id);
    }

    public function test_urutan_kategori_bisa_naik_turun(): void
    {
        $a = Category::factory()->create(['slug' => 'a', 'sort_order' => 1]);
        $b = Category::factory()->create(['slug' => 'b', 'sort_order' => 2]);
        $c = Category::factory()->create(['slug' => 'c', 'sort_order' => 3]);

        Livewire::test(ListCategories::class)
            ->callTableAction('turun', $a)
            ->callTableAction('naik', $c);

        // a turun: [b, a, c]; lalu c naik: [b, c, a].
        $this->assertSame([3, 1, 2], [
            $a->fresh()->sort_order,
            $b->fresh()->sort_order,
            $c->fresh()->sort_order,
        ]);

        Livewire::test(ListCategories::class)
            ->call('reorderTable', [$b->id, $a->id, $c->id]);

        $this->assertSame([2, 1, 3], [
            $a->fresh()->sort_order,
            $b->fresh()->sort_order,
            $c->fresh()->sort_order,
        ]);
    }
}
