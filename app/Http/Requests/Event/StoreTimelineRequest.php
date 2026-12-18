<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use App\Models\Timeline;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimelineRequest extends FormRequest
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
            'title'               => ['required', 'string', 'max:150'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'start_at'            => ['required', 'date'],
            'end_at'              => ['nullable', 'date', 'after_or_equal:start_at'],
            'assigned_to'         => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'status'              => ['required', 'string', Rule::in(Timeline::statuses())],
            'is_customer_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_at.required'      => 'Tanggal & waktu mulai wajib diisi.',
            'start_at.date'          => 'Format tanggal mulai tidak valid.',
            'end_at.after_or_equal'  => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ];
    }
}
