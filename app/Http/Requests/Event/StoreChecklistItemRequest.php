<?php

namespace App\Http\Requests\Event;

use App\Models\ChecklistItem;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChecklistItemRequest extends FormRequest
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
            'category'            => ['nullable', 'string', 'max:60'],
            'title'               => ['required', 'string', 'max:150'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'due_date'            => ['nullable', 'date'],
            'priority'            => ['required', 'string', Rule::in(array_keys(ChecklistItem::priorities()))],
            'assigned_to'         => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'status'              => ['required', 'string', Rule::in(ChecklistItem::statuses())],
            'notes'               => ['nullable', 'string', 'max:1000'],
            'is_customer_visible' => ['sometimes', 'boolean'],
        ];
    }
}
