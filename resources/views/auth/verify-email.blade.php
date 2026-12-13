<x-app-layout title="Verify email">
    <section class="dashboard-card dashboard-card__body">
        <h1 class="h4">Verify your email address</h1>
        <p>Open the verification link sent to {{ auth()->user()->email }} to verify your account.</p>
        @if (session('status') === 'verification-link-sent')
            <p class="portal-message" role="status">A new verification link was sent to your email address.</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="portal-button portal-button--primary" type="submit">Resend verification link</button>
        </form>
    </section>
</x-app-layout>
