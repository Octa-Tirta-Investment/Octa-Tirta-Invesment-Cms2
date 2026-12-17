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
     * @var array<string, array{env: mixed, server: mixed}>
     */
    private array $envCadangan = [];

    protected function tearDown(): void
    {
        foreach ($this->envCadangan as $key => $nilai) {
            $_ENV[$key] = $nilai['env'];
            $_SERVER[$key] = $nilai['server'];
        }

        $this->envCadangan = [];

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        if (! array_key_exists($key, $this->envCadangan)) {
            $this->envCadangan[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
            ];
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    public function test_membuat_super_admin_dari_env(): void
    {
        $this->setEnv('ADMIN_EMAIL', 'admin@octa.test');
        $this->setEnv('ADMIN_PASSWORD', 'RahasiaSekali#2026');

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'admin@octa.test')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_SUPER_ADMIN, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('RahasiaSekali#2026', $user->password));
    }

    public function test_seeder_dijalankan_dua_kali_tidak_menggandakan_dan_tidak_menimpa(): void
    {
        $this->setEnv('ADMIN_EMAIL', 'admin@octa.test');
        $this->setEnv('ADMIN_PASSWORD', 'RahasiaSekali#2026');

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'admin@octa.test')->firstOrFail();
        $user->update(['name' => 'Nama Diubah Admin']);

        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame('Nama Diubah Admin', $user->fresh()->name);
    }

    public function test_gagal_dengan_pesan_jelas_jika_password_kosong(): void
    {
        $this->setEnv('ADMIN_EMAIL', 'admin@octa.test');
        $this->setEnv('ADMIN_PASSWORD', '');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD kosong');

        $this->seed(SuperAdminSeeder::class);
    }

    public function test_gagal_dengan_pesan_jelas_jika_email_kosong(): void
    {
        $this->setEnv('ADMIN_EMAIL', '');
        $this->setEnv('ADMIN_PASSWORD', 'RahasiaSekali#2026');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_EMAIL belum diisi');

        $this->seed(SuperAdminSeeder::class);
    }
}
