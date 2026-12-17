<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Filament\Auth\Pages\EditProfile;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_profil_bisa_dibuka_admin(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/admin/profile')->assertSuccessful();
    }

    public function test_admin_bisa_mengubah_nama(): void
    {
        $user = User::factory()->superAdmin()->create();

        Livewire::actingAs($user)
            ->test(EditProfile::class)
            ->fillForm(['name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_admin_bisa_mengubah_password(): void
    {
        $user = User::factory()->superAdmin()->create();

        Livewire::actingAs($user)
            ->test(EditProfile::class)
            ->fillForm([
                'password' => 'PasswordBaru#2026',
                'passwordConfirmation' => 'PasswordBaru#2026',
                'currentPassword' => 'password',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('PasswordBaru#2026', $user->fresh()->password));
    }

    public function test_ubah_password_ditolak_jika_password_lama_salah(): void
    {
        $user = User::factory()->superAdmin()->create();

        Livewire::actingAs($user)
            ->test(EditProfile::class)
            ->fillForm([
                'password' => 'PasswordBaru#2026',
                'passwordConfirmation' => 'PasswordBaru#2026',
                'currentPassword' => 'password-salah',
            ])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_admin_bisa_login_dengan_password_baru(): void
    {
        $user = User::factory()->superAdmin()->create(['password' => 'PasswordBaru#2026']);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'PasswordBaru#2026',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }
}
