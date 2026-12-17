<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PartnerSeeder;
use Database\Seeders\SettingSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $this->seed([SettingSeeder::class, PageSeeder::class, PartnerSeeder::class, MenuItemSeeder::class]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_editor_mendapat_403_lewat_url_langsung_ke_menu_super_admin(): void
    {
        $editor = User::factory()->create();
        $menu = MenuItem::query()->firstOrFail();
        $admin = User::factory()->superAdmin()->create();

        foreach ([
            '/admin/pengguna',
            '/admin/pengguna/create',
            '/admin/pengguna/'.$admin->id.'/edit',
            '/admin/pengaturan-umum',
            '/admin/teks-website',
            '/admin/menu',
            '/admin/menu/create',
            '/admin/menu/'.$menu->id.'/edit',
        ] as $url) {
            $this->actingAs($editor)->get($url)->assertForbidden();
        }

        // Super Admin tetap bisa membuka semuanya.
        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
        $this->actingAs($admin)->get('/admin/pengaturan-umum')->assertOk();
        $this->actingAs($admin)->get('/admin/teks-website')->assertOk();
        $this->actingAs($admin)->get('/admin/menu')->assertOk();
    }

    public function test_editor_tidak_melihat_menu_super_admin_di_navigasi(): void
    {
        $editor = User::factory()->create();

        $this->actingAs($editor)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('href="'.url('/admin/pengguna').'"', false)
            ->assertDontSee('href="'.url('/admin/pengaturan-umum').'"', false)
            ->assertDontSee('href="'.url('/admin/menu').'"', false)
            ->assertDontSee('href="'.url('/admin/teks-website').'"', false);
    }

    public function test_policy_konten_mengizinkan_editor_tetapi_force_delete_hanya_super_admin(): void
    {
        $editor = User::factory()->create();
        $admin = User::factory()->superAdmin()->create();
        $post = Post::factory()->create();

        Gate::forUser($editor)->allows('viewAny', Post::class);
        $this->assertTrue(Gate::forUser($editor)->allows('viewAny', Post::class));
        $this->assertTrue(Gate::forUser($editor)->allows('update', $post));
        $this->assertTrue(Gate::forUser($editor)->allows('delete', $post));
        $this->assertTrue(Gate::forUser($editor)->allows('restore', $post));
        $this->assertFalse(Gate::forUser($editor)->allows('forceDelete', $post));
        $this->assertFalse(Gate::forUser($editor)->allows('forceDeleteAny', Post::class));

        $this->assertTrue(Gate::forUser($admin)->allows('forceDelete', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('forceDeleteAny', Post::class));

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Post::class));
        $this->assertTrue(Gate::forUser($editor)->allows('viewAny', Partner::class));
        $this->assertTrue(Gate::forUser($editor)->allows('viewAny', Category::class));
    }

    public function test_editor_tidak_bisa_membuka_menu_dan_pengaturan_lewat_policy(): void
    {
        $editor = User::factory()->create();
        $menu = MenuItem::query()->firstOrFail();

        $this->assertFalse(Gate::forUser($editor)->allows('viewAny', MenuItem::class));
        $this->assertFalse(Gate::forUser($editor)->allows('update', $menu));
        $this->assertFalse(Gate::forUser($editor)->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($editor)->allows('viewAny', Setting::class));
    }

    public function test_editor_tidak_bisa_menjalankan_aksi_hapus_permanen_di_tabel(): void
    {
        $editor = User::factory()->create();
        $post = Post::factory()->create();
        $post->delete();

        $this->actingAs($editor);

        // Aksi hapus permanen tidak tampil di tabel untuk editor.
        Livewire::test(ListPosts::class)->assertTableActionHidden('forceDelete', $post);

        // Hapus permanen lewat model juga ditolak policy.
        $this->expectException(AuthorizationException::class);
        Gate::forUser($editor)->authorize('forceDelete', $post);
    }
}
