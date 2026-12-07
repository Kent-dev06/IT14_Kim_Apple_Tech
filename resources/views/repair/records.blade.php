<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Repair Records | Kim Apple Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/repair-ui.css') }}" rel="stylesheet">
    @vite('resources/js/app.js')
</head>
<body class="repair-app">
<div class="repair-shell">
@include('repair.partials.navbar',['subtitle'=>'Device Repair'])
<div class="repair-workspace">
@include('repair.partials.topbar',['showClock'=>true])
<main class="container py-4">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="mb-4">
        <div class="small text-primary fw-bold text-uppercase">Service History</div>
        <h1 class="h2 mt-1">Repair Records</h1>
        <p class="text-secondary mb-0">Track diagnoses, assign technicians, confirm final repair costs, and review completed appointments.</p>
    </div>

    <section class="card mb-4" id="repair-records-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="dashboard-section-icon dashboard-section-icon-repairs" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4H6a2 2 0 0 0-2 2v14h16V6a2 2 0 0 0-2-2h-2"></path><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M8 11h8M8 15h5"></path></svg></span>
                <div>
                    <h2 class="h5 mb-1">Repair records</h2>
                    <span class="small text-secondary">{{ $repairs->total() }} {{ \Illuminate\Support\Str::plural('record', $repairs->total()) }}</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="get" action="{{ route('repair.records.index') }}" class="row g-2 mb-4 p-3 bg-light rounded-3">
                <div class="col-sm-6 col-lg-4"><label class="form-label" for="repair_search">Customer</label><input id="repair_search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Customer name"></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="repair_status">Repair status</label><select id="repair_status" class="form-select" name="repair_status"><option value="">All statuses</option>@foreach(\App\Enums\RepairStatus::values() as $s)<option value="{{ $s }}" @selected(request('repair_status')===$s)>{{ $s }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="repair_from">From</label><input id="repair_from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="repair_to">To</label><input id="repair_to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
                <div class="col-12 col-lg-1 d-grid align-items-end"><button class="btn btn-outline-primary">Go</button></div>
            </form>

            @forelse($repairs as $repair)
                <article class="border rounded-3 p-3 p-md-4 mb-3 shadow-sm">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3 mb-4">
                        <div>
                            <div class="small text-secondary text-uppercase fw-semibold mb-1">Customer / device</div>
                            <h3 class="h5 mb-1">{{ $repair->device->brand }} {{ $repair->device->model }}</h3>
                            <p class="text-secondary mb-0">{{ $repair->device->customer->first_name }} {{ $repair->device->customer->last_name }}</p>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <x-status-badge :status="$repair->repair_status" />
                            @can('hard-delete-records')
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'repair','id'=>$repair->repair_id]) }}" data-title="Delete repair record?" data-message="This permanently deletes this repair record.">Delete</button>
                            @endcan
                        </div>
                    </div>

                    <div class="border rounded-3 p-3 mb-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="small fw-semibold text-uppercase text-secondary">Assigned technicians</span>
                            @if($repair->cost_confirmed_at)
                                <span class="badge text-bg-success font-monospace">Final cost confirmed: PHP {{ number_format((float) $repair->final_cost, 2) }} ({{ $repair->costConfirmedBy?->name ?? 'Staff' }})</span>
                            @else
                                <span class="badge text-bg-light border text-secondary font-monospace">Estimate: PHP {{ number_format((float) $repair->cost_estimate, 2) }} &middot; Unconfirmed</span>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            @forelse($repair->activeAssignments as $assignment)
                                <span class="badge {{ $assignment->role_type === 'primary' ? 'text-bg-primary' : 'text-bg-secondary' }} d-inline-flex align-items-center gap-1">
                                    {{ $assignment->technician?->name }} ({{ ucfirst($assignment->role_type) }} &middot; {{ $assignment->technician?->specialtyLabel() }})
                                    @can('assign-technicians')
                                        <form method="post" action="{{ route('repair.repairs.unassign', [$repair, $assignment]) }}" class="d-inline ms-1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-close btn-close-white" style="font-size:0.55rem" aria-label="Unassign {{ $assignment->technician?->name }}"></button>
                                        </form>
                                    @endcan
                                </span>
                            @empty
                                <span class="small text-secondary">No technician assigned yet.</span>
                            @endforelse
                        </div>

                        @can('assign-technicians')
                            <form method="post" action="{{ route('repair.repairs.assign', $repair) }}" class="row g-2 align-items-end mt-1">
                                @csrf
                                <div class="col-sm-6">
                                    <label class="form-label small mb-1" for="assign_tech_{{ $repair->repair_id }}">Technician</label>
                                    <select id="assign_tech_{{ $repair->repair_id }}" class="form-select form-select-sm" name="technician_id" required>
                                        <option value="">Choose technician</option>
                                        @foreach($technicians as $tech)
                                            <option value="{{ $tech->user_id }}">{{ $tech->name }} &middot; {{ $tech->specialtyLabel() }} ({{ $tech->active_repair_assignments_count }} active)</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <label class="form-label small mb-1" for="assign_role_{{ $repair->repair_id }}">Assignment</label>
                                    <select id="assign_role_{{ $repair->repair_id }}" class="form-select form-select-sm" name="role_type" required>
                                        <option value="primary">Primary</option>
                                        <option value="secondary">Secondary</option>
                                    </select>
                                </div>
                                <div class="col-sm-3 d-grid">
                                    <button class="btn btn-sm btn-outline-primary">Assign</button>
                                </div>
                            </form>
                        @endcan

                        @can('confirm-repair-cost')
                            <form method="post" action="{{ route('repair.repairs.confirm-cost', $repair) }}" class="row g-2 align-items-end mt-2 pt-2 border-top">
                                @csrf
                                @method('PATCH')
                                <div class="col-sm-7">
                                    <label class="form-label small mb-1" for="confirm_cost_{{ $repair->repair_id }}">Confirm final cost (PHP)</label>
                                    <input id="confirm_cost_{{ $repair->repair_id }}" class="form-control form-control-sm font-monospace" type="number" min="0" step="0.01" name="final_cost" value="{{ $repair->final_cost ?? $repair->cost_estimate }}" required>
                                </div>
                                <div class="col-sm-5 d-grid">
                                    <button class="btn btn-sm btn-outline-success">Confirm final cost</button>
                                </div>
                            </form>
                        @endcan
                    </div>

                    <form method="post" id="repairForm{{ $repair->repair_id }}" action="/repair/repairs/{{ $repair->repair_id }}">
                        @csrf @method('PATCH')
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4"><label class="form-label" for="diagnosis{{ $repair->repair_id }}">Diagnosis</label><textarea id="diagnosis{{ $repair->repair_id }}" class="form-control" rows="3" name="diagnosis" placeholder="Diagnosis">{{ $repair->diagnosis }}</textarea></div>
                            <div class="col-md-4"><label class="form-label" for="parts{{ $repair->repair_id }}">Parts used</label><textarea id="parts{{ $repair->repair_id }}" class="form-control" rows="3" name="parts_used" placeholder="Parts used">{{ $repair->parts_used }}</textarea></div>
                            <div class="col-md-4"><label class="form-label" for="notes{{ $repair->repair_id }}">Technician notes</label><textarea id="notes{{ $repair->repair_id }}" class="form-control" rows="3" name="technician_notes" placeholder="Technician notes">{{ $repair->technician_notes }}</textarea></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="status{{ $repair->repair_id }}">Repair status</label><select id="status{{ $repair->repair_id }}" class="form-select" name="repair_status">@foreach(\App\Enums\RepairStatus::values() as $s)<option value="{{ $s }}" @selected($repair->repair_status===$s)>{{ $s }}</option>@endforeach</select></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="repair_cost{{ $repair->repair_id }}">Cost estimate</label><input id="repair_cost{{ $repair->repair_id }}" form="repairForm{{ $repair->repair_id }}" class="form-control" type="number" min="0" step="0.01" name="cost_estimate" value="{{ $repair->cost_estimate }}"></div>
                            <div class="col-sm-6 col-lg-3"><label class="form-label" for="repair_date{{ $repair->repair_id }}">Completed date</label><input id="repair_date{{ $repair->repair_id }}" form="repairForm{{ $repair->repair_id }}" class="form-control" type="date" name="date_completed" value="{{ optional($repair->date_completed)->format('Y-m-d') }}"></div>
                            <div class="col-sm-6 col-lg-3 d-grid"><button class="btn btn-primary">Save repair progress</button></div>
                        </div>
                    </form>

                    @if($repair->repairActivityLogs->isNotEmpty())
                        <details class="mt-3 pt-2 border-top">
                            <summary class="small fw-semibold text-secondary" style="cursor:pointer">Repair activity log ({{ $repair->repairActivityLogs->count() }})</summary>
                            <ul class="list-group list-group-flush mt-2">
                                @foreach($repair->repairActivityLogs as $activity)
                                    <li class="list-group-item px-0 py-1 small d-flex flex-wrap justify-content-between gap-2">
                                        <span>
                                            <strong>{{ $activity->action }}</strong>
                                            @if($activity->from_status && $activity->to_status && $activity->from_status !== $activity->to_status)
                                                <span class="text-secondary">({{ $activity->from_status }} &rarr; {{ $activity->to_status }})</span>
                                            @endif
                                            @if($activity->notes)
                                                <span class="text-secondary">&mdash; {{ $activity->notes }}</span>
                                            @endif
                                        </span>
                                        <span class="text-secondary font-monospace">{{ $activity->user?->name ?? 'System' }} &middot; {{ $activity->created_at?->format('M d, H:i') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </article>
            @empty
                <div class="text-center text-secondary border rounded-3 py-5"><div class="fs-2 mb-2" aria-hidden="true">&#128736;</div><p class="mb-0">No repair records yet.</p></div>
            @endforelse
            <div class="mt-3">{{ $repairs->links() }}</div>
        </div>
    </section>

    <section class="card" id="completed-appointments-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h5 mb-1">Completed</h2>
                <span class="small text-secondary">{{ $completedQueue->count() }} {{ \Illuminate\Support\Str::plural('appointment', $completedQueue->count()) }}</span>
            </div>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#completed-appointments-content" aria-expanded="false" aria-controls="completed-appointments-content" data-collapse-toggle data-expanded-label="Hide completed" data-collapsed-label="View completed">View completed</button>
        </div>
        <div class="collapse" id="completed-appointments-content">
            <div class="card-body">
                @forelse($completedQueue as $completedAppointment)
                    <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div>
                            <strong>{{ $completedAppointment->customer->first_name }} {{ $completedAppointment->customer->last_name }}</strong>
                            <div>{{ $completedAppointment->device->brand }} {{ $completedAppointment->device->model }}</div>
                            <div class="small text-secondary">{{ $completedAppointment->confirmed_date?->format('M d, Y') ?? $completedAppointment->preferred_date->format('M d, Y') }} &middot; {{ substr($completedAppointment->confirmed_start_time ?? $completedAppointment->preferred_start_time,0,5) }}&ndash;{{ substr($completedAppointment->confirmed_end_time ?? $completedAppointment->preferred_end_time,0,5) }}</div>
                            <div class="small mt-1">Concern: {{ $completedAppointment->concern }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2"><span class="small text-secondary">Appointment:</span><x-status-badge :status="$completedAppointment->status" /><span class="small text-secondary">Repair:</span><x-status-badge :status="$completedAppointment->repairRecord?->repair_status ?? 'Completed'" /></div>
                    </article>
                @empty
                    <p class="small text-secondary mb-0">No completed appointments yet.</p>
                @endforelse
            </div>
        </div>
    </section>
</main>
</div>
</div>
<div class="modal fade" id="deleteRecordModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><form method="post" id="deleteRecordForm">@csrf @method('DELETE')<div class="modal-header"><h2 class="modal-title fs-5" id="deleteRecordTitle">Confirm deletion</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="deleteRecordMessage"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete permanently</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('deleteRecordModal')?.addEventListener('show.bs.modal',event=>{const b=event.relatedTarget;document.getElementById('deleteRecordForm').action=b.dataset.action;document.getElementById('deleteRecordTitle').textContent=b.dataset.title;document.getElementById('deleteRecordMessage').textContent=b.dataset.message;});
document.querySelectorAll('[data-collapse-toggle]').forEach(button=>{const panel=document.querySelector(button.getAttribute('data-bs-target'));panel?.addEventListener('shown.bs.collapse',()=>button.textContent=button.dataset.expandedLabel);panel?.addEventListener('hidden.bs.collapse',()=>button.textContent=button.dataset.collapsedLabel);});
window.addEventListener('pageshow',event=>{if(event.persisted)fetch('/repair/session-check',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{if(!response.ok)window.location.replace('/login')}).catch(()=>window.location.replace('/login'))});
</script>
</body>
</html>
