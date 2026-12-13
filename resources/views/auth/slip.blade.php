<x-portal-auth-layout title="Application payment slip" icon="Wallet" :show-campus="false">
    <div class="portal-slip">
        <dl class="portal-auth-breakdown">
            <div><dt>Name</dt><dd>{{ $user->full_name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $user->phone_number ?: '—' }}</dd></div>
            <div><dt>Matric number</dt><dd>{{ $user->mat_id }}</dd></div>
            <div><dt>Password</dt><dd>{{ $user->plain_password ?: '—' }}</dd></div>
            <div><dt>Payment reference</dt><dd>{{ $payment->reference }}</dd></div>
            <div><dt>Date paid</dt><dd>{{ $payment->created_at->format('d M Y, H:i') }}</dd></div>
            <div class="portal-auth-breakdown__total">
                <dt>Amount paid</dt>
                <dd>{{ $payment->currency === 'NGN' ? \App\Services\ApplicantFees::formatNaira($payment->amount) : $payment->currency . ' ' . number_format($payment->amount / 100, 2) }}</dd>
            </div>
        </dl>

        <p class="portal-auth-note">Keep this slip private. It contains your sign-in details.</p>
        <div class="portal-slip__actions">
            <a class="portal-button portal-button--primary" href="{{ route('login') }}">Sign in to fill the form</a>
            <button class="portal-button portal-button--secondary" type="button" id="print-slip">Print slip</button>
        </div>
    </div>

    @push('portal-auth-scripts')
        <script>
            document.getElementById('print-slip').addEventListener('click', () => window.print());
        </script>
    @endpush
</x-portal-auth-layout>
