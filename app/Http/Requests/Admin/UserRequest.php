<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');

        if (! $user) {
            return false;
        }

        // Check policy based on route action
        return match ($this->route()->getActionMethod()) {
            'store' => $user->can('create', User::class),
            'update' => $user->can('update', $this->route('user')),
            'destroy' => $user->can('delete', $this->route('user')),
            default => true,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $currentUser = $this->user('admin');

        // Determine allowed roles based on current user's role
        $allowedRoles = [];
        if ($currentUser && $currentUser->role === UserRole::SuperAdmin) {
            $allowedRoles = ['ADMIN', 'SUPER_ADMIN'];
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => [
                $isUpdate ? 'nullable' : 'required',
                'string',
                'min:8',
            ],
            'role' => ['required', Rule::in($allowedRoles)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role',
        ];
    }
}
