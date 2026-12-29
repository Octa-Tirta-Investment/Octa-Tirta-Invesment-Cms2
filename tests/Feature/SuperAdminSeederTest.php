<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, mixed>
     */
    private array $configCadangan = [];

    protected function tearDown(): void
    {
        foreach ($this->configCadangan as $key => $nilai) {
            config([$key => $nilai]);
        }

        $this->configCadangan = [];

        parent::tearDown();
    }

    /**
     * Nilai dibaca lewat config/admin.php (bukan env() langsung di seeder),
     * supaya tetap bekerja ketika `php artisan config:cache` aktif di production.
     */
    private function setAdmin(string $email, string $password): void
    {
        foreach (['admin.email' => $email, 'admin.password' => $password] as $key => $nilai) {
            if (! array_key_exists($key, $this->configCadangan)) {
                $this->configCadangan[$key] = config($key);
            }
        }

        config(['admin.email' => $email, 'admin.password' => $password]);
    }

    public function test_membuat_super_admin_dari_env(): void
    {
        $this->setAdmin('admin@octa.test', 'RahasiaSekali#2026');

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'admin@octa.test')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('RahasiaSekali#2026', $user->password));
    }

    public function test_seeder_dijalankan_dua_kali_tidak_menggandakan_dan_tidak_menimpa(): void
    {
        $this->setAdmin('admin@octa.test', 'RahasiaSekali#2026');

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'admin@octa.test')->firstOrFail();
        $user->update(['name' => 'Nama Diubah Admin']);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame('Nama Diubah Admin', $user->fresh()->name);
    }

    public function test_gagal_dengan_pesan_jelas_jika_password_kosong(): void
    {
        $this->setAdmin('admin@octa.test', '');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD kosong');

        $this->seed(SuperAdminSeeder::class);
    }

    public function test_gagal_dengan_pesan_jelas_jika_email_kosong(): void
    {
        $this->setAdmin('', 'RahasiaSekali#2026');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_EMAIL belum diisi');

        $this->seed(SuperAdminSeeder::class);
    }
}
