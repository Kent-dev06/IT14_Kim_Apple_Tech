<header class="repair-utility-bar no-print" aria-label="Workspace utilities">
    <div class="repair-utility-inner">
        @if(!empty($showClock))
            <div class="repair-utility-clock" aria-label="Current date and time in the Philippines">
                <span class="repair-utility-clock-icon" aria-hidden="true"><i class="bi bi-clock"></i></span>
                <div class="repair-utility-clock-text">
                    <div class="repair-utility-date" data-live-date></div>
                    <div class="repair-utility-time tabular-nums" data-live-time></div>
                </div>
            </div>
        @endif
        <x-notification-bell />
    </div>
</header>
