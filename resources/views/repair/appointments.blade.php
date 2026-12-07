<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Appointments | Kim Apple Tech</title>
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
        <div class="small text-primary fw-bold text-uppercase">Scheduling</div>
        <h1 class="h2 mt-1">Appointments</h1>
        <p class="text-secondary mb-0">Book new repair visits, manage appointment schedules, and advance active queue stages.</p>
    </div>

    @php($appointmentFormHasErrors=$errors->hasAny(['customer_id','device_id','preferred_date','preferred_start_time','preferred_end_time','concern']))
    <section class="card mb-4" id="create-appointment-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h5 mb-1">Create appointment</h2>
                <span class="small text-secondary">Schedule a device repair</span>
            </div>
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#create-appointment-content" aria-expanded="{{ $appointmentFormHasErrors ? 'true' : 'false' }}" aria-controls="create-appointment-content" data-collapse-toggle data-expanded-label="Hide form" data-collapsed-label="Create appointment">{{ $appointmentFormHasErrors ? 'Hide form' : 'Create appointment' }}</button>
        </div>
        <div class="collapse @if($appointmentFormHasErrors) show @endif" id="create-appointment-content">
            <div class="card-body">
                <form method="post" action="/repair/appointments" class="row g-3" data-appointment-time-form data-start-field="preferred_start_time" data-end-field="preferred_end_time" data-date-field="preferred_date" data-open-time="{{ config('shop.opening_time') }}" data-close-time="{{ config('shop.closing_time') }}" data-min-duration-minutes="{{ config('shop.appointment_min_duration_minutes') }}" data-max-duration-minutes="{{ config('shop.appointment_max_duration_minutes') }}">@csrf
                    <div class="col-md-6">
                        <label class="form-label" for="appointmentCustomer">Customer</label>
                        <select id="appointmentCustomer" class="form-select @error('customer_id') is-invalid @enderror" name="customer_id" required>
                            <option value="">Choose customer</option>
                            @foreach($customerOptions as $c)<option value="{{ $c->customer_id }}" @selected((string)old('customer_id')===(string)$c->customer_id)>{{ $c->first_name }} {{ $c->last_name }}</option>@endforeach
                        </select>
                        @error('customer_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="appointmentDevice">Device</label>
                        <select id="appointmentDevice" class="form-select @error('device_id') is-invalid @enderror" name="device_id" required>
                            <option value="">Choose device</option>
                            @foreach($devices as $d)<option value="{{ $d->device_id }}" data-owner="{{ $d->customer_id }}" @selected((string)old('device_id')===(string)$d->device_id)>{{ $d->device_type }} · {{ $d->brand }} {{ $d->model }} · {{ $d->customer->first_name }} {{ $d->customer->last_name }}</option>@endforeach
                        </select>
                        @error('device_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="staff_preferred_date">Preferred date</label>
                        <input id="staff_preferred_date" class="form-control @error('preferred_date') is-invalid @enderror" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date') }}" required>
                        @error('preferred_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="invalid-feedback" data-time-error-for="preferred_date"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="staff_preferred_start">Start</label>
                        <input id="staff_preferred_start" class="form-control @error('preferred_start_time') is-invalid @enderror" type="time" name="preferred_start_time" min="{{ config('shop.opening_time') }}" max="{{ \App\Support\AppointmentTimeRules::startLatest() }}" step="1800" value="{{ old('preferred_start_time') }}" required>
                        @error('preferred_start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="invalid-feedback" data-time-error-for="preferred_start_time"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="staff_preferred_end">End</label>
                        <input id="staff_preferred_end" class="form-control @error('preferred_end_time') is-invalid @enderror" type="time" name="preferred_end_time" min="{{ \App\Support\AppointmentTimeRules::endEarliest() }}" max="{{ config('shop.closing_time') }}" step="1800" value="{{ old('preferred_end_time') }}" required>
                        @error('preferred_end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="invalid-feedback" data-time-error-for="preferred_end_time"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="appointment_concern">Repair concern</label>
                        <textarea id="appointment_concern" class="form-control @error('concern') is-invalid @enderror" name="concern" maxlength="255" placeholder="Describe the issue" required>{{ old('concern') }}</textarea>
                        @error('concern')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><button class="btn btn-primary">Submit appointment</button></div>
                </form>
            </div>
        </div>
    </section>

    <section class="card mb-4" id="appointments-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="dashboard-section-icon dashboard-section-icon-appointments" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"></path></svg></span>
                <div>
                    <h2 class="h5 mb-1">Appointments</h2>
                    <span class="small text-secondary">{{ $appointments->total() }} {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="get" action="{{ route('repair.appointments.index') }}" class="row g-2 mb-4">
                <div class="col-md-3"><label class="form-label" for="appointment_search">Customer</label><input id="appointment_search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Customer name"></div>
                <div class="col-md-3"><label class="form-label" for="appointment_status">Status</label><select id="appointment_status" class="form-select" name="status"><option value="">All active statuses</option>@foreach(['Pending','Confirmed','Rescheduled','Cancelled','No-show'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label" for="appointment_from">From</label><input id="appointment_from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
                <div class="col-md-2"><label class="form-label" for="appointment_to">To</label><input id="appointment_to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary">Filter</button></div>
            </form>

            <div class="mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h3 class="h6 mb-1">Appointment repair queue</h3>
                        <p class="small text-secondary mb-0">Active appointments stay here and are grouped by their current repair status.</p>
                    </div>
                    <span class="badge text-bg-light border">{{ $repairQueue->count() }} {{ \Illuminate\Support\Str::plural('appointment', $repairQueue->count()) }}</span>
                </div>
                @foreach(['Pending','Received','Diagnosing','In Repair','Ready for Pickup'] as $repairStage)
                    @php($stageAppointments = $repairQueue->filter(fn($appointment) => ($appointment->repairRecord?->repair_status ?? ($appointment->status === 'Completed' ? 'Completed' : 'Pending')) === $repairStage))
                    <section class="border rounded-3 p-3 mb-3" aria-label="{{ $repairStage }} appointments">
                        <div class="d-flex justify-content-between align-items-center mb-2"><h4 class="h6 mb-0">{{ $repairStage }}</h4><span class="badge text-bg-light border">{{ $stageAppointments->count() }}</span></div>
                        @forelse($stageAppointments as $queueAppointment)
                            <article class="border rounded-3 p-3 mb-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                    <div>
                                        <strong>{{ $queueAppointment->customer->first_name }} {{ $queueAppointment->customer->last_name }}</strong>
                                        <div>{{ $queueAppointment->device->brand }} {{ $queueAppointment->device->model }}</div>
                                        <div class="small text-secondary">{{ $queueAppointment->confirmed_date?->format('M d, Y') ?? $queueAppointment->preferred_date->format('M d, Y') }} · {{ substr($queueAppointment->confirmed_start_time ?? $queueAppointment->preferred_start_time,0,5) }}–{{ substr($queueAppointment->confirmed_end_time ?? $queueAppointment->preferred_end_time,0,5) }}</div>
                                        <div class="small mt-1">Concern: {{ $queueAppointment->concern }}</div>
                                    </div>
                                    <div><span class="small text-secondary me-1">Appointment:</span><x-status-badge :status="$queueAppointment->status" /></div>
                                </div>
                                @php($isQueueFormOld=(string)old('appointment_id')===(string)$queueAppointment->appointment_id)
                                <form method="post" action="/repair/repairs" class="row g-2 align-items-end">
                                    @csrf<input type="hidden" name="appointment_id" value="{{ $queueAppointment->appointment_id }}"><input type="hidden" name="cost_estimate" value="0">
                                    @if($isQueueFormOld)@error('appointment_id')<div class="col-12"><div class="text-danger small">{{ $message }}</div></div>@enderror @endif
                                    <div class="col-sm-7 col-md-5"><label class="form-label small" for="queue_status_{{ $queueAppointment->appointment_id }}">Repair status</label><select id="queue_status_{{ $queueAppointment->appointment_id }}" class="form-select form-select-sm @if($isQueueFormOld&&$errors->has('repair_status')) is-invalid @endif" name="repair_status" required>@foreach(['Pending','Received','Diagnosing','In Repair','Ready for Pickup','Completed'] as $repairStatus)<option value="{{ $repairStatus }}" @selected(($isQueueFormOld?old('repair_status','Pending'):($queueAppointment->repairRecord?->repair_status ?? ($queueAppointment->status === 'Completed' ? 'Completed' : 'Pending')))===$repairStatus)>{{ $repairStatus }}</option>@endforeach</select>@if($isQueueFormOld)@error('repair_status')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif</div>
                                    <div class="col-sm-5 col-md-3 d-grid"><button class="btn btn-sm btn-success">Save repair status</button></div>
                                </form>
                            </article>
                        @empty
                            <p class="small text-secondary mb-0">No appointments in this stage.</p>
                        @endforelse
                    </section>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Customer / device</th><th>Preferred</th><th>Confirmed</th><th>Concern</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($appointments as $a)
                        @php($scheduledDate=$a->confirmed_date??$a->preferred_date)
                        @php($isFutureAppointment=$scheduledDate?->isAfter(today()))
                        @php($isAppointmentFormOld=(string)old('appointment_id')===(string)$a->appointment_id)
                        <tr>
                            <td><strong>{{ $a->customer->first_name }} {{ $a->customer->last_name }}</strong><br>{{ $a->device->brand }} {{ $a->device->model }}</td>
                            <td class="tabular-nums">{{ $a->preferred_date->format('M d, Y') }}<br>{{ substr($a->preferred_start_time,0,5) }}–{{ substr($a->preferred_end_time,0,5) }}</td>
                            <td class="tabular-nums">{{ $a->confirmed_date?->format('M d, Y') }}<br>@if($a->confirmed_start_time&&$a->confirmed_end_time){{ substr($a->confirmed_start_time,0,5) }}–{{ substr($a->confirmed_end_time,0,5) }}@endif</td>
                            <td>{{ $a->concern }}</td>
                            <td><x-status-badge :status="$a->status" /></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-sliders me-1" aria-hidden="true"></i>Manage</button>
                                    <div class="dropdown-menu dropdown-menu-end p-3" style="min-width:19rem">
                                        <form method="post" action="/repair/appointments/{{ $a->appointment_id }}" data-appointment-time-form data-start-field="confirmed_start_time" data-end-field="confirmed_end_time" data-date-field="confirmed_date" data-status-field="status" data-open-time="{{ config('shop.opening_time') }}" data-close-time="{{ config('shop.closing_time') }}" data-min-duration-minutes="{{ config('shop.appointment_min_duration_minutes') }}" data-max-duration-minutes="{{ config('shop.appointment_max_duration_minutes') }}">@csrf @method('PATCH')
                                            <input type="hidden" name="appointment_id" value="{{ $a->appointment_id }}">
                                            <label class="form-label small" for="confirmed_date_{{ $a->appointment_id }}">Confirmed date</label>
                                            <input id="confirmed_date_{{ $a->appointment_id }}" class="form-control form-control-sm mb-1 @if($isAppointmentFormOld&&$errors->has('confirmed_date')) is-invalid @endif" type="date" name="confirmed_date" min="{{ today()->toDateString() }}" value="{{ $isAppointmentFormOld?old('confirmed_date',optional($a->confirmed_date)->format('Y-m-d')):optional($a->confirmed_date)->format('Y-m-d') }}">
                                            @if($isAppointmentFormOld)@error('confirmed_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif
                                            <div class="invalid-feedback" data-time-error-for="confirmed_date"></div>
                                            <div class="d-flex gap-1">
                                                <div class="flex-fill"><label class="visually-hidden" for="confirmed_start_{{ $a->appointment_id }}">Confirmed start time</label><input id="confirmed_start_{{ $a->appointment_id }}" aria-label="Confirmed start time" class="form-control form-control-sm @if($isAppointmentFormOld&&$errors->has('confirmed_start_time')) is-invalid @endif" type="time" name="confirmed_start_time" min="{{ config('shop.opening_time') }}" max="{{ \App\Support\AppointmentTimeRules::startLatest() }}" step="1800" value="{{ $isAppointmentFormOld?old('confirmed_start_time',$a->confirmed_start_time):$a->confirmed_start_time }}">@if($isAppointmentFormOld)@error('confirmed_start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<div class="invalid-feedback" data-time-error-for="confirmed_start_time"></div></div>
                                                <div class="flex-fill"><label class="visually-hidden" for="confirmed_end_{{ $a->appointment_id }}">Confirmed end time</label><input id="confirmed_end_{{ $a->appointment_id }}" aria-label="Confirmed end time" class="form-control form-control-sm @if($isAppointmentFormOld&&$errors->has('confirmed_end_time')) is-invalid @endif" type="time" name="confirmed_end_time" min="{{ \App\Support\AppointmentTimeRules::endEarliest() }}" max="{{ config('shop.closing_time') }}" step="1800" value="{{ $isAppointmentFormOld?old('confirmed_end_time',$a->confirmed_end_time):$a->confirmed_end_time }}">@if($isAppointmentFormOld)@error('confirmed_end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<div class="invalid-feedback" data-time-error-for="confirmed_end_time"></div></div>
                                            </div>
                                            <select class="form-select form-select-sm my-2 @if($isAppointmentFormOld&&$errors->has('status')) is-invalid @endif" name="status">
                                                @foreach(['Confirmed','Rescheduled','Cancelled','Completed','No-show'] as $s)<option value="{{ $s }}" @selected(($isAppointmentFormOld?old('status'):$a->status)===$s) @disabled($s==='Completed'&&$isFutureAppointment)>{{ $s }}</option>@endforeach
                                            </select>
                                            @if($isAppointmentFormOld)@error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif
                                            <button class="btn btn-sm btn-outline-primary w-100">Save appointment</button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No appointments found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $appointments->links() }}
        </div>
    </section>
</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const customerSelect=document.getElementById('appointmentCustomer'), deviceSelect=document.getElementById('appointmentDevice');
function filterDevices(){if(!customerSelect||!deviceSelect)return;for(const option of deviceSelect.options){if(!option.value)continue;option.hidden=option.dataset.owner!==customerSelect.value;}if(deviceSelect.selectedOptions[0]?.hidden)deviceSelect.value='';}
customerSelect?.addEventListener('change',filterDevices);filterDevices();
document.querySelectorAll('[data-collapse-toggle]').forEach(button=>{const panel=document.querySelector(button.getAttribute('data-bs-target'));panel?.addEventListener('shown.bs.collapse',()=>button.textContent=button.dataset.expandedLabel);panel?.addEventListener('hidden.bs.collapse',()=>button.textContent=button.dataset.collapsedLabel);});
window.addEventListener('pageshow',event=>{if(event.persisted)fetch('/repair/session-check',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{if(!response.ok)window.location.replace('/login')}).catch(()=>window.location.replace('/login'))});
</script>
</body>
</html>
