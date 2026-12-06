<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ auth()->user()?->role === 'technician' ? route('repair.technician.index') : url('/repair') }}">
            <img class="site-brand-logo" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
            <span>Kim Apple Tech @if(!empty($subtitle))<span class="opacity-75">&middot; {{ $subtitle }}</span>@endif</span>
        </a>
        <div class="d-flex align-items-center gap-2 ms-auto">
            @if(!empty($showClock))
                <div class="d-none d-lg-block text-end text-white small lh-sm me-1" aria-label="Current date and time in the Philippines"><div data-live-date></div><div class="opacity-75" data-live-time></div></div>
            @endif
            @if(!empty($specialtyBadge))
                <span class="badge rounded-pill text-bg-light text-primary fw-semibold">{{ $specialtyBadge }}</span>
            @endif
            <x-notification-bell />
            @if(auth()->user()?->role !== 'technician')
                <a class="btn btn-outline-light btn-sm {{ request()->is('repair') ? 'active' : '' }}" href="/repair" title="Dashboard" aria-label="Dashboard"><i class="bi bi-grid-1x2" aria-hidden="true"></i><span class="visually-hidden">Dashboard</span></a>
            @endif
            @can('manage-repairs')
                <a class="btn btn-outline-light btn-sm {{ request()->is('repair/reports') ? 'active' : '' }}" href="/repair/reports" title="Reports" aria-label="Reports"><i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i><span class="visually-hidden">Reports</span></a>
            @endcan
            @can('manage-accounts')
                <a class="btn btn-outline-light btn-sm {{ request()->routeIs('repair.admin.reports') ? 'active' : '' }}" href="{{ route('repair.admin.reports') }}" title="Analytics" aria-label="Analytics"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span class="visually-hidden">Analytics</span></a>
                <a class="btn btn-outline-light btn-sm {{ request()->routeIs('repair.admin') ? 'active' : '' }}" href="{{ route('repair.admin') }}" title="Accounts" aria-label="Accounts"><i class="bi bi-people" aria-hidden="true"></i><span class="visually-hidden">Accounts</span></a>
            @endcan
            <form method="post" action="/logout" class="m-0">@csrf
                <button class="btn btn-outline-light btn-sm" type="submit" title="Sign out ({{ Auth::user()->name }})" aria-label="Sign out {{ Auth::user()->name }}"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="visually-hidden">Sign out &middot; {{ Auth::user()->name }}</span></button>
            </form>
        </div>
    </div>
</nav>
