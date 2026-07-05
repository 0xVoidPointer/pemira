<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::SuperAdmin]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): Response
    {
        // Only SUPER_ADMIN can create admin users
        if ($user->role === UserRole::SuperAdmin) {
            return Response::allow();
        }

        return Response::deny('Hanya Super Admin yang dapat menambahkan admin.');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): Response
    {
        // Cannot update self
        if ($user->id === $model->id) {
            return Response::deny('Tidak dapat mengubah akun sendiri.');
        }

        // Only SUPER_ADMIN can update other users
        if ($user->role !== UserRole::SuperAdmin) {
            return Response::deny('Hanya Super Admin yang dapat mengubah admin lain.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): Response
    {
        // Cannot delete self
        if ($user->id === $model->id) {
            return Response::deny('Tidak dapat menghapus akun sendiri.');
        }

        // Only SUPER_ADMIN can delete other users
        if ($user->role !== UserRole::SuperAdmin) {
            return Response::deny('Hanya Super Admin yang dapat menghapus admin lain.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return $user->role === UserRole::SuperAdmin;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return $user->role === UserRole::SuperAdmin;
    }
}
