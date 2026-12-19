@php
    $navUser = auth()->user();
    $sidebarMenus = optional($navUser)->adminMenus() ?? [];
    $portalNavigation = $navigationContext === 'portal';
    $entries = [
        [
            'label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'Category',
            'match' => ['dashboard', 'documents.index'],
        ],
        [
            'label' => 'Payment history', 'route' => 'my-payment-history.index', 'icon' => 'Wallet',
            'match' => ['my-payment-history.*'], 'visible' => optional($navUser)->user_type === 'user',
        ],
        [
            'label' => 'Users', 'id' => 'user-menu', 'icon' => '2 User',
            'children' => [
                ['label' => 'Admin accounts', 'route' => 'admin-users.index', 'icon' => 'Shield Done', 'match' => ['admin-users.*'], 'visible' => optional($navUser)->isFullAdmin()],
                ['label' => 'Applicant accounts', 'route' => 'users.index', 'icon' => 'Profile', 'match' => ['users.*', 'bulk-users.*'], 'visible' => isset($sidebarMenus['admin.users'])],
            ],
        ],
        [
            'label' => 'Enrollment', 'id' => 'enrollment-menu', 'icon' => 'Folder',
            'children' => [
                ['label' => 'Applications', 'route' => 'applicants.index', 'icon' => 'Document', 'match' => ['applicants.*'], 'visible' => isset($sidebarMenus['admin.applicants'])],
                ['label' => 'Admission list', 'route' => 'admissions.index', 'icon' => 'Paper', 'match' => ['admissions.*', 'applicant.download-admission-letter'], 'visible' => isset($sidebarMenus['admin.admissions'])],
                ['label' => 'Confirmation list', 'route' => 'confirmations.index', 'icon' => 'Tick Square', 'match' => ['confirmations.*', 'applicant.download-confirmation-letter'], 'visible' => isset($sidebarMenus['admin.confirmations'])],
                ['label' => 'Student ID cards', 'route' => 'student-id-cards.index', 'icon' => 'Profile', 'match' => ['student-id-cards.*'], 'visible' => isset($sidebarMenus['admin.student-id-cards'])],
            ],
        ],
        [
            'label' => 'Payment history', 'route' => 'payment-history.index', 'icon' => 'Wallet',
            'match' => ['payment-history.*'], 'visible' => isset($sidebarMenus['admin.payments']),
        ],
        [
            'label' => 'Application control', 'route' => 'admin.registration.index', 'icon' => 'Setting',
            'match' => ['admin.registration.*'], 'visible' => isset($sidebarMenus['admin.settings']),
        ],
    ];
@endphp

<ul class="navbar-nav iq-main-menu portal-nav" id="sidebar-{{ $navigationContext }}">
    @foreach ($entries as $entry)
        @continue(!($entry['visible'] ?? true))

        @if (isset($entry['children']))
            @php
                $children = array_filter($entry['children'], function ($child) {
                    return $child['visible'];
                });
                $menuId = $entry['id'] . '-' . $navigationContext;
                $menuActive = collect($children)->contains(function ($child) {
                    return request()->routeIs(...$child['match']);
                });
                $expanded = false;
            @endphp
            @continue(!$children)

            <li class="nav-item">
                <button @class(['nav-link portal-nav__group', 'active' => $menuActive, 'collapsed' => !$expanded])
                        type="button" data-bs-toggle="collapse" data-bs-target="#{{ $menuId }}"
                        aria-expanded="{{ $expanded ? 'true' : 'false' }}" aria-controls="{{ $menuId }}">
                    <x-portal-icon :name="$entry['icon']" size="19" />
                    <span class="item-name">{{ $entry['label'] }}</span>
                    <x-portal-icon name="Arrow - Down 2" size="14" class="portal-nav__chevron" />
                </button>
                <ul @class(['collapse list-unstyled portal-nav__nested', 'show' => $expanded]) id="{{ $menuId }}">
                    @foreach ($children as $child)
                        <li class="nav-item">
                            @include('partials.dashboard.portal-nav-link', ['entry' => $child])
                        </li>
                    @endforeach
                </ul>
            </li>
        @else
            <li class="nav-item">
                @include('partials.dashboard.portal-nav-link', ['entry' => $entry])
            </li>
        @endif
    @endforeach

    @if (!$portalNavigation && $navUser)
        <li class="nav-item portal-nav__logout">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="nav-link portal-nav__group" type="submit">
                    <x-portal-icon name="Logout" size="19" />
                    <span class="item-name">Sign out</span>
                </button>
            </form>
        </li>
    @endif
</ul>

<script>
    (() => {
        const nav = document.getElementById(@json('sidebar-' . $navigationContext));

        nav.addEventListener('show.bs.collapse', (event) => {
            nav.querySelectorAll('.portal-nav__nested.show').forEach((openSubmenu) => {
                if (openSubmenu === event.target) {
                    return;
                }

                const collapse = bootstrap.Collapse.getInstance(openSubmenu);
                if (collapse) {
                    collapse.hide();
                }
            });
        });
    })();
</script>
