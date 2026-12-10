<x-portal-auth-layout title="Start your application"
                      description="Enter your details to purchase an application form."
                      icon="Paper Plus" alternate="login">
    <x-slot name="guide">
        <h2>How to apply</h2>
        <ol role="list">
            <li>
                <strong>Purchase an application form</strong>
                Enter your details and complete payment through Paystack.
            </li>
            <li>
                <strong>Sign in to the admissions portal</strong>
                Use the matric number and password on your payment slip or in your email.
            </li>
            <li>
                <strong>Submit your application</strong>
                Complete the form, download your biodata slip and check your dashboard for an admission decision.
            </li>
        </ol>
    </x-slot>

    <form class="portal-auth-form" method="POST" action="{{ route('register') }}">
        @csrf
        <div class="portal-auth-form__row">
            <x-portal-auth-field name="first_name" label="First name" autocomplete="given-name" maxlength="255" />
            <x-portal-auth-field name="last_name" label="Last name" autocomplete="family-name" maxlength="255" />
        </div>
        <x-portal-auth-field name="email" label="Email address" type="email" autocomplete="email"
                             maxlength="255" placeholder="you@example.com" />
        <x-portal-auth-field name="phone_number" label="Mobile number" type="tel" autocomplete="tel"
                             maxlength="20" placeholder="0800 000 0000" />

        <p class="portal-auth-note">
            <x-portal-icon name="Info Square" size="17" />
            <span>After payment, we’ll email your matric number and password.</span>
        </p>

        <button class="portal-button portal-button--primary" type="submit">
            Continue to payment <x-portal-icon name="Arrow - Right" size="18" />
        </button>
    </form>
</x-portal-auth-layout>
