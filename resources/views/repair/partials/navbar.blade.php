<aside class="repair-sidebar d-none d-lg-flex flex-column no-print" aria-label="Portal navigation">
    @include('repair.partials.sidebar-content', [
        'subtitle' => $subtitle ?? null,
        'specialtyBadge' => $specialtyBadge ?? null,
        'isDrawer' => false,
    ])
</aside>

<header class="repair-mobile-topbar d-flex d-lg-none align-items-center justify-content-between gap-2 no-print">
    <a class="repair-mobile-brand" href="{{ auth()->user()?->role === 'technician' ? route('repair.technician.index') : url('/repair') }}">
        <img class="repair-mobile-logo" src="{{ asset('images/kim-apple-tech-logo.png') }}" alt="Kim Apple Tech logo">
        <span class="repair-mobile-brand-text">
            <span class="repair-mobile-title">Kim Apple Tech</span>
            @if(!empty($subtitle))
                <span class="repair-mobile-subtitle">{{ $subtitle }}</span>
            @endif
        </span>
    </a>
    <button
        class="btn repair-mobile-toggle"
        type="button"
        data-bs-toggle="offcanvas"
        data-bs-target="#repairSidebarDrawer"
        aria-controls="repairSidebarDrawer"
        aria-label="Open navigation menu"
    >
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
</header>

<div
    class="offcanvas offcanvas-start repair-sidebar-offcanvas d-lg-none no-print"
    tabindex="-1"
    id="repairSidebarDrawer"
    aria-labelledby="repairSidebarDrawerLabel"
>
    @include('repair.partials.sidebar-content', [
        'subtitle' => $subtitle ?? null,
        'specialtyBadge' => $specialtyBadge ?? null,
        'isDrawer' => true,
    ])
</div>
