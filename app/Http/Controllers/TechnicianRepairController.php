<?php

namespace App\Http\Controllers;

use App\Enums\RepairStatus;
use App\Http\Requests\UpdateTechnicianRepairRequest;
use App\Models\{ActivityLog, RepairActivityLog, RepairRecord, User};
use App\Services\RepairNotificationSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Gate, Log};
use Throwable;

class TechnicianRepairController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('technician-portal');

        /** @var User $technician */
        $technician = Auth::user();
        $baseQuery = RepairRecord::query()
            ->whereHas('activeAssignments', fn ($q) => $q->where('technician_id', $technician->user_id));

        $stats = [
            'active' => (clone $baseQuery)->where('repair_status', '!=', RepairStatus::Completed->value)->count(),
            'awaiting' => (clone $baseQuery)->whereIn('repair_status', [
                RepairStatus::AwaitingCustomerApproval->value,
                RepairStatus::PendingParts->value,
            ])->count(),
            'ready' => (clone $baseQuery)->where('repair_status', RepairStatus::ReadyForPickup->value)->count(),
            'completed' => (clone $baseQuery)->where('repair_status', RepairStatus::Completed->value)->count(),
        ];

        $statusFilter = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $tickets = (clone $baseQuery)
            ->with([
                'device.customer.user',
                'appointment',
                'activeAssignments.technician',
                'repairActivityLogs.user',
                'costConfirmedBy',
            ])
            ->when($statusFilter === 'completed', fn ($q) => $q->where('repair_status', RepairStatus::Completed->value))
            ->when(
                $statusFilter !== '' && $statusFilter !== 'completed' && in_array($statusFilter, RepairStatus::values(), true),
                fn ($q) => $q->where('repair_status', $statusFilter)
            )
            ->when(
                $statusFilter === '',
                fn ($q) => $q->where('repair_status', '!=', RepairStatus::Completed->value)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->whereHas('device', fn ($d) => $d->where('brand', 'like', '%'.$search.'%')
                        ->orWhere('model', 'like', '%'.$search.'%')
                        ->orWhere('serial_number', 'like', '%'.$search.'%'))
                        ->orWhereHas('device.customer', fn ($c) => $c->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%'));
                });
            })
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('repair.technician', compact('technician', 'tickets', 'stats'));
    }

    public function update(UpdateTechnicianRepairRequest $request, RepairRecord $repair)
    {
        $validated = $request->validated();
        $previousStatus = $repair->repair_status;

        $updates = [
            'repair_status' => $validated['repair_status'],
            'diagnosis' => $validated['diagnosis'] ?? null,
            'parts_used' => $validated['parts_used'] ?? null,
            'technician_notes' => $validated['technician_notes'] ?? null,
        ];

        if (array_key_exists('cost_estimate', $validated)
            && $validated['cost_estimate'] !== null
            && $repair->cost_confirmed_at === null) {
            $updates['cost_estimate'] = $validated['cost_estimate'];
        }

        DB::transaction(function () use ($repair, $updates, $previousStatus, $validated): void {
            $repair->update($updates);

            $statusChanged = $previousStatus !== $repair->repair_status;
            $noteSummary = trim((string) ($validated['technician_notes'] ?? ''));

            RepairActivityLog::create([
                'repair_id' => $repair->repair_id,
                'user_id' => Auth::id(),
                'action' => $statusChanged ? 'Status updated' : 'Repair notes updated',
                'from_status' => $previousStatus,
                'to_status' => $repair->repair_status,
                'notes' => $noteSummary !== '' ? $noteSummary : null,
            ]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'Technician updated repair',
                'model' => 'RepairRecord#'.$repair->repair_id,
            ]);
        });

        if ($previousStatus !== $repair->repair_status && in_array($repair->repair_status, [
            RepairStatus::AwaitingCustomerApproval->value,
            RepairStatus::PendingParts->value,
            RepairStatus::ReadyForPickup->value,
        ], true)) {
            $this->notifyFrontDesk($repair);
        }

        return back()->with('success', 'Repair ticket #'.$repair->repair_id.' updated.');
    }

    private function notifyFrontDesk(RepairRecord $repair): void
    {
        try {
            $deviceLabel = trim(($repair->device?->brand ?? '').' '.($repair->device?->model ?? ''));
            $staff = User::query()
                ->whereIn('role', ['clerk', 'admin'])
                ->where('is_active', true)
                ->get();

            foreach ($staff as $recipient) {
                app(RepairNotificationSender::class)->send($recipient, [
                    'message' => 'Repair #'.$repair->repair_id.($deviceLabel !== '' ? ' ('.$deviceLabel.')' : '').' is now '.$repair->repair_status.'.',
                    'id' => $repair->repair_id,
                    'status' => $repair->repair_status,
                    'link' => '/repair',
                    'kind' => 'repair',
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('Could not notify staff about technician repair status update.', [
                'repair_id' => $repair->repair_id,
                'exception' => $exception,
            ]);
        }
    }
}
