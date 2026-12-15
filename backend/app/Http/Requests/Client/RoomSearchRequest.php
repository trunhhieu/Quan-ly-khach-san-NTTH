<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;

class RoomSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'province' => ['sometimes', 'nullable', 'string', 'max:100'],
            'room_size' => ['sometimes', 'nullable', 'in:Small,Large'],
            'floor' => ['sometimes', 'nullable', 'in:2,3,4,5'],
            'balcony' => ['sometimes', 'nullable', 'boolean'],
            'discount' => ['sometimes', 'nullable', 'boolean'],
            'check_in' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'check_out' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:check_in'],
        ];
    }
}
