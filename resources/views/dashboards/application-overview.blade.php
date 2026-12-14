@php
    $programme = $application->programme_name;
    $admitted = $application->status === 'Admitted';
    $confirmed = $application->status === 'Confirmed';
    $feePaid = $confirmationFeePaidAmount !== null;
    $submittedNow = session('success') && session('application_id') === $application->id;
    $biodataUrl = route('applications.show', $application->id);
@endphp

<section class="dashboard-card dashboard-card__body" aria-labelledby="application-status-title">
    <div class="dashboard-card__heading">
        <span class="portal-icon-tile"><x-portal-icon :name="$submittedNow || $admitted || $confirmed ? 'Tick Square' : 'Document'" size="22" /></span>
        <div>
            @if ($submittedNow)
                <h2 id="application-status-title">Application submitted successfully</h2>
                <p>Your application for {{ $programme }} has been received. Check this dashboard for your admission decision and instructions for verification and confirmation.</p>
            @elseif ($admitted)
                <h2 id="application-status-title">Admission offer received</h2>
                <p>The admissions office will announce screening details when available.</p>
            @elseif ($confirmed)
                <h2 id="application-status-title">Admission confirmed</h2>
                @unless ($feePaid)
                    <p>Contact the admissions office to verify your confirmation fee so you can pay school fees.</p>
                @endunless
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
            <dd>{{ $programme ?? 'Unavailable' }}</dd>
        </div>
        <div>
            <dt>Application status</dt>
            <dd><span class="dashboard-status {{ $admitted || $confirmed ? 'dashboard-status--positive' : '' }}">
                {{ $application->status ?: 'Being reviewed' }}
            </span></dd>
        </div>
    </dl>

    <a class="portal-button {{ $admitted && !$feePaid ? 'portal-button--secondary' : 'portal-button--primary' }}"
       href="{{ $biodataUrl }}" target="_blank" rel="noopener">
        <x-portal-icon name="Download" size="18" /> Download biodata slip
    </a>
</section>

@if ($submittedNow)
    <script>
        setTimeout(() => window.open(@json($biodataUrl), '_blank', 'noopener'), 2000);
        setTimeout(() => window.location.reload(), 6000);
    </script>
@endif

@if (!$submittedNow && ($admitted || ($confirmed && $feePaid)))
    <section class="dashboard-card dashboard-card__body dashboard-payment" aria-labelledby="confirmation-payment-title">
        <div class="dashboard-card__heading">
            <span class="portal-icon-tile"><x-portal-icon name="Wallet" size="22" /></span>
            <div>
                <h2 id="confirmation-payment-title">Confirmation payment</h2>
                @unless ($confirmed)
                    <p>The admissions office will confirm your admission.</p>
                @endunless
            </div>
        </div>

        <div class="dashboard-payment__details">
            @if ($feePaid)
                <p class="dashboard-payment__amount">{{ \App\Services\ApplicantFees::formatNaira($confirmationFeePaidAmount) }}</p>
                <span class="dashboard-status dashboard-status--positive">Payment received</span>
            @else
                <div>
                    <p class="dashboard-payment__amount">{{ \App\Services\ApplicantFees::formatNaira($fees['confirmation_fee'] + $fees['administration_fee']) }}</p>
                    <p class="dashboard-payment__fees">Confirmation fee {{ \App\Services\ApplicantFees::formatNaira($fees['confirmation_fee']) }} &middot; Administration fee {{ \App\Services\ApplicantFees::formatNaira($fees['administration_fee']) }}</p>
                </div>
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

@if ($tuitionPlan)
    @include('dashboards.tuition-payment')
@elseif ($confirmed && $feePaid)
    <p class="portal-message" role="status">School fees payments are temporarily unavailable.</p>
@endif
