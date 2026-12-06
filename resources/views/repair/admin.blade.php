<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin controls | Kim Apple Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/repair-ui.css') }}" rel="stylesheet">
    @vite('resources/js/app.js')
</head>
<body class="repair-app">
<div class="repair-shell">
@include('repair.partials.navbar',['subtitle'=>'Admin'])
<div class="repair-workspace">
@include('repair.partials.topbar',['showClock'=>false])
<main class="container py-4">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="mb-4"><div class="small text-primary fw-bold text-uppercase">Administration</div><h1 class="h2 mt-1">Accounts &amp; activity</h1><p class="text-secondary mb-0">Manage clerk, technician, and admin access and review recent system activity.</p></div>

    <section class="card card-body mb-4"><h2 class="h5">Create an account</h2><form method="post" action="/repair/admin/accounts" class="row g-3">@csrf
        <div class="col-md-3"><label class="form-label" for="account_name">Full name</label><input class="form-control" id="account_name" name="name" value="{{ old('name') }}" required></div>
        <div class="col-md-3"><label class="form-label" for="account_email">Email</label><input class="form-control" id="account_email" type="email" name="email" value="{{ old('email') }}" required></div>
        <div class="col-md-2"><label class="form-label" for="account_role">Role</label><select class="form-select" id="account_role" name="role" required><option value="clerk" @selected(old('role')==='clerk')>Clerk</option><option value="technician" @selected(old('role')==='technician')>Technician</option><option value="admin" @selected(old('role')==='admin')>Admin</option></select></div>
        <div class="col-md-4" id="specialtyFieldWrap" @if(old('role')!=='technician') hidden @endif>
            <label class="form-label" for="account_specialty">Technician specialty</label>
            <select class="form-select" id="account_specialty" name="specialty">
                <option value="">Choose specialty</option>
                @foreach($specialties as $value => $label)
                    <option value="{{ $value }}" @selected(old('specialty')===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><label class="form-label" for="account_password">Password</label><input class="form-control" id="account_password" type="password" name="password" minlength="8" required></div>
        <div class="col-md-3"><label class="form-label" for="account_password_confirmation">Confirm password</label><input class="form-control" id="account_password_confirmation" type="password" name="password_confirmation" minlength="8" required></div>
        <div class="col-12"><button class="btn btn-primary">Create account</button></div>
    </form></section>

    <section class="card card-body mb-4"><h2 class="h5">Staff, technician, and admin accounts</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Specialty / Load</th><th>Access</th><th class="text-end">Actions</th></tr></thead><tbody>
        @forelse($accounts as $account)<tr><td><strong>{{ $account->name }}</strong></td><td>{{ $account->email }}</td><td><span class="badge {{ $account->role==='admin'?'text-bg-primary':($account->role==='technician'?'text-bg-secondary':'text-bg-info') }}">{{ ucfirst($account->role) }}</span></td><td>@if($account->role==='technician'){{ $account->specialtyLabel() }} <span class="badge text-bg-light border font-monospace ms-1">{{ $account->active_repair_assignments_count }} active</span>@else<span class="text-secondary">&mdash;</span>@endif</td><td><span class="badge {{ $account->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $account->is_active?'Active':'Inactive' }}</span></td><td class="d-flex flex-wrap gap-2"><form method="post" action="/repair/admin/accounts/{{ $account->user_id }}/toggle">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-{{ $account->is_active?'warning':'success' }}" title="{{ $account->is_active?'Deactivate':'Activate' }}"><i class="bi bi-{{ $account->is_active?'pause-circle':'play-circle' }}" aria-hidden="true"></i><span class="visually-hidden">{{ $account->is_active?'Deactivate':'Activate' }}</span></button></form><form method="post" action="{{ route('repair.admin.records.destroy',['type'=>'user','id'=>$account->user_id]) }}" onsubmit="return confirm('Permanently delete this account?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Delete</span></button></form></td></tr>@empty<tr><td colspan="6" class="text-center text-secondary py-4">No staff or admin accounts yet.</td></tr>@endforelse
    </tbody></table></div>{{ $accounts->links() }}</section>

    <section class="card card-body"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h5 mb-1">Recent activity</h2><p class="small text-secondary mb-0">Latest account and record actions.</p></div><span class="badge text-bg-light border text-dark">{{ $activityLogs->total() }} {{ \Illuminate\Support\Str::plural('entry', $activityLogs->total()) }}</span></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th></tr></thead><tbody>
        @forelse($activityLogs as $entry)<tr><td class="tabular-nums">{{ $entry->created_at->format('M d, Y H:i') }}</td><td>{{ $entry->user?->name ?? 'Deleted account' }}</td><td>{{ $entry->action }}</td><td>{{ $entry->model }}</td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-4">No activity has been recorded yet.</td></tr>@endforelse
    </tbody></table></div>{{ $activityLogs->links() }}</section>
</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const roleSelect = document.getElementById('account_role');
const specialtyWrap = document.getElementById('specialtyFieldWrap');
const specialtySelect = document.getElementById('account_specialty');
function syncSpecialtyField() {
    if (!roleSelect || !specialtyWrap || !specialtySelect) return;
    const isTech = roleSelect.value === 'technician';
    specialtyWrap.hidden = !isTech;
    specialtySelect.required = isTech;
}
roleSelect?.addEventListener('change', syncSpecialtyField);
syncSpecialtyField();
window.addEventListener('pageshow', event => { if (event.persisted) fetch('/repair/session-check', { headers: { Accept: 'application/json' }, cache: 'no-store' }).then(response => { if (!response.ok) window.location.replace('/login'); }).catch(() => window.location.replace('/login')); });
</script>
</body>
</html>
