<?php

namespace App\Http\Requests\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor      = $this->user();
        $routeUser  = $this->route('user');
        $targetUser = $routeUser instanceof User ? $routeUser : User::find($routeUser);

        if (! $actor || ! $targetUser || ! $actor->can('update', $targetUser)) {
            return false;
        }

        if ($this->has('role_id')) {
            $requestedRoleId = $this->input('role_id');

            // If user has no permission to manage roles at all, reject any role_id manipulation
            // that attempts to change the current role (or disallow non-admin sending role_id).
            if (! $actor->isSuperAdmin() && ! $actor->isAdmin()) {
                return false;
            }

            if (is_numeric($requestedRoleId)) {
                $newRole = Role::find((int) $requestedRoleId);

                if ($newRole && (int) $requestedRoleId !== (int) $targetUser->role_id) {
                    if (! $actor->can('assignRole', [$targetUser, $newRole])) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    public function rules(): array
    {
        $routeUser = $this->route('user');
        $userId    = $routeUser instanceof User ? $routeUser->id : $routeUser;

        return [
            'name'      => ['required', 'string', 'max:150'],
            'email'     => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone'     => ['nullable', 'string', 'max:20'],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id'   => ['sometimes', 'required', 'integer', 'exists:roles,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
