<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy bersama semua modul konten (Tahap 7A).
 *
 * Editor boleh mengelola konten, termasuk menghapus ke Sampah dan
 * memulihkannya, tetapi hapus permanen hanya untuk Super Admin.
 */
class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdminAktif($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->isAdminAktif($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdminAktif($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->isAdminAktif($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isAdminAktif($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAdminAktif($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->isAdminAktif($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->isAdminAktif($user);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->isSuperAdmin($user);
    }

    public function reorder(User $user): bool
    {
        return $this->isAdminAktif($user);
    }

    protected function isAdminAktif(User $user): bool
    {
        return (bool) $user->is_active
            && in_array($user->role, [User::ROLE_SUPER_ADMIN, User::ROLE_EDITOR], true);
    }

    protected function isSuperAdmin(User $user): bool
    {
        return (bool) $user->is_active && $user->isSuperAdmin();
    }
}
