<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/kim-apple-tech-logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Technician workbench | Kim Apple Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/repair-ui.css') }}" rel="stylesheet">
    @vite('resources/js/app.js')
</head>
<body class="repair-app">
<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('repair.technician.index') }}">
            <img class="site-brand-logo" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
            <span>Kim Apple Tech <span class="opacity-75">&middot; Technician</span></span>
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
            <span class="badge rounded-pill text-bg-light text-primary fw-semibold">{{ $technician->specialtyLabel() }}</span>
            <x-notification-bell />
            <form method="post" action="/logout">@csrf<button class="btn btn-outline-light btn-sm">Sign out &middot; {{ $technician->name }}</button></form>
        </div>
    </div>
</nav>

<main class="container py-4">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <span class="small text-primary fw-bold text-uppercase">Technician workbench</span>
            <h1 class="h3 mt-1 mb-1">Assigned repair tickets</h1>
            <p class="text-secondary mb-0">Inspect assigned devices, log diagnosis and parts used, and advance active repair progress.</p>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        @foreach([
            'Active tickets' => $stats['active'],
            'Awaiting approval / parts' => $stats['awaiting'],
            'Ready for pickup' => $stats['ready'],
            'Completed repairs' => $stats['completed'],
        ] as $label => $count)
            <div class="col">
                <div class="card card-body h-100">
                    <span class="text-secondary small">{{ $label }}</span>
                    <strong class="fs-3 font-monospace">{{ $count }}</strong>
                </div>
            </div>
        @endforeach
    </div>

    <form method="get" action="{{ route('repair.technician.index') }}" class="card card-body mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="tech_search">Search tickets</label>
                <input id="tech_search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Customer name, device brand, model, or serial">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tech_status">Repair stage</label>
                <select id="tech_status" class="form-select" name="status">
                    <option value="">All active tickets</option>
                    @foreach(\App\Enums\RepairStatus::cases() as $case)
                        @if($case !== \App\Enums\RepairStatus::Completed)
                            <option value="{{ $case->value }}" @selected(request('status') === $case->value)>{{ $case->value }}</option>
                        @endif
                    @endforeach
                    <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a class="btn btn-outline-secondary" href="{{ route('repair.technician.index') }}">Clear</a>
                @endif
            </div>
        </div>
    </form>

    @forelse($tickets as $ticket)
        @php
            $currentCase = \App\Enums\RepairStatus::tryFrom($ticket->repair_status);
            $validTransitions = collect(\App\Enums\RepairStatus::technicianEditableCases())
                ->filter(fn (\App\Enums\RepairStatus $candidate) => $currentCase?->canTransitionTo($candidate, 'technician') ?? false)
                ->values();
            if ($currentCase && ! $validTransitions->contains($currentCase) && $currentCase !== \App\Enums\RepairStatus::Completed) {
                $validTransitions->prepend($currentCase);
            }
            $isLocked = $ticket->repair_status === \App\Enums\RepairStatus::Completed->value;
        @endphp
        <article class="card card-body mb-4 shadow-sm">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 border-bottom pb-3 mb-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge text-bg-light border font-monospace">Ticket #{{ $ticket->repair_id }}</span>
                        <span class="badge text-bg-light border">{{ $ticket->device->device_type }}</span>
                        <x-status-badge :status="$ticket->repair_status" />
                    </div>
                    <h2 class="h5 mb-1">{{ $ticket->device->brand }} {{ $ticket->device->model }}</h2>
                    <div class="small text-secondary">
                        Customer: <strong>{{ $ticket->device->customer->first_name }} {{ $ticket->device->customer->last_name }}</strong>
                        @if($ticket->device->serial_number)
                            &middot; Serial/IMEI: <span class="font-monospace">{{ $ticket->device->serial_number }}</span>
                        @endif
                    </div>
                    @if($ticket->appointment)
                        <div class="small mt-1">Concern: {{ $ticket->appointment->concern }}</div>
                    @endif
                </div>
                <div class="text-lg-end">
                    <div class="small text-secondary mb-1">Assigned team</div>
                    <div class="d-flex flex-wrap justify-content-lg-end gap-1 mb-2">
                        @foreach($ticket->activeAssignments as $assignment)
                            <span class="badge {{ $assignment->role_type === 'primary' ? 'text-bg-primary' : 'text-bg-secondary' }}">
                                {{ $assignment->technician?->name }} ({{ ucfirst($assignment->role_type) }})
                            </span>
                        @endforeach
                    </div>
                    <div class="small font-monospace">
                        Estimate: PHP {{ number_format((float) $ticket->cost_estimate, 2) }}
                        @if($ticket->cost_confirmed_at)
                            <span class="badge text-bg-success ms-1">Confirmed: PHP {{ number_format((float) $ticket->final_cost, 2) }}</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($isLocked)
                <div class="row g-3">
                    <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Diagnosis</div><p class="mb-0">{{ $ticket->diagnosis ?: 'Not provided' }}</p></div>
                    <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Parts used</div><p class="mb-0">{{ $ticket->parts_used ?: 'Not provided' }}</p></div>
                    <div class="col-md-4"><div class="small text-secondary fw-semibold mb-1">Technician notes</div><p class="mb-0">{{ $ticket->technician_notes ?: 'No notes' }}</p></div>
                </div>
            @else
                <form method="post" action="{{ route('repair.technician.update', $ticket) }}" class="row g-3">
                    @csrf
                    @method('PATCH')
                    <div class="col-md-4">
                        <label class="form-label" for="tech_diagnosis_{{ $ticket->repair_id }}">Diagnosis</label>
                        <textarea id="tech_diagnosis_{{ $ticket->repair_id }}" class="form-control" rows="3" name="diagnosis" placeholder="Hardware or software findings">{{ $ticket->diagnosis }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tech_parts_{{ $ticket->repair_id }}">Parts used</label>
                        <textarea id="tech_parts_{{ $ticket->repair_id }}" class="form-control" rows="3" name="parts_used" placeholder="Components replaced or required">{{ $ticket->parts_used }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tech_notes_{{ $ticket->repair_id }}">Technician notes</label>
                        <textarea id="tech_notes_{{ $ticket->repair_id }}" class="form-control" rows="3" name="technician_notes" placeholder="Test results or handoff notes">{{ $ticket->technician_notes }}</textarea>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <label class="form-label" for="tech_status_{{ $ticket->repair_id }}">Repair status</label>
                        <select id="tech_status_{{ $ticket->repair_id }}" class="form-select" name="repair_status" required>
                            @foreach($validTransitions as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected($ticket->repair_status === $statusOption->value)>{{ $statusOption->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <label class="form-label" for="tech_cost_{{ $ticket->repair_id }}">Cost estimate (PHP)</label>
                        <input id="tech_cost_{{ $ticket->repair_id }}" class="form-control font-monospace" type="number" min="0" step="0.01" name="cost_estimate" value="{{ $ticket->cost_estimate }}" @disabled($ticket->cost_confirmed_at !== null)>
                        @if($ticket->cost_confirmed_at)
                            <div class="form-text">Locked after final cost confirmation.</div>
                        @endif
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary w-100">Update ticket</button>
                    </div>
                </form>
            @endif

            @if($ticket->repairActivityLogs->isNotEmpty())
                <details class="mt-3 pt-3 border-top">
                    <summary class="small fw-semibold text-secondary" style="cursor:pointer">Activity log ({{ $ticket->repairActivityLogs->count() }})</summary>
                    <ul class="list-group list-group-flush mt-2">
                        @foreach($ticket->repairActivityLogs as $log)
                            <li class="list-group-item px-0 py-2 small d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <strong>{{ $log->action }}</strong>
                                    @if($log->from_status && $log->to_status && $log->from_status !== $log->to_status)
                                        <span class="text-secondary">({{ $log->from_status }} &rarr; {{ $log->to_status }})</span>
                                    @endif
                                    @if($log->notes)
                                        <span class="text-secondary">&mdash; {{ $log->notes }}</span>
                                    @endif
                                </div>
                                <div class="text-secondary font-monospace">
                                    {{ $log->user?->name ?? 'System' }} &middot; {{ $log->created_at?->format('M d, Y H:i') }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </article>
    @empty
        <div class="card card-body text-center text-secondary py-5">
            <h2 class="h6 mb-1">No assigned repair tickets</h2>
            <p class="small mb-0">Tickets assigned to you by an administrator will appear here.</p>
        </div>
    @endforelse

    <div class="mt-3">{{ $tickets->links() }}</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
