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
            <div class="clerk-welcome-actions"><a class="btn btn-light" href="#customer-directory">Find a customer</a><a class="btn btn-outline-light" href="#create-appointment-card" data-bs-toggle="collapse" data-bs-target="#create-appointment-content" aria-expanded="false" aria-controls="create-appointment-content">Start an appointment</a><a class="btn btn-outline-light" href="#walk-in-customer" data-bs-toggle="collapse" data-bs-target="#walk-in-customer-content" aria-expanded="false" aria-controls="walk-in-customer-content">Welcome a new customer</a></div>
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
    @if($canManageRepairs)
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 my-3 clerk-stats">
            @foreach(['Customers'=>$stats['customers'],'Pending requests'=>$stats['pending'],'Today’s appointments'=>$stats['today'],'Active repairs'=>$stats['repairs'],'Completed repairs'=>$stats['completed_repairs']] as $label=>$count)
                <div class="col"><div class="card card-body h-100 clerk-stat-card"><span>{{ $label }}</span><strong class="fs-3">{{ $count }}</strong></div></div>
            @endforeach
        </div>
        @php($activeRepairBreakdown=$stats['repair_breakdown']->except('Completed'))
        <section class="card card-body mb-4 clerk-pipeline"><div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><div><h2 class="h6 mb-1">Repairs in progress</h2><p class="small text-secondary mb-0">A quick look at the current workflow.</p></div><span class="badge text-bg-light border">{{ $stats['repairs'] }} active</span></div><div class="d-flex flex-wrap gap-2">@forelse($activeRepairBreakdown as $stage=>$total)<span class="clerk-stage-chip"><span>{{ $stage }}</span><strong>{{ $total }}</strong></span>@empty<span class="small text-secondary">No active repairs right now.</span>@endforelse</div></section>
        <section class="card card-body mb-4 clerk-customer-directory" id="customer-directory">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3"><div><span class="clerk-section-kicker">CUSTOMER CARE</span><h2 class="h4 mb-1">Find a customer</h2><p class="text-secondary mb-0">Pick up where they left off. Search by name, phone, or email.</p></div><span class="badge rounded-pill text-bg-light border">{{ $customers->total() }} {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }}</span></div>
            <form method="get" action="/repair" class="input-group mb-3 clerk-search-form"><span class="input-group-text" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4 4"></path></svg></span><input class="form-control" name="search" value="{{ request('search') }}" aria-label="Search customers" placeholder="Name, phone, or email"><button class="btn btn-primary">Search</button>@if(request('search'))<a class="btn btn-outline-secondary" href="/repair#customer-directory">Clear</a>@endif</form>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Customer</th><th>Email</th><th>Contact</th><th>Update information</th></tr></thead><tbody>
            @forelse($customers as $c)<tr><td><div class="d-flex align-items-center gap-2"><span class="clerk-customer-avatar" aria-hidden="true">{{ strtoupper(substr($c->first_name,0,1).substr($c->last_name,0,1)) }}</span><strong>{{ $c->first_name }} {{ $c->last_name }}</strong></div></td><td><a class="clerk-contact-link" href="mailto:{{ $c->user->email }}">{{ $c->user->email }}</a></td><td>@if($c->contact_number)<a class="clerk-contact-link" href="tel:{{ preg_replace('/\D+/', '', $c->contact_number) }}">{{ $c->contact_number }}</a>@else<span class="text-secondary">Not added</span>@endif</td><td><details class="clerk-edit-details"><summary class="btn btn-sm btn-outline-secondary">Edit details</summary><form method="post" action="/repair/customers/{{ $c->customer_id }}" class="row g-1 mt-2">@csrf @method('PATCH')
                @foreach(['first_name'=>'First name','last_name'=>'Last name','contact_number'=>'Contact','address'=>'Address'] as $field=>$label)<div class="col-md-4"><input class="form-control form-control-sm" name="{{ $field }}" placeholder="{{ $label }}" value="{{ $c->$field }}" {{ in_array($field,['first_name','last_name'])?'required':'' }}></div>@endforeach
                <div class="col-12"><button class="btn btn-sm btn-primary">Save customer details</button></div></form></details>@can('hard-delete-records')<button type="button" class="btn btn-sm btn-outline-danger mt-2" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'customer','id'=>$c->customer_id]) }}" data-title="Delete customer?" data-message="This also deletes the customer's devices, appointments, and repair records.">Delete customer</button>@endcan</td></tr>@empty<tr><td colspan="4" class="py-4 text-center">@if(request('search'))No customers match "{{ request('search') }}". <a href="/repair#customer-directory">Clear search</a>@elseNo customers found yet. Register your first customer below.@endif</td></tr>@endforelse
            </tbody></table></div>
        </section><div class="mb-3">{{ $customers->links() }}</div>
        @php($walkInFormHasErrors=$errors->hasAny(['first_name','last_name','email','contact_number','address']))
        <section class="card card-body mb-4 clerk-walkin-card" id="walk-in-customer"><div class="d-flex flex-wrap align-items-start justify-content-between gap-2"><div><span class="clerk-section-kicker">FIRST VISIT?</span><h2 class="h5 mb-1">Welcome a new customer</h2><p class="text-secondary mb-0">Create their profile so their device and repair updates stay together.</p></div><button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#walk-in-customer-content" aria-expanded="{{ $walkInFormHasErrors ? 'true' : 'false' }}" aria-controls="walk-in-customer-content" data-collapse-toggle data-expanded-label="Hide form" data-collapsed-label="Add customer">{{ $walkInFormHasErrors ? 'Hide form' : 'Add customer' }}</button></div><div class="collapse @if($walkInFormHasErrors) show @endif mt-3" id="walk-in-customer-content"><form method="post" action="/repair/customers" class="row g-2">@csrf
            @foreach(['first_name'=>'First name','last_name'=>'Last name','email'=>'Email','contact_number'=>'Phone','address'=>'Address'] as $n=>$label)<div class="col-md-4"><label class="form-label" for="walkin_{{ $n }}">{{ $label }}</label><input id="walkin_{{ $n }}" class="form-control" name="{{ $n }}" placeholder="{{ $label }}" @if($n==='email') type="email" @endif @if($n==='contact_number') type="tel" pattern="09[0-9]{9}" maxlength="11" @endif {{ in_array($n,['first_name','last_name','email','contact_number'])?'required':'' }}></div>@endforeach
            <div class="col-12"><button class="btn btn-primary">Create customer profile</button></div></form></div>
        </section>
    @else
        <section class="card card-body mb-4"><h2 class="h5">My profile</h2><form method="post" action="/repair/profile" class="row g-2">@csrf @method('PATCH')
            @foreach(['first_name'=>'First name','last_name'=>'Last name','contact_number'=>'Contact number','address'=>'Address'] as $field=>$label)<div class="col-md-4"><label class="form-label">{{ $label }}</label><input class="form-control" name="{{ $field }}" value="{{ $customer->$field }}"></div>@endforeach
            <div><button class="btn btn-primary">Save profile</button></div></form></section>
    @endif

    <div class="row g-3 align-items-stretch">
        <div class="col-12 col-xl-4">
            <section class="card card-body h-100"><h2 class="h5">Register device</h2><form method="post" action="/repair/devices">@csrf
                @if($canManageRepairs)<label class="form-label">Customer</label><select class="form-select mb-2" name="customer_id" required><option value="">Choose customer</option>@foreach($customerOptions as $c)<option value="{{ $c->customer_id }}">{{ $c->first_name }} {{ $c->last_name }} · {{ $c->user->email }}</option>@endforeach</select>@endif
                <select class="form-select mb-2" name="device_type" required><option value="">Choose device type</option><option value="Smartphone">Smartphone</option><option value="Computer">Computer</option></select><input class="form-control mb-2" name="brand" placeholder="Brand (e.g. Apple, Samsung, Dell)" required>
                <input class="form-control mb-2" name="model" placeholder="Model (e.g. iPhone 15)" required>
                <input class="form-control mb-2" name="serial_number" placeholder="Serial number / IMEI">
                <button class="btn btn-primary">Save device</button></form>
                @if($canManageRepairs)<hr class="my-3"><form method="post" action="{{ route('repair.devices.import') }}" enctype="multipart/form-data">@csrf<label class="form-label small fw-semibold" for="devices_csv">Bulk import devices (CSV)</label><div class="input-group input-group-sm"><input id="devices_csv" class="form-control" type="file" name="devices_csv" accept=".csv,text/csv" required><button class="btn btn-outline-primary" type="submit">Import CSV</button></div><div class="form-text">Columns: customer_email, first_name, last_name, contact_number, device_type, brand, model, serial_number</div></form>@endif
            </section>
            </div>@if($canManageRepairs)<div class="col-12 col-xl-4"><section class="card h-100" id="registered-smartphones-card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><h2 class="h5 mb-1">Registered devices</h2><span class="small text-secondary">{{ $registeredDevices->total() }} {{ \Illuminate\Support\Str::plural('device', $registeredDevices->total()) }}</span></div><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#registered-smartphones-content" aria-expanded="false" aria-controls="registered-smartphones-content" data-collapse-toggle data-expanded-label="Hide devices" data-collapsed-label="View devices">View devices</button></div><div class="collapse" id="registered-smartphones-content"><div class="card-body dashboard-card-scroll">@if($registeredDevices->isEmpty())<p class="text-muted">No devices registered.</p>@else<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Customer</th><th>Type</th><th>Brand</th><th>Model</th><th>Serial number</th><th></th></tr></thead><tbody>@foreach($registeredDevices as $d)<tr><td><strong>{{ $d->customer->first_name }} {{ $d->customer->last_name }}</strong></td><td>{{ $d->device_type }}</td><td>{{ $d->brand }}</td><td>{{ $d->model }}</td><td class="text-break" style="min-width:12rem">{{ $d->serial_number ?: '—' }}</td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDevice{{ $d->device_id }}" title="Edit device"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span></button>@can('hard-delete-records') <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'device','id'=>$d->device_id]) }}" data-title="Delete device?" data-message="This also deletes this device's appointments and repair records." title="Delete device"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Delete</span></button>@endcan</td></tr>@endforeach</tbody></table></div>{{ $registeredDevices->links() }}@foreach($registeredDevices as $d)<div class="modal fade" id="editDevice{{ $d->device_id }}" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="post" action="/repair/devices/{{ $d->device_id }}">@csrf @method('PATCH')<div class="modal-header"><h2 class="modal-title fs-5">Edit device</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p class="text-secondary">{{ $d->customer->first_name }} {{ $d->customer->last_name }}</p><label class="form-label">Device type</label><select class="form-select mb-2" name="device_type" required><option value="Smartphone" @selected($d->device_type==="Smartphone")>Smartphone</option><option value="Computer" @selected($d->device_type==="Computer")>Computer</option></select><label class="form-label">Brand</label><input class="form-control mb-2" name="brand" value="{{ $d->brand }}" required><label class="form-label">Model</label><input class="form-control mb-2" name="model" value="{{ $d->model }}" required><label class="form-label">Serial number</label><input class="form-control" name="serial_number" value="{{ $d->serial_number }}"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Save changes</button></div></form></div></div></div>@endforeach
                @endif
                </div></div>
            </section>
            </div>@endif
            <div class="col-12 col-xl-4">
            @php($appointmentFormHasErrors=$errors->hasAny(['customer_id','device_id','preferred_date','preferred_start_time','preferred_end_time','concern']))
            <section class="card h-100" id="create-appointment-card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><h2 class="h5 mb-1">Create appointment</h2><span class="small text-secondary">Schedule a device repair</span></div><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#create-appointment-content" aria-expanded="{{ $appointmentFormHasErrors ? 'true' : 'false' }}" aria-controls="create-appointment-content" data-collapse-toggle data-expanded-label="Hide form" data-collapsed-label="Create appointment">{{ $appointmentFormHasErrors ? 'Hide form' : 'Create appointment' }}</button></div><div class="collapse @if($appointmentFormHasErrors) show @endif" id="create-appointment-content"><div class="card-body"><form method="post" action="/repair/appointments" data-appointment-time-form data-start-field="preferred_start_time" data-end-field="preferred_end_time" data-date-field="preferred_date" data-open-time="{{ config('shop.opening_time') }}" data-close-time="{{ config('shop.closing_time') }}" data-min-duration-minutes="{{ config('shop.appointment_min_duration_minutes') }}" data-max-duration-minutes="{{ config('shop.appointment_max_duration_minutes') }}">@csrf
                @if($canManageRepairs)<label class="form-label" for="appointmentCustomer">Customer</label><select id="appointmentCustomer" class="form-select mb-2 @error('customer_id') is-invalid @enderror" name="customer_id" required><option value="">Choose customer</option>@foreach($customerOptions as $c)<option value="{{ $c->customer_id }}" @selected((string)old('customer_id')===(string)$c->customer_id)>{{ $c->first_name }} {{ $c->last_name }}</option>@endforeach</select>@error('customer_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif
                <label class="form-label" for="appointmentDevice">Device</label><select id="appointmentDevice" class="form-select mb-2 @error('device_id') is-invalid @enderror" name="device_id" required><option value="">Choose device</option>@foreach($devices as $d)<option value="{{ $d->device_id }}" data-owner="{{ $d->customer_id }}" @selected((string)old('device_id')===(string)$d->device_id)>{{ $d->device_type }} · {{ $d->brand }} {{ $d->model }} · {{ $d->customer->first_name }} {{ $d->customer->last_name }}</option>@endforeach</select>@error('device_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <label class="form-label" for="staff_preferred_date">Preferred date</label><input id="staff_preferred_date" class="form-control mb-1 @error('preferred_date') is-invalid @enderror" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date') }}" required>@error('preferred_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_date"></div>
                <div class="row g-2"><div class="col"><label class="form-label" for="staff_preferred_start">Start</label><input id="staff_preferred_start" class="form-control mb-1 @error('preferred_start_time') is-invalid @enderror" type="time" name="preferred_start_time" min="{{ config('shop.opening_time') }}" max="{{ \App\Support\AppointmentTimeRules::startLatest() }}" step="1800" value="{{ old('preferred_start_time') }}" required>@error('preferred_start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_start_time"></div></div><div class="col"><label class="form-label" for="staff_preferred_end">End</label><input id="staff_preferred_end" class="form-control mb-1 @error('preferred_end_time') is-invalid @enderror" type="time" name="preferred_end_time" min="{{ \App\Support\AppointmentTimeRules::endEarliest() }}" max="{{ config('shop.closing_time') }}" step="1800" value="{{ old('preferred_end_time') }}" required>@error('preferred_end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="invalid-feedback" data-time-error-for="preferred_end_time"></div></div></div>
                <label class="form-label" for="appointment_concern">Repair concern</label><textarea id="appointment_concern" class="form-control mb-2 @error('concern') is-invalid @enderror" name="concern" maxlength="255" placeholder="Describe the issue" required>{{ old('concern') }}</textarea>@error('concern')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<button class="btn btn-primary">Submit appointment</button></form></div></div>
            </section>
        </div>
        <div class="col-12">
            <div class="row g-3 align-items-start">
            <div class="col-md-6">
            <section class="card h-100" id="appointments-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="dashboard-section-icon dashboard-section-icon-appointments" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M8 14h3M8 17h7"></path></svg></span><div><h2 class="h5 mb-1">Appointments</h2><span class="small text-secondary">{{ $appointments->total() }} {{ \Illuminate\Support\Str::plural('appointment', $appointments->total()) }}</span></div></div>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#appointments-content" aria-expanded="{{ $errors->any() || request()->hasAny(['search','status','from','to']) ? 'true' : 'false' }}" aria-controls="appointments-content" data-collapse-toggle data-expanded-label="Hide appointments" data-collapsed-label="View appointments">{{ $errors->any() || request()->hasAny(['search','status','from','to']) ? 'Hide appointments' : 'View appointments' }}</button>
                </div>
                <div class="collapse @if($errors->any() || request()->hasAny(['search','status','from','to'])) show @endif" id="appointments-content"><div class="card-body dashboard-card-scroll">
                @if($canManageRepairs)<form method="get" action="/repair" class="row g-2 mb-3"><div class="col-md-3"><label class="form-label" for="appointment_search">Customer</label><input id="appointment_search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Customer name"></div><div class="col-md-3"><label class="form-label" for="appointment_status">Status</label><select id="appointment_status" class="form-select" name="status"><option value="">All active statuses</option>@foreach(['Pending','Confirmed','Rescheduled','Cancelled','No-show'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label" for="appointment_from">From</label><input id="appointment_from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div><div class="col-md-2"><label class="form-label" for="appointment_to">To</label><input id="appointment_to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div><div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary">Filter</button></div></form>
                    <div class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><div><h3 class="h6 mb-1">Appointment repair queue</h3><p class="small text-secondary mb-0">Active appointments stay here and are grouped by their current repair status.</p></div><span class="badge text-bg-light border">{{ $repairQueue->count() }} {{ \Illuminate\Support\Str::plural('appointment', $repairQueue->count()) }}</span></div>
                        @foreach(['Pending','Received','Diagnosing','In Repair','Ready for Pickup'] as $repairStage)
                            @php($stageAppointments = $repairQueue->filter(fn($appointment) => ($appointment->repairRecord?->repair_status ?? ($appointment->status === 'Completed' ? 'Completed' : 'Pending')) === $repairStage))
                            <section class="border rounded-3 p-3 mb-3" aria-label="{{ $repairStage }} appointments">
                                <div class="d-flex justify-content-between align-items-center mb-2"><h4 class="h6 mb-0">{{ $repairStage }}</h4><span class="badge text-bg-light border">{{ $stageAppointments->count() }}</span></div>
                                @forelse($stageAppointments as $queueAppointment)
                            <article class="border rounded-3 p-3 mb-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                    <div><strong>{{ $queueAppointment->customer->first_name }} {{ $queueAppointment->customer->last_name }}</strong><div>{{ $queueAppointment->device->brand }} {{ $queueAppointment->device->model }}</div><div class="small text-secondary">{{ $queueAppointment->confirmed_date?->format('M d, Y') ?? $queueAppointment->preferred_date->format('M d, Y') }} · {{ substr($queueAppointment->confirmed_start_time ?? $queueAppointment->preferred_start_time,0,5) }}–{{ substr($queueAppointment->confirmed_end_time ?? $queueAppointment->preferred_end_time,0,5) }}</div><div class="small mt-1">Concern: {{ $queueAppointment->concern }}</div></div>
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
                @endif<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>{{ $canManageRepairs ? 'Customer / device' : 'Device' }}</th><th>Preferred</th><th>Confirmed</th><th>Concern</th><th>Status</th>@if($canManageRepairs)<th>Actions</th>@endif</tr></thead><tbody>
            @forelse($appointments as $a)@php($scheduledDate=$a->confirmed_date??$a->preferred_date)@php($isFutureAppointment=$scheduledDate?->isAfter(today()))@php($isAppointmentFormOld=(string)old('appointment_id')===(string)$a->appointment_id)<tr><td>@if($canManageRepairs)<strong>{{ $a->customer->first_name }} {{ $a->customer->last_name }}</strong><br>@endif{{ $a->device->brand }} {{ $a->device->model }}</td>
                <td class="tabular-nums">{{ $a->preferred_date->format('M d, Y') }}<br>{{ substr($a->preferred_start_time,0,5) }}–{{ substr($a->preferred_end_time,0,5) }}</td>
                <td class="tabular-nums">{{ $a->confirmed_date?->format('M d, Y') }}<br>@if($a->confirmed_start_time&&$a->confirmed_end_time){{ substr($a->confirmed_start_time,0,5) }}–{{ substr($a->confirmed_end_time,0,5) }}@endif</td><td>{{ $a->concern }}</td><td><x-status-badge :status="$a->status" /></td>
                @if($canManageRepairs)<td><div class="dropdown"><button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-sliders me-1" aria-hidden="true"></i>Manage</button><div class="dropdown-menu dropdown-menu-end p-3" style="min-width:19rem"><form method="post" action="/repair/appointments/{{ $a->appointment_id }}" data-appointment-time-form data-start-field="confirmed_start_time" data-end-field="confirmed_end_time" data-date-field="confirmed_date" data-status-field="status" data-open-time="{{ config('shop.opening_time') }}" data-close-time="{{ config('shop.closing_time') }}" data-min-duration-minutes="{{ config('shop.appointment_min_duration_minutes') }}" data-max-duration-minutes="{{ config('shop.appointment_max_duration_minutes') }}">@csrf @method('PATCH')<input type="hidden" name="appointment_id" value="{{ $a->appointment_id }}"><label class="form-label small" for="confirmed_date_{{ $a->appointment_id }}">Confirmed date</label><input id="confirmed_date_{{ $a->appointment_id }}" class="form-control form-control-sm mb-1 @if($isAppointmentFormOld&&$errors->has('confirmed_date')) is-invalid @endif" type="date" name="confirmed_date" min="{{ today()->toDateString() }}" value="{{ $isAppointmentFormOld?old('confirmed_date',optional($a->confirmed_date)->format('Y-m-d')):optional($a->confirmed_date)->format('Y-m-d') }}">@if($isAppointmentFormOld)@error('confirmed_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<div class="invalid-feedback" data-time-error-for="confirmed_date"></div><div class="d-flex gap-1"><div class="flex-fill"><label class="visually-hidden" for="confirmed_start_{{ $a->appointment_id }}">Confirmed start time</label><input id="confirmed_start_{{ $a->appointment_id }}" aria-label="Confirmed start time" class="form-control form-control-sm @if($isAppointmentFormOld&&$errors->has('confirmed_start_time')) is-invalid @endif" type="time" name="confirmed_start_time" min="{{ config('shop.opening_time') }}" max="{{ \App\Support\AppointmentTimeRules::startLatest() }}" step="1800" value="{{ $isAppointmentFormOld?old('confirmed_start_time',$a->confirmed_start_time):$a->confirmed_start_time }}">@if($isAppointmentFormOld)@error('confirmed_start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<div class="invalid-feedback" data-time-error-for="confirmed_start_time"></div></div><div class="flex-fill"><label class="visually-hidden" for="confirmed_end_{{ $a->appointment_id }}">Confirmed end time</label><input id="confirmed_end_{{ $a->appointment_id }}" aria-label="Confirmed end time" class="form-control form-control-sm @if($isAppointmentFormOld&&$errors->has('confirmed_end_time')) is-invalid @endif" type="time" name="confirmed_end_time" min="{{ \App\Support\AppointmentTimeRules::endEarliest() }}" max="{{ config('shop.closing_time') }}" step="1800" value="{{ $isAppointmentFormOld?old('confirmed_end_time',$a->confirmed_end_time):$a->confirmed_end_time }}">@if($isAppointmentFormOld)@error('confirmed_end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<div class="invalid-feedback" data-time-error-for="confirmed_end_time"></div></div></div><select class="form-select form-select-sm my-2 @if($isAppointmentFormOld&&$errors->has('status')) is-invalid @endif" name="status">@foreach(['Confirmed','Rescheduled','Cancelled','Completed','No-show'] as $s)<option value="{{ $s }}" @selected(($isAppointmentFormOld?old('status'):$a->status)===$s) @disabled($s==='Completed'&&$isFutureAppointment)>{{ $s }}</option>@endforeach</select>@if($isAppointmentFormOld)@error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif<button class="btn btn-sm btn-outline-primary w-100">Save appointment</button></form></div></div>
                </td>@endif</tr>
            @empty<tr><td colspan="6" class="text-muted">No appointments found.</td></tr>@endforelse</tbody></table></div>{{ $appointments->links() }}</div></div></section>
            </div>
            <div class="col-md-6">
            <section class="card h-100" id="repair-records-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-3"><span class="dashboard-section-icon dashboard-section-icon-repairs" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4H6a2 2 0 0 0-2 2v14h16V6a2 2 0 0 0-2-2h-2"></path><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M8 11h8M8 15h5"></path></svg></span><div><h2 class="h5 mb-1">{{ $canManageRepairs?'Repair records':'My repair history' }}</h2><span class="small text-secondary">{{ $repairs->total() }} {{ \Illuminate\Support\Str::plural('record', $repairs->total()) }}</span></div></div>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#repair-records-content" aria-expanded="{{ $errors->any() || request()->hasAny(['search','repair_status','from','to']) ? 'true' : 'false' }}" aria-controls="repair-records-content" data-collapse-toggle data-expanded-label="Hide records" data-collapsed-label="View records">{{ $errors->any() || request()->hasAny(['search','repair_status','from','to']) ? 'Hide records' : 'View records' }}</button>
                </div>
                <div class="collapse @if($errors->any() || request()->hasAny(['search','repair_status','from','to'])) show @endif" id="repair-records-content"><div class="card-body dashboard-card-scroll">
                @if($canManageRepairs)
                    <form method="get" action="/repair" class="row g-2 mb-4 p-3 bg-light rounded-3">
                        <div class="col-sm-6 col-lg-4"><label class="form-label" for="repair_search">Customer</label><input id="repair_search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Customer name"></div>
                        <div class="col-sm-6 col-lg-3"><label class="form-label" for="repair_status">Repair status</label><select id="repair_status" class="form-select" name="repair_status"><option value="">All statuses</option>@foreach(\App\Enums\RepairStatus::values() as $s)<option value="{{ $s }}" @selected(request('repair_status')===$s)>{{ $s }}</option>@endforeach</select></div>
                        <div class="col-sm-6 col-lg-2"><label class="form-label" for="repair_from">From</label><input id="repair_from" class="form-control" type="date" name="from" value="{{ request('from') }}"></div>
                        <div class="col-sm-6 col-lg-2"><label class="form-label" for="repair_to">To</label><input id="repair_to" class="form-control" type="date" name="to" value="{{ request('to') }}"></div>
                        <div class="col-12 col-lg-1 d-grid align-items-end"><button class="btn btn-outline-primary">Go</button></div>
                    </form>
                @endif
                @forelse($repairs as $repair)
                    <article class="border rounded-3 p-3 p-md-4 mb-3 shadow-sm">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3 mb-4">
                            <div><div class="small text-secondary text-uppercase fw-semibold mb-1">{{ $canManageRepairs ? 'Customer / device' : 'Device' }}</div><h3 class="h5 mb-1">{{ $repair->device->brand }} {{ $repair->device->model }}</h3>@if($canManageRepairs)<p class="text-secondary mb-0">{{ $repair->device->customer->first_name }} {{ $repair->device->customer->last_name }}</p>@endif</div>
                            <div class="d-flex align-items-center gap-2 flex-wrap"><x-status-badge :status="$repair->repair_status" />@can('hard-delete-records')<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'repair','id'=>$repair->repair_id]) }}" data-title="Delete repair record?" data-message="This permanently deletes this repair record.">Delete</button>@endcan</div>
                        </div>
                        @if($canManageRepairs)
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
                        @else
                            <div class="row g-3">
                                <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Diagnosis</div><p class="mb-0">{{ $repair->diagnosis ?: 'Not provided' }}</p></div>
                                <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Parts used</div><p class="mb-0">{{ $repair->parts_used ?: 'Not provided' }}</p></div>
                                <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Technician notes</div><p class="mb-0">{{ $repair->technician_notes ?: 'No notes yet' }}</p></div>
                                <div class="col-sm-4">
                                    <div class="small text-secondary fw-semibold mb-1">Assigned technician</div>
                                    <p class="mb-0">
                                        @if($repair->activeAssignments->isNotEmpty())
                                            {{ $repair->activeAssignments->map(fn ($a) => $a->technician?->name)->filter()->implode(', ') }}
                                        @else
                                            Pending assignment
                                        @endif
                                    </p>
                                </div>
                                <div class="col-sm-4">
                                    <div class="small text-secondary fw-semibold mb-1">Repair cost</div>
                                    <p class="mb-0 font-monospace">
                                        @if($repair->cost_confirmed_at)
                                            PHP {{ number_format((float) $repair->final_cost, 2) }} <span class="badge text-bg-success ms-1">Confirmed</span>
                                        @else
                                            PHP {{ number_format((float) $repair->cost_estimate, 2) }} <span class="text-secondary">(Estimate)</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="col-sm-4"><div class="small text-secondary fw-semibold mb-1">Completed</div><p class="mb-0">{{ $repair->date_completed?->format('M d, Y') ?: 'In progress' }}</p></div>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="text-center text-secondary border rounded-3 py-5"><div class="fs-2 mb-2" aria-hidden="true">&#128736;</div><p class="mb-0">No repair records yet.</p></div>
                @endforelse
                <div class="mt-3">{{ $repairs->links() }}</div>
                </div></div>
            </section>
            </div>
            @if($canManageRepairs)
            <div class="col-12">
                <section class="card" id="completed-appointments-card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div><h2 class="h5 mb-1">Completed</h2><span class="small text-secondary">{{ $completedQueue->count() }} {{ \Illuminate\Support\Str::plural('appointment', $completedQueue->count()) }}</span></div>
                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#completed-appointments-content" aria-expanded="false" aria-controls="completed-appointments-content" data-collapse-toggle data-expanded-label="Hide completed" data-collapsed-label="View completed">View completed</button>
                    </div>
                    <div class="collapse" id="completed-appointments-content"><div class="card-body dashboard-card-scroll">
                        @forelse($completedQueue as $completedAppointment)
                            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-start justify-content-between gap-2">
                                <div><strong>{{ $completedAppointment->customer->first_name }} {{ $completedAppointment->customer->last_name }}</strong><div>{{ $completedAppointment->device->brand }} {{ $completedAppointment->device->model }}</div><div class="small text-secondary">{{ $completedAppointment->confirmed_date?->format('M d, Y') ?? $completedAppointment->preferred_date->format('M d, Y') }} &middot; {{ substr($completedAppointment->confirmed_start_time ?? $completedAppointment->preferred_start_time,0,5) }}&ndash;{{ substr($completedAppointment->confirmed_end_time ?? $completedAppointment->preferred_end_time,0,5) }}</div><div class="small mt-1">Concern: {{ $completedAppointment->concern }}</div></div>
                                <div class="d-flex flex-wrap gap-2"><span class="small text-secondary">Appointment:</span><x-status-badge :status="$completedAppointment->status" /><span class="small text-secondary">Repair:</span><x-status-badge :status="$completedAppointment->repairRecord?->repair_status ?? 'Completed'" /></div>
                            </article>
                        @empty
                            <p class="small text-secondary mb-0">No completed appointments yet.</p>
                        @endforelse
                    </div></div>
                </section>
            </div>
            @endif
            </div>
        </div>
    </div>
    @endif
</main>
</div>
</div>
@if($canManageRepairs)<script>
const customerSelect=document.getElementById('appointmentCustomer'), deviceSelect=document.getElementById('appointmentDevice');
function filterDevices(){if(!customerSelect||!deviceSelect)return;for(const option of deviceSelect.options){if(!option.value)continue;option.hidden=option.dataset.owner!==customerSelect.value;}if(deviceSelect.selectedOptions[0]?.hidden)deviceSelect.value='';}
customerSelect?.addEventListener('change',filterDevices);filterDevices();
</script>@endif
<div class="modal fade" id="deleteRecordModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><form method="post" id="deleteRecordForm">@csrf @method('DELETE')<div class="modal-header"><h2 class="modal-title fs-5" id="deleteRecordTitle">Confirm deletion</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="deleteRecordMessage"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete permanently</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script>document.getElementById('deleteRecordModal')?.addEventListener('show.bs.modal',event=>{const b=event.relatedTarget;document.getElementById('deleteRecordForm').action=b.dataset.action;document.getElementById('deleteRecordTitle').textContent=b.dataset.title;document.getElementById('deleteRecordMessage').textContent=b.dataset.message;});document.querySelectorAll('[data-collapse-toggle]').forEach(button=>{const panel=document.querySelector(button.getAttribute('data-bs-target'));panel?.addEventListener('shown.bs.collapse',()=>button.textContent=button.dataset.expandedLabel);panel?.addEventListener('hidden.bs.collapse',()=>button.textContent=button.dataset.collapsedLabel);});window.addEventListener('pageshow',event=>{if(event.persisted)fetch('/repair/session-check',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{if(!response.ok)window.location.replace('/login')}).catch(()=>window.location.replace('/login'))});</script>
@if(!$canManageRepairs)<script>
document.querySelectorAll('#customerTabs [data-bs-toggle="tab"]').forEach(button=>button.addEventListener('shown.bs.tab',event=>{const url=new URL(window.location.href);if(event.target.dataset.bsTarget==='#appointments-pane')url.searchParams.set('tab','appointments');else url.searchParams.delete('tab');window.history.replaceState({},'',url);}));
const appointmentForm=document.getElementById('customerAppointmentForm');
const startTime=document.getElementById('preferred_start_time');
const endTime=document.getElementById('preferred_end_time');
function validateAppointmentTime(){if(!startTime||!endTime)return;endTime.setCustomValidity(endTime.value&&startTime.value&&endTime.value<=startTime.value?'The end time must be after the start time.':'');}
startTime?.addEventListener('input',validateAppointmentTime);endTime?.addEventListener('input',validateAppointmentTime);appointmentForm?.addEventListener('submit',validateAppointmentTime);
</script>@endif
</body></html>
