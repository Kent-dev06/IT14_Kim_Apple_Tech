<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Customers | Kim Apple Tech</title>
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
        <div class="small text-primary fw-bold text-uppercase">Customer Care</div>
        <h1 class="h2 mt-1">Customers</h1>
        <p class="text-secondary mb-0">Register walk-in customers, search profiles, and update contact details.</p>
    </div>

    @php($walkInFormHasErrors=$errors->hasAny(['first_name','last_name','email','contact_number','address']))
    <section class="card card-body mb-4 clerk-walkin-card" id="walk-in-customer">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
            <div>
                <span class="clerk-section-kicker">FIRST VISIT?</span>
                <h2 class="h5 mb-1">Welcome a new customer</h2>
                <p class="text-secondary mb-0">Create their profile so their device and repair updates stay together.</p>
            </div>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#walk-in-customer-content" aria-expanded="{{ $walkInFormHasErrors ? 'true' : 'false' }}" aria-controls="walk-in-customer-content" data-collapse-toggle data-expanded-label="Hide form" data-collapsed-label="Add customer">{{ $walkInFormHasErrors ? 'Hide form' : 'Add customer' }}</button>
        </div>
        <div class="collapse @if($walkInFormHasErrors) show @endif mt-3" id="walk-in-customer-content">
            <form method="post" action="/repair/customers" class="row g-2">@csrf
                @foreach(['first_name'=>'First name','last_name'=>'Last name','email'=>'Email','contact_number'=>'Phone','address'=>'Address'] as $n=>$label)
                    <div class="col-md-4">
                        <label class="form-label" for="walkin_{{ $n }}">{{ $label }}</label>
                        <input id="walkin_{{ $n }}" class="form-control" name="{{ $n }}" placeholder="{{ $label }}" @if($n==='email') type="email" @endif @if($n==='contact_number') type="tel" pattern="09[0-9]{9}" maxlength="11" @endif {{ in_array($n,['first_name','last_name','email','contact_number'])?'required':'' }}>
                    </div>
                @endforeach
                <div class="col-12"><button class="btn btn-primary">Create customer profile</button></div>
            </form>
        </div>
    </section>

    <section class="card card-body mb-4 clerk-customer-directory" id="customer-directory">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <span class="clerk-section-kicker">DIRECTORY</span>
                <h2 class="h4 mb-1">Find a customer</h2>
                <p class="text-secondary mb-0">Pick up where they left off. Search by name, phone, or email.</p>
            </div>
            <span class="badge rounded-pill text-bg-light border">{{ $customers->total() }} {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }}</span>
        </div>
        <form method="get" action="{{ route('repair.customers.index') }}" class="input-group mb-3 clerk-search-form">
            <span class="input-group-text" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="m16 16 4 4"></path></svg></span>
            <input class="form-control" name="search" value="{{ request('search') }}" aria-label="Search customers" placeholder="Name, phone, or email">
            <button class="btn btn-primary">Search</button>
            @if(request('search'))<a class="btn btn-outline-secondary" href="{{ route('repair.customers.index') }}">Clear</a>@endif
        </form>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead><tr><th>Customer</th><th>Email</th><th>Contact</th><th>Update information</th></tr></thead>
                <tbody>
                @forelse($customers as $c)
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><span class="clerk-customer-avatar" aria-hidden="true">{{ strtoupper(substr($c->first_name,0,1).substr($c->last_name,0,1)) }}</span><strong>{{ $c->first_name }} {{ $c->last_name }}</strong></div></td>
                        <td><a class="clerk-contact-link" href="mailto:{{ $c->user->email }}">{{ $c->user->email }}</a></td>
                        <td>@if($c->contact_number)<a class="clerk-contact-link" href="tel:{{ preg_replace('/\D+/', '', $c->contact_number) }}">{{ $c->contact_number }}</a>@else<span class="text-secondary">Not added</span>@endif</td>
                        <td>
                            <details class="clerk-edit-details">
                                <summary class="btn btn-sm btn-outline-secondary">Edit details</summary>
                                <form method="post" action="/repair/customers/{{ $c->customer_id }}" class="row g-1 mt-2">@csrf @method('PATCH')
                                    @foreach(['first_name'=>'First name','last_name'=>'Last name','contact_number'=>'Contact','address'=>'Address'] as $field=>$label)
                                        <div class="col-md-4"><input class="form-control form-control-sm" name="{{ $field }}" placeholder="{{ $label }}" value="{{ $c->$field }}" {{ in_array($field,['first_name','last_name'])?'required':'' }}></div>
                                    @endforeach
                                    <div class="col-12"><button class="btn btn-sm btn-primary">Save customer details</button></div>
                                </form>
                            </details>
                            @can('hard-delete-records')
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'customer','id'=>$c->customer_id]) }}" data-title="Delete customer?" data-message="This also deletes the customer's devices, appointments, and repair records.">Delete customer</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center">@if(request('search'))No customers match "{{ request('search') }}". <a href="{{ route('repair.customers.index') }}">Clear search</a>@elseNo customers found yet. Register your first customer above.@endif</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="mb-3">{{ $customers->links() }}</div>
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
