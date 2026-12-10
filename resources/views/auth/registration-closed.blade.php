<x-portal-auth-layout title="Applications are closed"
                      :description="$message ?? 'The application portal is currently closed. Please check back later.'"
                      icon="Lock">
    <a class="portal-button portal-button--primary portal-auth-card__action" href="{{ route('login') }}">
        Sign in to an existing account <x-portal-icon name="Arrow - Right" size="18" />
    </a>
</x-portal-auth-layout>
