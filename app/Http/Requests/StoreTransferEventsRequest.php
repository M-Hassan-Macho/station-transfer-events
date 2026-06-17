<?php

namespace App\Http\Requests;

use App\Rules\Iso8601Date;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransferEventsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'events' => ['required', 'array', 'min:1'],
            'events.*.event_id' => ['required', 'string', 'max:255'],
            'events.*.station_id' => ['required', 'string', 'max:255', 'exists:stations,code'],
            'events.*.amount' => ['required', 'numeric', 'min:0'],
            'events.*.status' => ['required', 'string', 'max:255'],
            'events.*.created_at' => ['required', 'string', new Iso8601Date],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'events.required' => 'The events field is required.',
        ];
    }
}
