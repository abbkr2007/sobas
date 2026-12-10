@php
    $programme = ucwords(str_replace('_', ' ', $application->application_type));
    $admitted = $application->status === 'Admitted';
    $confirmed = $application->status === 'Confirmed';
    $biodataUrl = route('applications.show', $application->id);
@endphp

@if (session('success') && session('application_id'))
    <section class="dashboard-card dashboard-card__body" aria-labelledby="application-submitted-title">
        <div class="dashboard-card__heading">
            <span class="portal-icon-tile"><x-portal-icon name="Tick Square" size="22" /></span>
            <div>
                <h2 id="application-submitted-title">Application submitted successfully</h2>
                <p>Your application for the {{ $programme }} Programme has been submitted successfully.</p>
            </div>
        </div>
        <p class="dashboard-application-note">
            Admission will be published soon. After making payment of ₦{{ number_format(($applicationFee + $administrationFee) / 100, 2) }}, please present your credentials for verification and confirmation.
        </p>
        <a class="portal-button portal-button--primary" href="{{ $biodataUrl }}" target="_blank" rel="noopener">
            <x-portal-icon name="Download" size="18" /> Download Bio-Data Form
        </a>
    </section>

    <script>
        setTimeout(() => window.open(@json($biodataUrl), '_blank', 'noopener'), 2000);
        setTimeout(() => window.location.reload(), 6000);
    </script>
@else
    @foreach (['success', 'error'] as $messageType)
        @if (session($messageType))
            <div class="portal-message dashboard-flash {{ $messageType === 'error' ? 'portal-message--error' : '' }}"
                 role="{{ $messageType === 'error' ? 'alert' : 'status' }}">
                {{ session($messageType) }}
            </div>
        @endif
    @endforeach

    <section class="dashboard-card dashboard-card__body" aria-labelledby="application-status-title">
        <div class="dashboard-card__heading">
            <span class="portal-icon-tile"><x-portal-icon :name="$admitted || $confirmed ? 'Tick Square' : 'Document'" size="22" /></span>
            <div>
                @if ($admitted)
                    <h2 id="application-status-title">Admission offer received</h2>
                    <p>The admissions office will announce screening details when available.</p>
                @elseif ($confirmed)
                    <h2 id="application-status-title">Admission confirmed</h2>
                @else
                    <h2 id="application-status-title">Application submitted</h2>
                @endif
            </div>
        </div>

        <dl class="dashboard-application-details">
            <div>
                <dt>Application number</dt>
                <dd>{{ $application->application_id }}</dd>
            </div>
            <div>
                <dt>Programme</dt>
                <dd>{{ $programme }}</dd>
            </div>
            <div>
                <dt>Application status</dt>
                <dd><span class="dashboard-status {{ $admitted || $confirmed ? 'dashboard-status--positive' : '' }}">
                    {{ $application->status ?: 'Being reviewed' }}
                </span></dd>
            </div>
        </dl>

        <a class="portal-button {{ $admitted && !$confirmationFeePaid ? 'portal-button--secondary' : 'portal-button--primary' }}"
           href="{{ $biodataUrl }}" target="_blank" rel="noopener">
            <x-portal-icon name="Download" size="18" /> Download Biodata Slip
        </a>
    </section>

    @if ($admitted)
        <section class="dashboard-card dashboard-card__body dashboard-payment" aria-labelledby="confirmation-payment-title">
            <div class="dashboard-card__heading">
                <span class="portal-icon-tile"><x-portal-icon name="Wallet" size="22" /></span>
                <div>
                    <h2 id="confirmation-payment-title">Confirmation payment</h2>
                    <p>Admission confirmation is completed by the admissions office.</p>
                </div>
            </div>

            <div class="dashboard-payment__details">
                <div>
                    <p class="dashboard-payment__amount">₦{{ number_format(($confirmationFee + $administrationFee) / 100, 2) }}</p>
                    <p class="dashboard-payment__fees">Confirmation fee ₦{{ number_format($confirmationFee / 100, 2) }} &middot; Administration fee ₦{{ number_format($administrationFee / 100, 2) }}</p>
                </div>
                @if ($confirmationFeePaid)
                    <span class="dashboard-status dashboard-status--positive">Payment received</span>
                @else
                    <form method="POST" action="{{ route('confirmation-payment.checkout') }}">
                        @csrf
                        <button class="portal-button portal-button--primary" type="submit">
                            Make payment <x-portal-icon name="Arrow - Right" size="18" />
                        </button>
                    </form>
                @endif
            </div>
        </section>
    @endif
@endif
