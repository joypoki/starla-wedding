<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignEventStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeEvent = $this->route('event');
        $event      = $routeEvent instanceof Event ? $routeEvent : Event::find($routeEvent);

        return $event !== null && ($this->user()?->can('manageTeam', $event) ?? false);
    }

    public function rules(): array
    {
        return [
            'staff_id'   => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true)->whereNull('deleted_at'),
                function ($attribute, $value, $fail): void {
                    $user = User::with('role')->find($value);
                    if (! $user || ! in_array($user->role?->slug, [Role::SUPER_ADMIN, Role::ADMIN, Role::WEDDING_PLANNER], true)) {
                        $fail('Hanya akun staf (Wedding Planner, Admin, atau Super Admin) yang dapat ditugaskan.');
                    }
                },
            ],
            'assignment' => ['required', 'string', 'max:150'],
            'status'     => ['sometimes', 'string', Rule::in(['assigned', 'active', 'completed'])],
        ];
    }
}
