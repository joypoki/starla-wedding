<?php

namespace App\Http\Requests\Event;

use App\Models\Event;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignEventVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeEvent = $this->route('event');
        $event      = $routeEvent instanceof Event ? $routeEvent : Event::find($routeEvent);

        return $event !== null && ($this->user()?->can('manageVendors', $event) ?? false);
    }

    public function rules(): array
    {
        return [
            'vendor_id'           => ['required', 'integer', Rule::exists('vendors', 'id')->whereNull('deleted_at')->where('status', Vendor::STATUS_ACTIVE)],
            'service_description' => ['nullable', 'string', 'max:1000'],
            'agreed_price'        => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'status'              => ['required', 'string', Rule::in(['assigned', 'confirmed', 'completed'])],
        ];
    }
}
