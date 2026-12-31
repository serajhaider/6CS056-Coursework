<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('customer');
    }

    public function rules(): array
    {
        return ['date' => 'required|date_format:Y-m-d', 'slot' => 'required|integer|min:1', 'name' => 'required|string|max:100', 'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 ()-]{6,23}$/'], 'note' => 'nullable|string|max:800'];
    }

    public function messages(): array
    {
        return ['slot.required' => 'Choose an available time to continue.', 'date.required' => 'Choose a date for your shoot.'];
    }
}
