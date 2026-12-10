<x-portal-auth-layout title="Reset your password"
                      description="Enter the email address linked to your account and we’ll send you a reset link."
                      icon="Password" alternate="login">
    <form class="portal-auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-portal-auth-field name="email" label="Email address" type="email" autocomplete="email"
                             placeholder="you@example.com" />
        <button class="portal-button portal-button--primary" type="submit">
            Send reset link <x-portal-icon name="Arrow - Right" size="18" />
        </button>
    </form>
</x-portal-auth-layout>
