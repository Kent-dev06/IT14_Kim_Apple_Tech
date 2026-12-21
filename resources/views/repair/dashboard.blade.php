<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $canManageRepairs ? ($admin ? 'Admin dashboard' : 'Clerk dashboard') : 'My appointments' }} | Kim Apple Tech</title>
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
    @if(session('csv_import_errors'))<div class="alert alert-warning"><strong>CSV rows skipped:</strong><ul class="mb-0 mt-1">@foreach(session('csv_import_errors') as $csvError)<li>{{ $csvError }}</li>@endforeach</ul></div>@endif
    @if($canManageRepairs && !$admin)
        <section class="clerk-welcome mb-4" aria-labelledby="clerkWelcomeTitle">
            <div><span class="clerk-welcome-kicker">CLERK WORKSPACE</span><h1 id="clerkWelcomeTitle">Welcome back, {{ Auth::user()->name }}</h1><p>Give every customer a smooth repair experience. Find a returning customer or start a new visit.</p></div>
        </section>
    @else
        <h1 class="h3">{{ $canManageRepairs ? 'Admin dashboard' : 'My device repairs' }}</h1>
    @endif

    @if(!$canManageRepairs)
        <div class="row g-3 my-3">
            @foreach(['Registered devices'=>$stats['devices'],'Pending appointments'=>$stats['pending'],'Active repairs'=>$stats['repairs']] as $label=>$count)
                <div class="col-sm-4"><div class="card card-body"><span class="text-secondary">{{ $label }}</span><strong class="fs-3">{{ $count }}</strong></div></div>
            @endforeach
        </div>
        @php
            $activeTab = $errors->hasAny(['preferred_date','preferred_start_time','preferred_end_time','device_id','concern','concern_type','concern_other','brand','model','serial_number']) ? 'appointments' : ($errors->hasAny(['first_name','last_name','contact_number','address']) ? 'profile' : (request('tab') === 'appointments' ? 'appointments' : 'profile'));
        @endphp
        <ul class="nav nav-tabs mb-3" id="customerTabs" role="tablist">
            @foreach(['profile'=>'Profile','appointments'=>'My Appointments','history'=>'Repair History'] as $tab=>$label)
                <li class="nav-item" role="presentation"><button class="nav-link @if($activeTab===$tab) active @endif" id="{{ $tab }}-tab" data-bs-toggle="tab" data-bs-target="#{{ $tab }}-pane" type="button" role="tab" aria-controls="{{ $tab }}-pane" aria-selected="{{ $activeTab===$tab?'true':'false' }}">{{ $label }}</button></li>
            @endforeach
        </ul>
        <div class="tab-content" id="customerTabContent">
            <section class="tab-pane fade @if($activeTab==='profile') show active @endif" id="profile-pane" role="tabpanel" aria-labelledby="profile-tab" tabindex="0">
                <div class="card card-body"><h2 class="h5">My profile</h2><form method="post" action="/repair/profile" class="row g-3">@csrf @method('PATCH')
                    @foreach(['first_name'=>'First name','last_name'=>'Last name','contact_number'=>'Contact number','address'=>'Address'] as $field=>$label)<div class="col-md-6"><label class="form-label" for="profile_{{ $field }}">{{ $label }}</label><input id="profile_{{ $field }}" class="form-control @error($field) is-invalid @enderror" name="{{ $field }}" value="{{ old($field,$customer->$field) }}" maxlength="{{ $field==='address'?255:($field==='contact_number'?20:50) }}">@error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>@endforeach
                    <div class="col-12"><button class="btn btn-primary">Save profile</button></div></form></div>
            </section>
            <section class="tab-pane fade @if($activeTab==='appointments') show active @endif" id="appointments-pane" role="tabpanel" aria-labelledby="appointments-tab" tabindex="0">
                <section class="card card-body mb-3" id="customer-device-registration"><div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3"><div><span class="clerk-section-kicker">YOUR DEVICES</span><h2 class="h5 mb-1">Add a device</h2><p class="text-secondary mb-0">Register a smartphone or computer to book a repair.</p></div><span class="badge rounded-pill text-bg-light border">{{ $registeredDevices->total() }} {{ \Illuminate\Support\Str::plural('device', $registeredDevices->total()) }}</span></div>
                    <form method="post" action="/repair/devices" class="row g-3">@csrf
                        <div class="col-md-4"><label class="form-label" for="customer_device_type">Device type</label><select id="customer_device_type" class="form-select @error('device_type') is-invalid @enderror" name="device_type" required><option value="">Choose device type</option><option value="Smartphone" @selected(old('device_type')==='Smartphone')>Smartphone</option><option value="Computer" @selected(old('device_type')==='Computer')>Computer</option></select>@error('device_type')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-4"><label class="form-label" for="customer_device_brand">Device brand</label><input id="customer_device_brand" class="form-control @error('brand') is-invalid @enderror" name="brand" value="{{ old('brand') }}" placeholder="e.g. Apple, Samsung, Dell" required>@error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-4"><label class="form-label" for="customer_device_model">Model</label><input id="customer_device_model" class="form-control @error('model') is-invalid @enderror" name="model" value="{{ old('model') }}" placeholder="e.g. iPhone 15 or Galaxy S24" required>@error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-4"><label class="form-label" for="customer_device_serial">Serial number / IMEI <span class="fw-normal text-secondary">(optional)</span></label><input id="customer_device_serial" class="form-control @error('serial_number') is-invalid @enderror" name="serial_number" value="{{ old('serial_number') }}" placeholder="Serial number or IMEI">@error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><button class="btn btn-primary">Add device</button></div>
                    </form>
                    <div class="border-top mt-4 pt-3"><h3 class="h6 mb-3">My registered devices</h3>@if($registeredDevices->isEmpty())<div class="text-secondary">No devices yet. Add a device above to start an appointment.</div>@else<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Type</th><th>Brand</th><th>Model</th><th>Serial number</th></tr></thead><tbody>@foreach($registeredDevices as $device)<tr><td>{{ $device->device_type }}</td><td>{{ $device->brand }}</td><td>{{ $device->model }}</td><td class="text-break">{{ $device->serial_number ?: '—' }}</td></tr>@endforeach</tbody></table></div>{{ $registeredDevices->links() }}@endif</div>
                </section>
                <div class="card card-body mb-3" id="appointment-form"><h2 class="h5">Create appointment</h2>
                    @if($devices->isEmpty())<div class="alert alert-info mb-0">Add a device above to request a repair appointment. <a href="#customer-device-registration" class="alert-link">Add a device</a>.</div>
                    @else<form method="post" action="/repair/appointments" id="customerAppointmentForm" class="row g-3" data-appointment-time-form data-start-field="preferred_start_time" data-end-field="preferred_end_time" data-date-field="preferred_date" data-open-time="{{ config('shop.opening_time') }}" data-close-time="{{ config('shop.closing_time') }}" data-min-duration-minutes="{{ config('shop.appointment_min_duration_minutes') }}" data-max-duration-minutes="{{ config('shop.appointment_max_duration_minutes') }}">@csrf
                        <div class="col-12"><div class="alert alert-light border mb-0"><strong>Available appointments:</strong> Monday to Friday, 9:00 AM to 10:00 PM.</div></div>
                        <div class="col-md-6"><label class="form-label" for="appointmentDevice">Device</label><select id="appointmentDevice" class="form-select @error('device_id') is-invalid @enderror" name="device_id" required><option value="">Choose your device</option>@foreach($devices as $device)<option value="{{ $device->device_id }}" data-device-type="{{ $device->device_type }}" @selected((string)old('device_id')===(string)$device->device_id)>{{ $device->device_type }} · {{ $device->brand }} {{ $device->model }}</option>@endforeach</select>@error('device_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label" for="preferred_date">Preferred date</label><input id="preferred_date" class="form-control @error('preferred_date') is-invalid @enderror" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date') }}" required>@error('preferred_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_date"></div></div>
                        <div class="col-md-3"><label class="form-label" for="preferred_start_time">Start time</label><input id="preferred_start_time" class="form-control @error('preferred_start_time') is-invalid @enderror" type="time" name="preferred_start_time" min="{{ config('shop.opening_time') }}" max="{{ \App\Support\AppointmentTimeRules::startLatest() }}" step="1800" value="{{ old('preferred_start_time') }}" required>@error('preferred_start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_start_time"></div></div>
                        <div class="col-md-3"><label class="form-label" for="preferred_end_time">End time</label><input id="preferred_end_time" class="form-control @error('preferred_end_time') is-invalid @enderror" type="time" name="preferred_end_time" min="{{ \App\Support\AppointmentTimeRules::endEarliest() }}" max="{{ config('shop.closing_time') }}" step="1800" value="{{ old('preferred_end_time') }}" required>@error('preferred_end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_end_time"></div></div>
                        <div class="col-12"><label class="form-label" for="concern_type">What issue are you experiencing?</label><select id="concern_type" class="form-select @error('concern_type') is-invalid @enderror" name="concern_type" data-issue-selector data-smartphone-issues='["Cracked screen","Battery problem","Charging problem","Phone will not turn on","Water or liquid damage","Camera problem","Speaker or microphone problem","Software problem","Network or connectivity problem","Other"]' data-computer-issues='["Computer will not turn on","Slow performance","Blue screen or system crash","Battery or power problem","Charging problem","Broken screen","Keyboard or trackpad problem","Overheating or fan noise","Wi-Fi or connectivity problem","Virus or software problem","Storage or data recovery","Other"]' required><option value="">Choose a device first</option></select>@error('concern_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="mt-2" data-other-issue hidden><label class="form-label" for="concern_other">Describe the specific problem</label><textarea id="concern_other" class="form-control @error('concern_other') is-invalid @enderror" name="concern_other" maxlength="255" placeholder="Tell us what is happening" aria-describedby="concernOtherHelp">{{ old('concern_other') }}</textarea><div id="concernOtherHelp" class="form-text">Maximum 255 characters.</div>@error('concern_other')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        </div>
                        <div class="col-12"><button class="btn btn-primary">Submit appointment</button></div>
                    </form>@endif
                </div>
                <div class="card card-body"><h2 class="h5">My appointments</h2>@if($appointments->isEmpty())<div class="text-center text-secondary py-4"><div class="fs-2" aria-hidden="true">&#128197;</div><p class="mb-2">You do not have any appointments yet.</p>@if($devices->isNotEmpty())<a class="btn btn-sm btn-outline-primary" href="#appointment-form">Request an appointment</a>@else<a class="btn btn-sm btn-outline-primary" href="#customer-device-registration">Add a device first</a>@endif</div>@else<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Device</th><th>Preferred</th><th>Confirmed</th><th>Concern</th><th>Status</th><th></th></tr></thead><tbody>
                    @foreach($appointments as $a)<tr><td>{{ $a->device->device_type }} · {{ $a->device->brand }} {{ $a->device->model }}</td><td class="tabular-nums">{{ $a->preferred_date->format('M d, Y') }}<br>{{ substr($a->preferred_start_time,0,5) }}–{{ substr($a->preferred_end_time,0,5) }}</td><td class="tabular-nums">{{ $a->confirmed_date?->format('M d, Y') }}<br>@if($a->confirmed_start_time&&$a->confirmed_end_time){{ substr($a->confirmed_start_time,0,5) }}–{{ substr($a->confirmed_end_time,0,5) }}@endif</td><td>{{ $a->concern }}</td><td><x-status-badge :status="$a->status" /></td><td>@if($a->status==='Pending'&&!$a->repairRecord)<form method="post" action="{{ route('repair.appointments.cancel',$a) }}" onsubmit="return confirm('Cancel this appointment request?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Cancel</button></form>@endif</td></tr>@endforeach
                    </tbody></table></div>@endif</div>
            </section>
            <section class="tab-pane fade @if($activeTab==='history') show active @endif" id="history-pane" role="tabpanel" aria-labelledby="history-tab" tabindex="0">
                <div class="card card-body"><h2 class="h5">Repair history</h2>@if($repairs->isEmpty())<div class="text-center text-secondary py-4"><div class="fs-2" aria-hidden="true">&#128736;</div><p class="mb-0">Your repair records will appear here after service begins.</p></div>@else<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Device</th><th>Technician</th><th>Diagnosis / parts</th><th>Cost</th><th>Status</th><th>Completed</th></tr></thead><tbody>@foreach($repairs as $repair)<tr><td>{{ $repair->device->device_type }} · {{ $repair->device->brand }} {{ $repair->device->model }}</td><td>{{ $repair->activeAssignments->map(fn($a)=>$a->technician?->name)->filter()->implode(', ') ?: 'Pending assignment' }}</td><td>{{ $repair->diagnosis }}<br>{{ $repair->parts_used }}<br>{{ $repair->technician_notes }}</td><td class="font-monospace">@if($repair->cost_confirmed_at)PHP {{ number_format((float)$repair->final_cost,2) }} <span class="badge text-bg-success">Confirmed</span>@else PHP {{ number_format((float)$repair->cost_estimate,2) }} <span class="text-secondary">(Est.)</span>@endif</td><td><x-status-badge :status="$repair->repair_status" /></td><td>{{ $repair->date_completed?->format('M d, Y') }}</td></tr>@endforeach</tbody></table></div>@endif</div>
            </section>
        </div>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 my-3 clerk-stats">
            @foreach(['Customers'=>$stats['customers'],'Pending requests'=>$stats['pending'],'Today’s appointments'=>$stats['today'],'Active repairs'=>$stats['repairs'],'Completed repairs'=>$stats['completed_repairs']] as $label=>$count)
                <div class="col"><div class="card card-body h-100 clerk-stat-card"><span>{{ $label }}</span><strong class="fs-3">{{ $count }}</strong></div></div>
            @endforeach
        </div>
        @php($activeRepairBreakdown=$stats['repair_breakdown']->except('Completed'))
        <section class="card card-body mb-4 clerk-pipeline"><div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><div><h2 class="h6 mb-1">Repairs in progress</h2><p class="small text-secondary mb-0">A quick look at the current workflow.</p></div><span class="badge text-bg-light border">{{ $stats['repairs'] }} active</span></div><div class="d-flex flex-wrap gap-2">@forelse($activeRepairBreakdown as $stage=>$total)<span class="clerk-stage-chip"><span>{{ $stage }}</span><strong>{{ $total }}</strong></span>@empty<span class="small text-secondary">No active repairs right now.</span>@endforelse</div></section>
    @endif
</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script>window.addEventListener('pageshow',event=>{if(event.persisted)fetch('/repair/session-check',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{if(!response.ok)window.location.replace('/login')}).catch(()=>window.location.replace('/login'))});</script>
@if(!$canManageRepairs)<script>
document.querySelectorAll('#customerTabs [data-bs-toggle="tab"]').forEach(button=>button.addEventListener('shown.bs.tab',event=>{const url=new URL(window.location.href);if(event.target.dataset.bsTarget==='#appointments-pane')url.searchParams.set('tab','appointments');else url.searchParams.delete('tab');window.history.replaceState({},'',url);}));
const appointmentForm=document.getElementById('customerAppointmentForm');
const startTime=document.getElementById('preferred_start_time');
const endTime=document.getElementById('preferred_end_time');
function validateAppointmentTime(){if(!startTime||!endTime)return;endTime.setCustomValidity(endTime.value&&startTime.value&&endTime.value<=startTime.value?'The end time must be after the start time.':'');}
startTime?.addEventListener('input',validateAppointmentTime);endTime?.addEventListener('input',validateAppointmentTime);appointmentForm?.addEventListener('submit',validateAppointmentTime);
</script>@endif
</body></html>
