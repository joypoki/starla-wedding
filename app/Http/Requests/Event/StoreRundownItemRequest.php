<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class StoreRundownItemRequest extends FormRequest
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
            'activity'         => ['required', 'string', 'max:150'],
            'location'         => ['nullable', 'string', 'max:150'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['nullable', 'date_format:H:i', 'after:start_time'],
            'person_in_charge' => ['nullable', 'string', 'max:150'],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'sort_order'       => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'activity.required'      => 'Nama kegiatan rundown wajib diisi.',
            'start_time.required'    => 'Waktu mulai wajib diisi.',
            'start_time.date_format' => 'Format waktu mulai harus JJ:MM.',
            'end_time.date_format'   => 'Format waktu selesai harus JJ:MM.',
            'end_time.after'         => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
