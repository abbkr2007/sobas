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
    <title>Dashboard | SOBAS Admissions</title>
    @include('partials.dashboard._head')
    <link rel="stylesheet" href="{{ asset('css/dashboard-refresh.css?v=2') }}">
</head>
<body>
    <div class="portal-workspace">
        <a class="portal-skip-link" href="#portal-content">Skip to dashboard content</a>

        <aside class="portal-sidebar d-none d-lg-flex">
            <div class="portal-sidebar__heading">
                <x-portal-brand :href="route('dashboard')" caption="UDUS, Sokoto" />
            </div>
            <nav class="portal-sidebar__nav" aria-label="Main navigation">
                @include('partials.dashboard.vertical-nav', ['navigationContext' => 'desktop'])
            </nav>
        </aside>

        <div class="offcanvas offcanvas-start portal-sidebar portal-sidebar--mobile d-lg-none" tabindex="-1"
             id="mobileSidebar" aria-label="Main navigation">
            <div class="portal-sidebar__heading">
                <x-portal-brand :href="route('dashboard')" caption="UDUS, Sokoto" />
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close navigation menu"></button>
            </div>
            <nav class="portal-sidebar__nav" aria-label="Main navigation">
                @include('partials.dashboard.vertical-nav', ['navigationContext' => 'mobile'])
            </nav>
        </div>

        <div class="portal-workspace__main">
            <header class="portal-topbar">
                <div class="portal-workspace-width portal-topbar__inner">
                    <div class="portal-topbar__location">
                        <button class="portal-icon-button d-lg-none" type="button" data-bs-toggle="offcanvas"
                                data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Open navigation menu">
                            <span class="portal-menu-icon" aria-hidden="true"></span>
                        </button>
                        <span class="portal-topbar__root">Admissions</span>
                        <x-portal-icon name="Arrow - Right 2" size="14" class="portal-topbar__root" />
                        <strong>Dashboard</strong>
                    </div>

                    <div class="portal-topbar__tools">
                        <time datetime="{{ $portalDate->toDateString() }}" class="portal-topbar__date">
                            <x-portal-icon name="Calendar" size="18" /> {{ $portalDate->format('M j, Y') }}
                        </time>
                        <button class="portal-icon-button" type="button" data-bs-toggle="offcanvas"
                                data-bs-target="#offcanvasExample" aria-controls="offcanvasExample" aria-label="Appearance settings">
                            <x-portal-icon name="Setting" size="19" />
                        </button>
                        <div class="portal-account">
                            <span class="portal-account__avatar" aria-hidden="true">{{ $portalInitials ?: 'S' }}</span>
                            <div class="portal-account__details">
                                <strong>{{ $portalName ?: 'Portal user' }}</strong>
                                <small>{{ $portalUser->isAdmin() ? 'Administrator' : 'Applicant' }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main id="portal-content" class="portal-workspace-width portal-overview" tabindex="-1">
                {{ $slot }}
            </main>

            <footer class="portal-workspace-width portal-workspace__footer">
                <span>&copy; {{ $portalDate->year }} School of Basic and Advanced Studies</span>
                <span>Product of <a href="http://mbgsystems.com/" target="_blank" rel="noopener">MBG Systems</a></span>
            </footer>
        </div>
    </div>

    @include('partials.components.setting-offcanvas', ['allowPageScroll' => false])
    @include('partials.dashboard._scripts')
    @include('partials.dashboard._app_toast')
</body>
</html>
