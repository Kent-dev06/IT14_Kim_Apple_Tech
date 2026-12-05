<?php

namespace App\Http\Requests;

use App\Enums\RepairStatus;
use App\Models\RepairRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTechnicianRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        $repair = $this->route('repair');

        return Gate::allows('technician-portal')
            && $repair instanceof RepairRecord
            && $this->user()->can('updateProgress', $repair);
    }

    public function rules(): array
    {
        $editableStatuses = array_map(
            fn (RepairStatus $status): string => $status->value,
            RepairStatus::technicianEditableCases()
        );

        return [
            'repair_status' => ['required', 'string', Rule::in($editableStatuses)],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'parts_used' => ['nullable', 'string', 'max:5000'],
            'technician_notes' => ['nullable', 'string', 'max:5000'],
            'cost_estimate' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var RepairRecord|null $repair */
            $repair = $this->route('repair');
            if (! $repair) {
                return;
            }

            $currentStatus = RepairStatus::tryFrom($repair->repair_status);
            $nextStatus = RepairStatus::tryFrom((string) $this->input('repair_status'));

            if (! $currentStatus || ! $nextStatus || ! $currentStatus->canTransitionTo($nextStatus, 'technician')) {
                $validator->errors()->add(
                    'repair_status',
                    'Cannot change repair status from '.$repair->repair_status.' to '.$this->input('repair_status').'.'
                );
            }

            if ($this->filled('cost_estimate')
                && $repair->cost_confirmed_at !== null
                && round((float) $this->input('cost_estimate'), 2) !== round((float) $repair->cost_estimate, 2)) {
                $validator->errors()->add(
                    'cost_estimate',
                    'The cost estimate cannot be changed after final cost confirmation.'
                );
            }
        });
    }
}
