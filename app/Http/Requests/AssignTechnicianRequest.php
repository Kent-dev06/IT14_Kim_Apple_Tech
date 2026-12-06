<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssignTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('assign-technicians');
    }

    public function rules(): array
    {
        return [
            'technician_id' => [
                'required',
                'integer',
                Rule::exists('users', 'user_id')
                    ->where('role', 'technician')
                    ->where('is_active', true),
            ],
            'role_type' => ['required', Rule::in(['primary', 'secondary'])],
        ];
    }

    public function messages(): array
    {
        return [
            'technician_id.required' => 'Choose a technician to assign.',
            'technician_id.exists' => 'Select an active technician account.',
            'role_type.in' => 'Choose either a primary or secondary assignment role.',
        ];
    }
}
