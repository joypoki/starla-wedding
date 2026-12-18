<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use App\Models\Rundown;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRundownRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeEvent = $this->route('event');
        $event      = $routeEvent instanceof Event ? $routeEvent : Event::find($routeEvent);

        return $event !== null && ($this->user()?->can('manageOperations', $event) ?? false);
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status'      => ['required', 'string', Rule::in(Rundown::statuses())],
        ];
    }
}
