<x-portal-auth-layout title="Start your application"
                      description="Enter your details to purchase an application form."
                      icon="Paper Plus" alternate="login">
    <x-slot name="guide">
        <header>
            <h2 id="application-guide-title">How to apply</h2>
            <p>School of Basic and Advanced Studies</p>
        </header>
        <ol role="list">
            <li>
                Start your online application on the <a href="#registration-form">SOBAS admissions portal</a>.
            </li>
            <li>
                Enter your <strong>first name, last name, email address and mobile number</strong>. Check that your details are correct.
            </li>
            <li>
                Select <strong>Continue to payment</strong> to purchase the application form through Paystack.
            </li>
            <li>
                After successful payment, your <strong>matric number and password</strong> will appear on your payment slip. Keep the slip for your records.
            </li>
            <li>
                Check your registered email for a copy of your sign-in details. You can also download your receipt from <strong>Payment History</strong> after signing in.
            </li>
            <li>
                <a href="{{ route('login') }}">Sign in</a> with your matric number and password to open the full application form.
            </li>
            <li>
                Complete all required fields in the application form and check that your information is accurate.
            </li>
            <li>
                Review your entries, submit the form, then <strong>download and print your biodata slip</strong> for your records.
            </li>
            <li>
                After submitting, check your dashboard for the school’s admission decision.
            </li>
        </ol>
        <a class="portal-button portal-button--secondary portal-campus__guide-return" href="#registration-form">
            <x-portal-icon name="Arrow - Up" size="16" /> Back to registration form
        </a>
    </x-slot>

    <form id="registration-form" class="portal-auth-form" method="POST" action="{{ route('register') }}" tabindex="-1">
        @csrf
        <div class="portal-auth-form__row">
            <x-portal-auth-field name="first_name" label="First name" autocomplete="given-name" maxlength="255" />
            <x-portal-auth-field name="last_name" label="Last name" autocomplete="family-name" maxlength="255" />
        </div>
        <x-portal-auth-field name="email" label="Email address" type="email" autocomplete="email"
                             maxlength="255" placeholder="you@example.com" />
        <x-portal-auth-field name="phone_number" label="Mobile number" type="tel" autocomplete="tel"
                             maxlength="20" placeholder="0800 000 0000" />

        <dl class="portal-auth-breakdown" aria-label="Application payment">
            <div><dt>Application fee</dt><dd>{{ \App\Services\ApplicantFees::formatNaira($fees['application_fee']) }}</dd></div>
            <div><dt>Administration fee</dt><dd>{{ \App\Services\ApplicantFees::formatNaira($fees['administration_fee']) }}</dd></div>
            <div class="portal-auth-breakdown__total"><dt>Total due now</dt><dd>{{ \App\Services\ApplicantFees::formatNaira($fees['application_fee'] + $fees['administration_fee']) }}</dd></div>
        </dl>

        <p class="portal-auth-note">
            <x-portal-icon name="Info Square" size="17" />
            <span>After payment, we’ll email your matric number and password.</span>
        </p>

        <button class="portal-button portal-button--primary" type="submit">
            Continue to payment <x-portal-icon name="Arrow - Right" size="18" />
        </button>
    </form>

    <details class="portal-auth-tuition">
        <summary>View tuition fees by programme</summary>
        <dl class="portal-auth-breakdown">
            @foreach ($tuitionFees as $programme => $amount)
                <div><dt>{{ $programme }}</dt><dd>{{ $amount === null ? 'To be announced' : \App\Services\ApplicantFees::formatNaira($amount) }}</dd></div>
            @endforeach
        </dl>
    </details>
</x-portal-auth-layout>
