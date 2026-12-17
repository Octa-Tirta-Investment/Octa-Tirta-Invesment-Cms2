<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    /**
     * Membuat akun Super Admin pertama dari ADMIN_EMAIL dan ADMIN_PASSWORD di .env.
     *
     * Menjalankan ulang seeder ini tidak menggandakan akun dan tidak menimpa
     * data yang sudah diubah admin (AGENTS.md aturan 13).
     */
    public function run(): void
    {
        $email = trim((string) env('ADMIN_EMAIL', ''));
        $password = (string) env('ADMIN_PASSWORD', '');

        if ($email === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL belum diisi di file .env. Isi ADMIN_EMAIL dan ADMIN_PASSWORD, lalu jalankan lagi.'
            );
        }

        if (trim($password) === '') {
            throw new RuntimeException(
                'ADMIN_PASSWORD kosong di file .env. Isi ADMIN_PASSWORD dengan password yang kuat, lalu jalankan lagi.'
            );
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'password' => $password,
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ],
        );

        if ($user->wasRecentlyCreated) {
            $this->command?->info("Akun Super Admin dibuat: {$email}");
        } else {
            $this->command?->info("Akun {$email} sudah ada, tidak diubah.");
        }
    }
}
