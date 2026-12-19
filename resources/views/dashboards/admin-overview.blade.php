@php
    $stats = [];
    if ($canViewApplicants) {
        $stats[] = ['label' => 'Total Applications', 'value' => $currentSessionApplicationCount, 'icon' => 'Document'];
        $stats[] = ['label' => "Today's Applications", 'value' => $sessionTodayCount, 'icon' => 'Calendar'];
    }
    if ($canViewUsers) {
        $stats[] = ['label' => 'Total Users', 'value' => $sessionUserCount, 'icon' => '2 User'];
    }

    $shortcuts = array_intersect_key([
        'admin.applicants' => ['Applications', 'Review submitted applications', 'applicants.index', 'Document'],
        'admin.admissions' => ['Admission list', 'Manage admission offers', 'admissions.index', 'Paper'],
        'admin.confirmations' => ['Confirmation list', 'View confirmed admissions', 'confirmations.index', 'Tick Square'],
        'admin.student-id-cards' => ['Student ID cards', 'View and print student ID cards', 'student-id-cards.index', 'Profile'],
        'admin.users' => ['Applicant accounts', 'View and update applicant profiles', 'users.index', 'Profile'],
        'admin.payments' => ['Payment history', 'Review transactions and receipts', 'payment-history.index', 'Wallet'],
        'admin.settings' => ['Application control', 'Manage registration and academic sessions', 'admin.registration.index', 'Setting'],
    ], auth()->user()->adminMenus());
@endphp

@if ($stats)
    <section class="dashboard-section" aria-labelledby="dashboard-stats-title">
        <h2 id="dashboard-stats-title">Session overview</h2>
        <dl class="dashboard-stats">
            @foreach ($stats as $stat)
                <div class="dashboard-stat">
                    <dt>
                        <span class="portal-icon-tile"><x-portal-icon :name="$stat['icon']" /></span>
                        {{ $stat['label'] }}
                    </dt>
                    <dd>{{ number_format($stat['value']) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endif

<section class="dashboard-section" aria-labelledby="dashboard-shortcuts-title">
    @if ($shortcuts)
        <h2 id="dashboard-shortcuts-title">Quick access</h2>
        <ul class="dashboard-shortcuts">
            @foreach ($shortcuts as [$label, $description, $route, $icon])
                <li>
                    <a class="dashboard-shortcut" href="{{ route($route) }}">
                        <span class="portal-icon-tile"><x-portal-icon :name="$icon" /></span>
                        <span class="dashboard-shortcut__text"><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                        <x-portal-icon name="Arrow - Right" size="17" class="dashboard-shortcut__arrow" />
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <h2 id="dashboard-shortcuts-title">Account access</h2>
        <p class="dashboard-card dashboard-card__body">Your account currently has Dashboard access.</p>
    @endif
</section>
