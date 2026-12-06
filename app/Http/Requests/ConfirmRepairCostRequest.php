<?php

namespace App\Http\Requests;

use App\Models\RepairRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ConfirmRepairCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $repair = $this->route('repair');

        return Gate::allows('confirm-repair-cost')
            && $repair instanceof RepairRecord
            && $this->user()->can('confirmCost', $repair);
    }

    public function rules(): array
    {
        return [
            'final_cost' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
        ];
    }
}
