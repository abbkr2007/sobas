<x-portal-auth-layout title="Choose a new password" description="Use at least eight characters." icon="Password" alternate="login">
    <form class="portal-auth-form" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-portal-auth-field name="email" label="Email address" type="email" :value="$request->query('email')" autocomplete="email" />
        <x-portal-auth-field name="password" label="New password" type="password" autocomplete="new-password" minlength="8" />
        <x-portal-auth-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" minlength="8" />

        <button class="portal-button portal-button--primary" type="submit">Reset password</button>
    </form>
</x-portal-auth-layout>
