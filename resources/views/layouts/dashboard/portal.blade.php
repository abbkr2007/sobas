@php
    $portalUser = auth()->user();
    $portalName = trim($portalUser->full_name);
    $portalInitials = \Illuminate\Support\Str::upper(
        \Illuminate\Support\Str::substr($portalUser->first_name ?? '', 0, 1)
        . \Illuminate\Support\Str::substr($portalUser->last_name ?? '', 0, 1)
    );
    $portalDate = now();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | SOBAS Admissions</title>
    @include('partials.dashboard._head', ['themeColor' => '#ffffff'])
    <link rel="stylesheet" href="{{ asset('css/dashboard-refresh.css?v=8') }}">
    <link rel="stylesheet" href="{{ asset('css/list-tables.css?v=1') }}">
    @stack('head')
</head>
<body>
    <div class="portal-workspace">
        <a class="portal-skip-link" href="#portal-content">Skip to main content</a>

        <aside class="offcanvas offcanvas-start portal-sidebar" id="portalSidebar" tabindex="-1"
               aria-label="SOBAS Admissions sidebar">
            <div class="portal-sidebar__heading">
                <x-portal-brand :href="route('dashboard')" caption="UDUS, Sokoto" />
                <button class="portal-icon-button portal-sidebar__close d-lg-none" type="button"
                        data-bs-dismiss="offcanvas" aria-label="Close navigation menu">
                    <x-portal-icon name="Close Square" size="20" />
                </button>
            </div>
            <nav class="portal-sidebar__nav" aria-label="Main navigation">
                @include('partials.dashboard.vertical-nav', ['navigationContext' => 'portal'])
            </nav>
            <div class="portal-sidebar__footer">
                <div class="portal-account">
                    <span class="portal-account__avatar" aria-hidden="true">{{ $portalInitials ?: 'S' }}</span>
                    <div class="portal-account__details">
                        <strong title="{{ $portalName }}">{{ $portalName ?: 'Portal user' }}</strong>
                        <small>{{ $portalUser->isAdmin() ? 'Administrator' : 'Applicant' }}</small>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="portal-sidebar__sign-out" type="submit">
                        <x-portal-icon name="Logout" size="19" /> Sign out
                    </button>
                </form>
            </div>
        </aside>

        <div class="portal-workspace__main">
            <header class="portal-topbar">
                <div class="portal-workspace-width portal-topbar__inner">
                    <div class="portal-topbar__location">
                        <button class="portal-icon-button d-lg-none" id="portalSidebarToggle" type="button"
                                data-bs-toggle="offcanvas" data-bs-target="#portalSidebar" aria-controls="portalSidebar"
                                aria-expanded="false" aria-label="Open navigation menu">
                            <span class="portal-menu-icon" aria-hidden="true"></span>
                        </button>
                        <span class="portal-topbar__root">Admissions</span>
                        <x-portal-icon name="Arrow - Right 2" size="14" class="portal-topbar__root" />
                        <strong>{{ $title }}</strong>
                    </div>

                    <div class="portal-topbar__tools">
                        <time datetime="{{ $portalDate->toDateString() }}" class="portal-topbar__date">
                            <x-portal-icon name="Calendar" size="18" /> {{ $portalDate->format('M j, Y') }}
                        </time>
                        <button class="portal-icon-button" type="button" data-bs-toggle="offcanvas"
                                data-bs-target="#offcanvasExample" aria-controls="offcanvasExample" aria-label="Appearance settings">
                            <x-portal-icon name="Setting" size="19" />
                        </button>
                    </div>
                </div>
            </header>

            <main id="portal-content" class="portal-workspace-width portal-overview" tabindex="-1">
                @if (session('success') && !session('application_id'))
                    <div class="portal-message mb-3" role="status">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="portal-message portal-message--error mb-3" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="portal-message portal-message--error mb-3" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                {{ $slot }}
            </main>

            <footer class="portal-workspace-width portal-workspace__footer">
                <span>&copy; {{ $portalDate->year }} School of Basic and Advanced Studies</span>
                <span>Product of <a href="http://mbgsystems.com/" target="_blank" rel="noopener">MBG Systems</a></span>
            </footer>
        </div>
    </div>

    @include('partials.components.setting-offcanvas', ['allowPageScroll' => false, 'portalLayout' => true])
    @include('partials.dashboard._scripts')
    @include('partials.dashboard._form_modal')
    <script src="{{ asset('js/portal-navigation.js') }}"></script>
</body>
</html>
