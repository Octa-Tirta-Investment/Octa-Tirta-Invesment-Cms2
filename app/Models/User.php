<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    /**
     * Peran yang tersedia (lihat docs/database.md).
     */
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_EDITOR = 'editor';

    /**
     * Label peran di admin.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_EDITOR => 'Editor',
    ];

    protected static function booted(): void
    {
        // Super Admin aktif terakhir tidak boleh dinonaktifkan atau diturunkan.
        static::saving(function (User $user): void {
            if (! $user->exists) {
                return;
            }

            $sebelumAktif = $user->getOriginal('role') === self::ROLE_SUPER_ADMIN
                && (bool) $user->getOriginal('is_active');
            $sesudahAktif = $user->role === self::ROLE_SUPER_ADMIN
                && (bool) $user->is_active;

            if ($sebelumAktif && ! $sesudahAktif && ! static::adaSuperAdminAktifLain($user->getKey())) {
                $pesan = 'Super Admin aktif terakhir tidak bisa dinonaktifkan atau diturunkan. Tambahkan Super Admin aktif lain dulu.';

                throw ValidationException::withMessages([
                    'role' => $pesan,
                    'is_active' => $pesan,
                ]);
            }
        });

        // Super Admin aktif terakhir tidak boleh dihapus.
        static::deleting(function (User $user): void {
            if ($user->isLastActiveSuperAdmin()) {
                throw ValidationException::withMessages([
                    'user' => 'Super Admin aktif terakhir tidak bisa dihapus. Tambahkan Super Admin aktif lain dulu.',
                ]);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Akun nonaktif dan akun di Sampah ditolak masuk ke panel (AGENTS.md aturan 11).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active && ! $this->trashed();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isActiveSuperAdmin(): bool
    {
        if (! $this->isSuperAdmin() || ! $this->is_active || $this->trashed()) {
            return false;
        }

        return true;
    }

    /**
     * Apakah akun ini satu-satunya Super Admin aktif yang tersisa?
     */
    public function isLastActiveSuperAdmin(): bool
    {
        if (! $this->exists || ! $this->isActiveSuperAdmin()) {
            return false;
        }

        return ! static::adaSuperAdminAktifLain($this->getKey());
    }

    public static function adaSuperAdminAktifLain(?int $kecualiId = null): bool
    {
        return static::query()
            ->where('role', self::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->when($kecualiId !== null, fn ($query) => $query->whereKeyNot($kecualiId))
            ->exists();
    }

    public static function jumlahSuperAdminAktif(): int
    {
        return static::query()
            ->where('role', self::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->count();
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? (string) $this->role;
    }
}
