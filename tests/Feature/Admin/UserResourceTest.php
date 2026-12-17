<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create());

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_daftar_pengguna_bisa_dibuka_super_admin(): void
    {
        $editor = User::factory()->create(['name' => 'Editor Konten']);

        $this->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Editor Konten')
            ->assertSee($editor->email)
            ->assertSee('Editor');
    }

    public function test_super_admin_bisa_menambah_editor_dan_password_di_hash(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Editor Baru',
                'email' => 'editor.baru@contoh.com',
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
                'password' => 'PasswordBaru#2026',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $baru = User::query()->where('email', 'editor.baru@contoh.com')->firstOrFail();

        $this->assertSame('Editor Baru', $baru->name);
        $this->assertSame(User::ROLE_EDITOR, $baru->role);
        $this->assertTrue($baru->is_active);
        $this->assertTrue(Hash::check('PasswordBaru#2026', $baru->password));
        $this->assertNotSame('PasswordBaru#2026', $baru->password);
    }

    public function test_validasi_pengguna_baru_wajib_nama_email_unik_dan_password(): void
    {
        $ada = User::factory()->create(['email' => 'sudah.ada@contoh.com']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => '',
                'email' => $ada->email,
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
                'password' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['name', 'email', 'password']);

        $this->assertDatabaseMissing('users', ['name' => '']);
    }

    public function test_super_admin_bisa_mengubah_data_dan_password_pengguna(): void
    {
        $editor = User::factory()->create(['name' => 'Editor Lama', 'password' => 'PasswordLama#2026']);
        $hashLama = $editor->password;

        // Tanpa mengisi password: password lama tetap dipakai.
        Livewire::test(EditUser::class, ['record' => $editor->getKey()])
            ->fillForm([
                'name' => 'Editor Ubah',
                'email' => $editor->email,
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $editor->refresh();
        $this->assertSame('Editor Ubah', $editor->name);
        $this->assertSame($hashLama, $editor->password);

        // Mengisi password: password diganti dan di-hash.
        Livewire::test(EditUser::class, ['record' => $editor->getKey()])
            ->fillForm([
                'name' => 'Editor Ubah',
                'email' => $editor->email,
                'role' => User::ROLE_EDITOR,
                'is_active' => false,
                'password' => 'PasswordGanti#2026',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $editor->refresh();
        $this->assertFalse($editor->is_active);
        $this->assertTrue(Hash::check('PasswordGanti#2026', $editor->password));
    }

    public function test_super_admin_aktif_terakhir_tidak_bisa_dinonaktifkan(): void
    {
        $admin = auth()->user();

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->fillForm([
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => false,
                'password' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['is_active']);

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_super_admin_aktif_terakhir_tidak_bisa_diturunkan(): void
    {
        $admin = auth()->user();

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->fillForm([
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
                'password' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['role']);

        $this->assertSame(User::ROLE_SUPER_ADMIN, $admin->fresh()->role);
    }

    public function test_super_admin_aktif_terakhir_tidak_bisa_dihapus_lewat_tabel_maupun_model(): void
    {
        $admin = auth()->user();
        $editor = User::factory()->create();

        $this->assertFalse(auth()->user()->can('delete', $admin));
        $this->assertTrue(auth()->user()->can('delete', $editor));

        Livewire::test(ListUsers::class)
            ->assertTableActionDisabled('delete', $admin);

        try {
            $admin->delete();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user', $e->errors());
        }

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_super_admin_lain_bisa_dinonaktifkan_diturunkan_dan_dihapus(): void
    {
        $utama = auth()->user();
        $kedua = User::factory()->superAdmin()->create(['email' => 'admin.kedua@contoh.com']);

        Livewire::test(EditUser::class, ['record' => $kedua->getKey()])
            ->fillForm([
                'name' => $kedua->name,
                'email' => $kedua->email,
                'role' => User::ROLE_EDITOR,
                'is_active' => true,
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(User::ROLE_EDITOR, $kedua->fresh()->role);

        // Sekarang admin utama kembali menjadi satu-satunya Super Admin aktif.
        $this->assertTrue($utama->fresh()->isLastActiveSuperAdmin());

        // Pulihkan kedua sebagai Super Admin, lalu nonaktifkan dan hapus.
        $kedua->refresh()->update(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $this->assertFalse($utama->fresh()->isLastActiveSuperAdmin());

        $kedua->update(['is_active' => false]);
        $this->assertTrue($utama->fresh()->isLastActiveSuperAdmin());

        // Setelah ada Super Admin aktif lain, akun kedua (nonaktif) boleh dihapus.
        $this->assertTrue(auth()->user()->can('delete', $kedua->fresh()));
        $kedua->delete();
        $this->assertSoftDeleted('users', ['id' => $kedua->id]);

        // Super Admin aktif lain juga boleh dihapus.
        $ketiga = User::factory()->superAdmin()->create();
        $this->assertTrue(auth()->user()->can('delete', $ketiga));
        $ketiga->delete();
        $this->assertSoftDeleted('users', ['id' => $ketiga->id]);
        $this->assertDatabaseHas('users', ['id' => $utama->id]);
    }
}
