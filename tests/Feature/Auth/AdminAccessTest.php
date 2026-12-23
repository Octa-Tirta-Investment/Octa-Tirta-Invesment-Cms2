<?php

namespace Tests\Feature\Auth;

use App\Filament\Auth\Pages\Login;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_diarahkan_ke_halaman_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_bisa_login_lewat_form_filament(): void
    {
        $user = User::factory()->superAdmin()->create();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at, 'last_login_at harus terisi setelah login.');
        $this->assertTrue(session()->has('octa_welcome'), 'Login berhasil harus menandai sesi untuk animasi sambutan dasbor.');
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        $user = User::factory()->inactive()->create();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_password_salah_ditolak(): void
    {
        $user = User::factory()->superAdmin()->create();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'bukan-password-ini',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_brand_panel_menampilkan_nama_lengkap_dan_logo_perusahaan(): void
    {
        Setting::set('company_name', [
            'id' => 'PT. OCTA TIRTA INVESTMENT',
            'en' => 'PT. OCTA TIRTA INVESTMENT',
        ]);

        $this->assertFileExists(public_path('images/logo-octa.png'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('PT. OCTA TIRTA INVESTMENT')
            ->assertSee('images/logo-octa.png', false)
            ->assertSee('octa-auth-brand', false)
            ->assertSee('octa-auth-card', false)
            ->assertSee('Selamat Datang Kembali')
            ->assertSee('Water Engineering')
            ->assertDontSee('Daftar sekarang')
            ->assertDontSee('Sistem Aktif')
            ->assertDontSee('Koneksi aman')
            ->assertDontSee('Koneksi terenkripsi')
            ->assertDontSee('Sistem CMS internal')
            ->assertDontSee('Panel Admin CMS');

        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/admin')
            ->assertOk()
            ->assertSee('PT. OCTA TIRTA INVESTMENT')
            ->assertSee('images/logo-octa.png', false);
    }

    public function test_akun_aktif_bisa_membuka_panel_admin(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/admin')->assertSuccessful();
    }

    public function test_akun_nonaktif_ditolak_saat_membuka_panel_admin(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_halaman_register_tidak_tersedia(): void
    {
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('filament.admin.auth.logout'))
            ->assertRedirect();

        $this->assertGuest();
    }
}
