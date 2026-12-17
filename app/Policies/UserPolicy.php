<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengguna hanya bisa dikelola Super Admin, dan Super Admin aktif terakhir
 * tidak bisa dihapus (Tahap 7A / AUTH-4).
 */
class UserPolicy extends AdminOnlyPolicy
{
    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model)
            && $model instanceof User
            && ! $model->isLastActiveSuperAdmin();
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return parent::forceDelete($user, $model)
            && $model instanceof User
            && ! $model->isLastActiveSuperAdmin();
    }
}
