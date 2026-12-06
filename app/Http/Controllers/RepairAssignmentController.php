<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTechnicianRequest;
use App\Models\{ActivityLog, RepairActivityLog, RepairAssignment, RepairRecord, User};
use App\Services\RepairNotificationSender;
use Illuminate\Support\Facades\{Auth, DB, Gate, Log};
use Throwable;

class RepairAssignmentController extends Controller
{
    public function store(AssignTechnicianRequest $request, RepairRecord $repair)
    {
        $validated = $request->validated();
        $technician = User::technicians()->findOrFail($validated['technician_id']);
        $roleType = $validated['role_type'];

        DB::transaction(function () use ($repair, $technician, $roleType): void {
            if ($roleType === 'primary') {
                RepairAssignment::where('repair_id', $repair->repair_id)
                    ->where('is_active', true)
                    ->where('role_type', 'primary')
                    ->where('technician_id', '!=', $technician->user_id)
                    ->update([
                        'is_active' => false,
                        'unassigned_at' => now(),
                    ]);
            }

            $existing = RepairAssignment::where('repair_id', $repair->repair_id)
                ->where('technician_id', $technician->user_id)
                ->where('is_active', true)
                ->first();

            if ($existing) {
                $existing->update([
                    'role_type' => $roleType,
                    'assigned_by' => Auth::id(),
                    'assigned_at' => now(),
                ]);
            } else {
                RepairAssignment::create([
                    'repair_id' => $repair->repair_id,
                    'technician_id' => $technician->user_id,
                    'assigned_by' => Auth::id(),
                    'role_type' => $roleType,
                    'is_active' => true,
                    'assigned_at' => now(),
                ]);
            }

            RepairActivityLog::create([
                'repair_id' => $repair->repair_id,
                'user_id' => Auth::id(),
                'action' => 'Technician assigned',
                'from_status' => $repair->repair_status,
                'to_status' => $repair->repair_status,
                'notes' => 'Assigned '.$roleType.' technician '.$technician->name.' ('.$technician->specialtyLabel().')',
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'Technician assigned',
                'model' => 'RepairRecord#'.$repair->repair_id,
            ]);
        });

        try {
            $deviceLabel = trim(($repair->device?->brand ?? '').' '.($repair->device?->model ?? ''));
            app(RepairNotificationSender::class)->send($technician, [
                'message' => 'You have been assigned to repair #'.$repair->repair_id.($deviceLabel !== '' ? ' ('.$deviceLabel.')' : '').'.',
                'id' => $repair->repair_id,
                'status' => $repair->repair_status,
                'link' => '/repair/technician',
                'kind' => 'repair',
            ]);
        } catch (Throwable $exception) {
            Log::warning('Could not notify technician about repair assignment.', [
                'repair_id' => $repair->repair_id,
                'technician_id' => $technician->user_id,
                'exception' => $exception,
            ]);
        }

        return back()->with('success', $technician->name.' assigned as '.$roleType.' technician.');
    }

    public function destroy(RepairRecord $repair, RepairAssignment $assignment)
    {
        Gate::authorize('assign-technicians');
        abort_unless((int) $assignment->repair_id === (int) $repair->repair_id && $assignment->is_active, 404);

        $techName = $assignment->technician?->name ?? 'Technician #'.$assignment->technician_id;

        DB::transaction(function () use ($repair, $assignment, $techName): void {
            $assignment->update([
                'is_active' => false,
                'unassigned_at' => now(),
            ]);

            RepairActivityLog::create([
                'repair_id' => $repair->repair_id,
                'user_id' => Auth::id(),
                'action' => 'Technician unassigned',
                'from_status' => $repair->repair_status,
                'to_status' => $repair->repair_status,
                'notes' => 'Unassigned '.$techName,
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'Technician unassigned',
                'model' => 'RepairRecord#'.$repair->repair_id,
            ]);
        });

        return back()->with('success', $techName.' removed from repair #'.$repair->repair_id.'.');
    }
}
