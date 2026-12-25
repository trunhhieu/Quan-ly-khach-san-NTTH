<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public const TIERS = ['Tiêu chuẩn', 'Cao cấp', 'Sang trọng', 'Thượng hạng'];

    public function authorize(): bool
    {
        return session()->has('employee_id');
    }

    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'RoomNumber')],
            'type' => ['required', Rule::in(['Small', 'Large'])],
            'tier' => ['required', Rule::in(self::TIERS)],
            'address' => ['required', 'string', 'max:255', 'exists:branches,Address'],
            'location' => ['nullable', 'string', 'max:100'],
            'has_balcony' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['Available', 'Maintenance', 'Inactive'])],
        ];
    }
}
