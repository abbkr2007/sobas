@php
    $paid = $tuitionPlan['paid'];
    $checkoutLabels = [
        \App\Models\TuitionPayment::IN_FULL => 'Pay in full',
        1 => 'Pay instalment 1',
        2 => 'Pay instalment 2',
    ];
@endphp

<section class="dashboard-card dashboard-card__body" aria-labelledby="tuition-payment-title">
    <div class="dashboard-card__heading">
        <span class="portal-icon-tile"><x-portal-icon name="Wallet" size="22" /></span>
        <h2 id="tuition-payment-title" class="mb-0">School Fees</h2>
    </div>

    @if (session('status'))
        <p class="portal-message mt-3" role="status">{{ session('status') }}</p>
    @endif

    @if ($tuitionPlan['amounts'])
        <dl class="dashboard-application-details">
            <div>
                <dt>Tuition amount</dt>
                <dd>{{ \App\Services\ApplicantFees::formatNaira($tuitionPlan['amount']) }}</dd>
            </div>
            @if ($tuitionPlan['portal_charge'] > 0)
                <div>
                    <dt>Portal charge per payment</dt>
                    <dd>{{ \App\Services\ApplicantFees::formatNaira($tuitionPlan['portal_charge']) }}</dd>
                </div>
            @endif
        </dl>

        @if ($tuitionPlan['paid_in_full'])
            <p role="status">School fees paid in full.</p>
        @endif

        @if ($paid->isNotEmpty())
            <div class="d-flex flex-wrap gap-3 mb-3">
                @foreach ($paid as $payment)
                    <a href="{{ route('my-payment-history.receipt', ['tuition', $payment->id]) }}">
                        {{ $payment->instalment === \App\Models\TuitionPayment::IN_FULL ? 'Download receipt' : 'Receipt for instalment ' . $payment->instalment }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($tuitionPlan['checkout'])
            @if (isset($tuitionPlan['checkout'][1]))
                <p class="mb-2">If you pay in instalments, {{ \App\Services\ApplicantFees::formatNaira($tuitionPlan['amounts'][2]) }} will be due with the second payment, including its portal charge.</p>
            @endif
            <p class="small mb-2">Paystack adds its processing fee to the amount due at checkout.</p>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($tuitionPlan['checkout'] as $option => $amount)
                    <form method="POST" action="{{ route('tuition-payment.checkout', $option) }}">
                        @csrf
                        <button class="portal-button {{ $loop->first ? 'portal-button--primary' : 'portal-button--secondary' }}" type="submit">
                            {{ $tuitionPlan['pending'] ? 'Check or resume payment' : $checkoutLabels[$option] }}
                            <span>{{ \App\Services\ApplicantFees::formatNaira($amount) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @elseif (!$tuitionPlan['paid_in_full'] && !$tuitionPlan['checkout_configured'])
            <p class="dashboard-application-note mb-0">School fees checkout is temporarily unavailable.</p>
        @endif
    @elseif ($tuitionPlan['amount'] === 0)
        <p class="dashboard-application-note mb-0">No school fees are due.</p>
    @else
        <p class="dashboard-application-note mb-0">The admissions office will post your school fees amount here.</p>
    @endif
</section>
