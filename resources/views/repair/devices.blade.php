<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Devices | Kim Apple Tech</title>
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

    <div class="mb-4">
        <div class="small text-primary fw-bold text-uppercase">Device Registry</div>
        <h1 class="h2 mt-1">Devices</h1>
        <p class="text-secondary mb-0">Register customer devices individually, import batches via CSV, and manage registered hardware.</p>
    </div>

    <div class="row g-3 align-items-start">
        <div class="col-12 col-lg-5">
            <section class="card card-body">
                <h2 class="h5">Register device</h2>
                <form method="post" action="/repair/devices">@csrf
                    <label class="form-label">Customer</label>
                    <select class="form-select mb-2" name="customer_id" required>
                        <option value="">Choose customer</option>
                        @foreach($customerOptions as $c)
                            <option value="{{ $c->customer_id }}">{{ $c->first_name }} {{ $c->last_name }} · {{ $c->user->email }}</option>
                        @endforeach
                    </select>
                    <select class="form-select mb-2" name="device_type" required>
                        <option value="">Choose device type</option>
                        <option value="Smartphone">Smartphone</option>
                        <option value="Computer">Computer</option>
                    </select>
                    <input class="form-control mb-2" name="brand" placeholder="Brand (e.g. Apple, Samsung, Dell)" required>
                    <input class="form-control mb-2" name="model" placeholder="Model (e.g. iPhone 15)" required>
                    <input class="form-control mb-2" name="serial_number" placeholder="Serial number / IMEI">
                    <button class="btn btn-primary">Save device</button>
                </form>

                <hr class="my-3">
                <form method="post" action="{{ route('repair.devices.import') }}" enctype="multipart/form-data">@csrf
                    <label class="form-label small fw-semibold" for="devices_csv">Bulk import devices (CSV)</label>
                    <div class="input-group input-group-sm">
                        <input id="devices_csv" class="form-control" type="file" name="devices_csv" accept=".csv,text/csv" required>
                        <button class="btn btn-outline-primary" type="submit">Import CSV</button>
                    </div>
                    <div class="form-text">Columns: customer_email, first_name, last_name, contact_number, device_type, brand, model, serial_number</div>
                </form>
            </section>
        </div>

        <div class="col-12 col-lg-7">
            <section class="card" id="registered-smartphones-card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="h5 mb-1">Registered devices</h2>
                        <span class="small text-secondary">{{ $registeredDevices->total() }} {{ \Illuminate\Support\Str::plural('device', $registeredDevices->total()) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    @if($registeredDevices->isEmpty())
                        <p class="text-muted mb-0">No devices registered.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Customer</th><th>Type</th><th>Brand</th><th>Model</th><th>Serial number</th><th></th></tr></thead>
                                <tbody>
                                @foreach($registeredDevices as $d)
                                    <tr>
                                        <td><strong>{{ $d->customer->first_name }} {{ $d->customer->last_name }}</strong></td>
                                        <td>{{ $d->device_type }}</td>
                                        <td>{{ $d->brand }}</td>
                                        <td>{{ $d->model }}</td>
                                        <td class="text-break" style="min-width:10rem">{{ $d->serial_number ?: '—' }}</td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDevice{{ $d->device_id }}" title="Edit device"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden">Edit</span></button>
                                            @can('hard-delete-records')
                                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRecordModal" data-action="{{ route('repair.admin.records.destroy',['type'=>'device','id'=>$d->device_id]) }}" data-title="Delete device?" data-message="This also deletes this device's appointments and repair records." title="Delete device"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Delete</span></button>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{ $registeredDevices->links() }}
                        @foreach($registeredDevices as $d)
                            <div class="modal fade" id="editDevice{{ $d->device_id }}" tabindex="-1">
                                <div class="modal-dialog"><div class="modal-content">
                                    <form method="post" action="/repair/devices/{{ $d->device_id }}">@csrf @method('PATCH')
                                        <div class="modal-header"><h2 class="modal-title fs-5">Edit device</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <p class="text-secondary">{{ $d->customer->first_name }} {{ $d->customer->last_name }}</p>
                                            <label class="form-label">Device type</label>
                                            <select class="form-select mb-2" name="device_type" required>
                                                <option value="Smartphone" @selected($d->device_type==="Smartphone")>Smartphone</option>
                                                <option value="Computer" @selected($d->device_type==="Computer")>Computer</option>
                                            </select>
                                            <label class="form-label">Brand</label><input class="form-control mb-2" name="brand" value="{{ $d->brand }}" required>
                                            <label class="form-label">Model</label><input class="form-control mb-2" name="model" value="{{ $d->model }}" required>
                                            <label class="form-label">Serial number</label><input class="form-control" name="serial_number" value="{{ $d->serial_number }}">
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary">Save changes</button></div>
                                    </form>
                                </div></div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </section>
        </div>
    </div>
</main>
</div>
</div>
<div class="modal fade" id="deleteRecordModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content"><form method="post" id="deleteRecordForm">@csrf @method('DELETE')<div class="modal-header"><h2 class="modal-title fs-5" id="deleteRecordTitle">Confirm deletion</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="deleteRecordMessage"></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete permanently</button></div></form></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('deleteRecordModal')?.addEventListener('show.bs.modal',event=>{const b=event.relatedTarget;document.getElementById('deleteRecordForm').action=b.dataset.action;document.getElementById('deleteRecordTitle').textContent=b.dataset.title;document.getElementById('deleteRecordMessage').textContent=b.dataset.message;});
window.addEventListener('pageshow',event=>{if(event.persisted)fetch('/repair/session-check',{headers:{Accept:'application/json'},cache:'no-store'}).then(response=>{if(!response.ok)window.location.replace('/login')}).catch(()=>window.location.replace('/login'))});
</script>
</body>
</html>
