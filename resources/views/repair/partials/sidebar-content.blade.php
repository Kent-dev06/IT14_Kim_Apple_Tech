@php
    $user = auth()->user();
    $role = $user?->role;
    $homeUrl = $role === 'technician' ? route('repair.technician.index') : url('/repair');
    $resolvedSpecialty = $specialtyBadge ?? ($role === 'technician' ? $user?->specialtyLabel() : null);
    $isDrawer = $isDrawer ?? false;

    $navGroups = match ($role) {
        'admin' => [
            [
                'kicker' => 'OVERVIEW',
                'items' => [
                    ['label' => 'Dashboard', 'href' => url('/repair'), 'icon' => 'bi-grid-1x2', 'active' => request()->is('repair')],
                ],
            ],
            [
                'kicker' => 'OPERATIONS',
                'items' => [
                    ['label' => 'Customers', 'href' => route('repair.customers.index'), 'icon' => 'bi-person-lines-fill', 'active' => request()->routeIs('repair.customers.*')],
                    ['label' => 'Devices', 'href' => route('repair.devices.index'), 'icon' => 'bi-phone', 'active' => request()->routeIs('repair.devices.*')],
                    ['label' => 'Appointments', 'href' => route('repair.appointments.index'), 'icon' => 'bi-calendar-event', 'active' => request()->routeIs('repair.appointments.*')],
                    ['label' => 'Repair Records', 'href' => route('repair.records.index'), 'icon' => 'bi-clipboard-check', 'active' => request()->routeIs('repair.records.*')],
                ],
            ],
            [
                'kicker' => 'REPORTS',
                'items' => [
                    ['label' => 'Service Reports', 'href' => url('/repair/reports'), 'icon' => 'bi-file-earmark-bar-graph', 'active' => request()->is('repair/reports')],
                    ['label' => 'Analytics', 'href' => route('repair.admin.reports'), 'icon' => 'bi-graph-up-arrow', 'active' => request()->routeIs('repair.admin.reports')],
                ],
            ],
            [
                'kicker' => 'USER MANAGEMENT',
                'items' => [
                    ['label' => 'Admin Controls', 'href' => route('repair.admin'), 'icon' => 'bi-people', 'active' => request()->routeIs('repair.admin')],
                ],
            ],
        ],
        'clerk' => [
            [
                'kicker' => 'OVERVIEW',
                'items' => [
                    ['label' => 'Dashboard', 'href' => url('/repair'), 'icon' => 'bi-grid-1x2', 'active' => request()->is('repair')],
                ],
            ],
            [
                'kicker' => 'OPERATIONS',
                'items' => [
                    ['label' => 'Customers', 'href' => route('repair.customers.index'), 'icon' => 'bi-person-lines-fill', 'active' => request()->routeIs('repair.customers.*')],
                    ['label' => 'Devices', 'href' => route('repair.devices.index'), 'icon' => 'bi-phone', 'active' => request()->routeIs('repair.devices.*')],
                    ['label' => 'Appointments', 'href' => route('repair.appointments.index'), 'icon' => 'bi-calendar-event', 'active' => request()->routeIs('repair.appointments.*')],
                    ['label' => 'Repair Records', 'href' => route('repair.records.index'), 'icon' => 'bi-clipboard-check', 'active' => request()->routeIs('repair.records.*')],
                ],
            ],
            [
                'kicker' => 'REPORTS',
                'items' => [
                    ['label' => 'Service Reports', 'href' => url('/repair/reports'), 'icon' => 'bi-file-earmark-bar-graph', 'active' => request()->is('repair/reports')],
                ],
            ],
        ],
        'technician' => [
            [
                'kicker' => 'WORKBENCH',
                'items' => [
                    ['label' => 'Assigned Tickets', 'href' => route('repair.technician.index'), 'icon' => 'bi-wrench-adjustable', 'active' => request()->routeIs('repair.technician.*')],
                ],
                'specialty' => $resolvedSpecialty,
            ],
        ],
        default => [
            [
                'kicker' => 'MY PORTAL',
                'items' => [
                    ['label' => 'My Repairs', 'href' => url('/repair'), 'icon' => 'bi-grid-1x2', 'active' => request()->is('repair')],
                ],
            ],
        ],
    };
@endphp

<div class="repair-sidebar-inner">
    <div class="repair-sidebar-header">
        <a class="repair-sidebar-brand" href="{{ $homeUrl }}">
            <img class="repair-sidebar-logo" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
            <span class="repair-sidebar-brand-text">
                <span class="repair-sidebar-title" @if($isDrawer) id="repairSidebarDrawerLabel" @endif>Kim Apple Tech</span>
                <span class="repair-sidebar-subtitle">{{ $subtitle ?: 'Device Repair' }}</span>
            </span>
        </a>
        @if($isDrawer)
            <button type="button" class="btn-close btn-close-white ms-auto repair-drawer-close" data-bs-dismiss="offcanvas" aria-label="Close navigation menu"></button>
        @endif
    </div>

    <nav class="repair-sidebar-nav" aria-label="{{ $isDrawer ? 'Mobile navigation' : 'Sidebar navigation' }}">
        @foreach($navGroups as $group)
            <div class="repair-nav-section">
                <span class="repair-nav-kicker">{{ $group['kicker'] }}</span>
                <ul class="repair-nav-list">
                    @foreach($group['items'] as $item)
                        <li>
                            <a
                                class="repair-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                                href="{{ $item['href'] }}"
                                @if($item['active']) aria-current="page" @endif
                            >
                                <i class="bi {{ $item['icon'] }} repair-nav-icon" aria-hidden="true"></i>
                                <span class="repair-nav-label">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if(!empty($group['specialty']))
                    <div class="repair-sidebar-specialty" aria-label="Technician specialty">
                        <i class="bi bi-cpu" aria-hidden="true"></i>
                        <span>{{ $group['specialty'] }}</span>
                    </div>
                @endif
            </div>
        @endforeach
    </nav>

    <div class="repair-sidebar-footer">
        <div class="repair-sidebar-user">
            <div class="repair-sidebar-avatar" aria-hidden="true">{{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}</div>
            <div class="repair-sidebar-user-meta">
                <div class="repair-sidebar-user-name">{{ $user?->name }}</div>
                <span class="repair-sidebar-role-badge">{{ ucfirst($role ?? 'user') }}</span>
            </div>
        </div>
        <form method="post" action="/logout" class="m-0">
            @csrf
            <button class="repair-logout-btn" type="submit" aria-label="Sign out {{ $user?->name }}">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                <span>Sign out</span>
            </button>
        </form>
    </div>
</div>
