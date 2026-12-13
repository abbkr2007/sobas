@props(['title', 'description' => null, 'icon', 'alternate' => null, 'showCampus' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123e32">
    <title>{{ $title }} | SOBAS Admissions</title>
    <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/portal-auth.css?v=3') }}">
</head>
<body class="portal-auth">
    <header class="portal-auth-topbar">
        <div class="portal-auth-width portal-auth-topbar__inner">
            <x-portal-brand :href="route('register')" />
            @if ($alternate)
                <a class="portal-button portal-button--secondary" href="{{ route($alternate === 'login' ? 'login' : 'register') }}">
                    {{ $alternate === 'login' ? 'Sign in' : 'Apply now' }}
                    <x-portal-icon name="Arrow - Right" size="16" />
                </a>
            @endif
        </div>
    </header>

    <div @class(['portal-auth-width portal-auth-grid', 'portal-auth-grid--with-guide' => isset($guide), 'portal-auth-grid--single' => !$showCampus])>
        <main class="portal-auth-card" aria-labelledby="auth-title">
            <div class="portal-auth-card__inner">
                <header class="portal-auth-heading">
                    <span class="portal-icon-tile">
                        <x-portal-icon :name="$icon" size="24" />
                    </span>
                    <h1 id="auth-title">{{ $title }}</h1>
                    @if ($description)
                        <p>{{ $description }}</p>
                    @endif
                    @isset($guide)
                        <a class="portal-auth-link portal-auth-guide-link" href="#how-to-apply">
                            Read how to apply <x-portal-icon name="Arrow - Down 2" size="16" />
                        </a>
                    @endisset
                </header>

                @foreach (['status', 'success', 'error'] as $messageType)
                    @if (session($messageType))
                        <div class="portal-message {{ $messageType === 'error' ? 'portal-message--error' : '' }}"
                             role="{{ $messageType === 'error' ? 'alert' : 'status' }}">
                            {{ session($messageType) }}
                        </div>
                    @endif
                @endforeach

                {{ $slot }}
            </div>
        </main>

        @if ($showCampus)
        <aside class="portal-campus" aria-label="School of Basic and Advanced Studies">
            <div class="portal-campus__photo">
                <img src="{{ asset('images/dashboard/maxresdefault.jpg') }}" alt="Entrance to Usmanu Danfodiyo University, Sokoto" width="1067" height="720">
                @unless(isset($guide))
                    <p>School of Basic and<br class="portal-campus__break"> Advanced Studies</p>
                @endunless
            </div>
            @isset($guide)
                <section id="how-to-apply" class="portal-campus__guide" aria-labelledby="application-guide-title" tabindex="-1">
                    {{ $guide }}
                </section>
            @endisset
        </aside>
        @endif
    </div>

    <footer class="portal-auth-width portal-auth-footer">
        &copy; {{ now()->year }} School of Basic and Advanced Studies
    </footer>

    @stack('portal-auth-scripts')
</body>
</html>
