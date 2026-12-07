<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportDevicesCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-repairs') ?? false;
    }

    public function rules(): array
    {
        return [
            'devices_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }
}
