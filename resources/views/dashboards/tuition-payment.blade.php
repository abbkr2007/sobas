@php
    $instalments = $tuitionPlan['instalments'];
    $paid = $tuitionPlan['paid'];
    $nextInstalment = $paid->has(1) ? 2 : 1;
@endphp

<section class="dashboard-card dashboard-card__body" aria-labelledby="tuition-payment-title">
    <div class="dashboard-card__heading">
        <span class="portal-icon-tile"><x-portal-icon name="Wallet" size="22" /></span>
        <div>
            <h2 id="tuition-payment-title">Programme tuition</h2>
            <p>{{ $tuitionPlan['programme'] }}</p>
        </div>
    </div>

    @if (session('status'))
        <p class="portal-message mt-3" role="status">{{ session('status') }}</p>
    @endif

    @if ($instalments)
        <dl class="dashboard-application-details">
            <div>
                <dt>Total tuition</dt>
                <dd>{{ \App\Services\ApplicantFees::formatNaira($tuitionPlan['amount']) }}</dd>
            </div>
            @foreach ($instalments as $instalment => $amount)
                <div>
                    <dt>Instalment {{ $instalment }}</dt>
                    <dd>
                        {{ \App\Services\ApplicantFees::formatNaira($amount) }}
                        @if ($paid->has($instalment))
                            <span class="dashboard-status dashboard-status--positive">Paid</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        @if ($paid->has(2))
            <p class="mb-0" role="status">Tuition paid in full.</p>
        @else
            @if ($nextInstalment === 1)
                <p class="mb-2">Pay the first instalment to unlock the second.</p>
            @endif
            <form method="POST" action="{{ route('tuition-payment.checkout', $nextInstalment) }}">
                @csrf
                <button class="portal-button portal-button--primary" type="submit">
                    {{ $tuitionPlan['pending']->has($nextInstalment) ? 'Check or resume instalment' : 'Pay instalment' }}
                    {{ $nextInstalment }}
                    <x-portal-icon name="Arrow - Right" size="18" />
                </button>
            </form>
        @endif
    @elseif ($tuitionPlan['amount'] === 0)
        <p class="dashboard-application-note mb-0">This programme has no tuition payment due.</p>
    @else
        <p class="dashboard-application-note mb-0">The admissions office will post your tuition amount here.</p>
    @endif
</section>
