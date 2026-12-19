<?php

namespace App\Services;

use App\Mail\UserRegisteredMail;
use App\Models\AcademicSession;
use App\Models\ApplicationPaymentAttempt;
use App\Models\ConfirmationFeePayment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use UnexpectedValueException;

class PaymentVerification
{
    public function fetch(string $reference): array
    {
        $response = Http::baseUrl(rtrim(config('paystack.paymentUrl') ?: 'https://api.paystack.co', '/'))
            ->withToken((string) config('paystack.secretKey'))
            ->acceptJson()->withOptions(['connect_timeout' => 5])->timeout(10)
            ->get('/transaction/verify/' . rawurlencode($reference))->throw();
        $data = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING);
        if (($data['status'] ?? null) !== true || !is_array($data['data'] ?? null)) {
            throw new UnexpectedValueException('Paystack did not return a valid transaction.');
        }

        return $data['data'];
    }

    public function verifyConfirmation(ConfirmationFeePayment $payment): string
    {
        $transaction = $this->fetch($payment->reference);
        $status = $this->validate($transaction, $payment->reference, $payment->amount, $payment->currency, $payment->application->email);
        $this->guardSuccessfulPayment($payment->status, $status);

        DB::transaction(function () use ($payment, $status, $transaction) {
            $locked = ConfirmationFeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }
            if ($status === 'success') {
                $locked->update(['status' => 'success', 'transaction_id' => (string) $transaction['id']]);
            } elseif (in_array($status, ['failed', 'reversed'], true)) {
                $locked->update(['status' => 'failed']);
            }
        });

        return $payment->fresh()->status;
    }

    public function verifyRecordedApplication(Payment $payment, string $email): string
    {
        $transaction = $this->fetch($payment->reference);
        $status = $this->validate($transaction, $payment->reference, $payment->amount, $payment->currency, $email);
        $this->guardSuccessfulPayment($payment->status, $status);
        DB::transaction(function () use ($payment, $status, $transaction) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'success') {
                return;
            }
            if ($status === 'success') {
                $locked->update(['status' => 'success', 'transaction_id' => (string) $transaction['id']]);
            } elseif (in_array($status, ['failed', 'reversed'], true)) {
                $locked->update(['status' => 'failed']);
            }
        });

        return $payment->fresh()->status;
    }

    public function verifyApplication(ApplicationPaymentAttempt $attempt, ?array $transaction = null): string
    {
        $transaction = $transaction ?? $this->fetch($attempt->reference);
        $status = $this->validate($transaction, $attempt->reference, $attempt->amount, $attempt->currency, $attempt->email);
        $this->guardSuccessfulPayment($attempt->status, $status);

        $user = DB::transaction(function () use ($attempt, $transaction, $status) {
            $attempt = ApplicationPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->payment_id !== null) {
                return null;
            }
            if ($status !== 'success') {
                if (in_array($status, ['failed', 'reversed'], true)) {
                    $attempt->update(['status' => 'failed']);
                }
                return null;
            }

            $session = AcademicSession::whereKey($attempt->academic_session_id)->lockForUpdate()->firstOrFail();
            if (User::where('email', $attempt->email)->exists()
                || (Schema::hasTable('admin_users') && DB::table('admin_users')->where('email', $attempt->email)->exists())) {
                throw new UnexpectedValueException('An account already exists for this application email; contact support.');
            }
            $prefix = 'MAT' . substr((string) $session->start_year, -2);
            $password = Str::random(10);
            $user = User::create([
                'first_name' => $attempt->first_name,
                'last_name' => $attempt->last_name,
                'phone_number' => $attempt->phone_number,
                'email' => $attempt->email,
                'password' => Hash::make($password),
                'plain_password' => $password,
                'user_type' => 'user',
                'mat_id' => $prefix . str_pad(User::nextMatSerial($session->id, $prefix), 5, '0', STR_PAD_LEFT),
                'academic_session_id' => $session->id,
            ]);
            $payment = Payment::create([
                'user_id' => $user->id,
                'reference' => $attempt->reference,
                'transaction_id' => (string) $transaction['id'],
                'amount' => $attempt->amount,
                'currency' => $attempt->currency,
                'status' => 'success',
            ]);
            $attempt->update(['status' => 'success', 'payment_id' => $payment->id]);

            return $user;
        });

        if ($user) {
            Mail::to($user->email)->send(new UserRegisteredMail($user));
        }

        return $attempt->fresh()->status;
    }

    public function validate(array $transaction, string $reference, $amount, string $currency, string $email): string
    {
        $status = $transaction['status'] ?? null;
        if (($transaction['reference'] ?? null) !== $reference || !is_string($status)) {
            throw new UnexpectedValueException('Paystack did not verify the payment reference.');
        }
        if ($status === 'success' && (
            !ctype_digit((string) ($transaction['id'] ?? ''))
            || (string) ($transaction['amount'] ?? '') !== (string) $amount
            || ($transaction['currency'] ?? null) !== $currency
            || strcasecmp((string) ($transaction['customer']['email'] ?? ''), $email) !== 0
        )) {
            throw new UnexpectedValueException('The verified transaction did not match the payment.');
        }

        return $status;
    }

    private function guardSuccessfulPayment(string $savedStatus, string $gatewayStatus): void
    {
        if ($savedStatus === 'success' && $gatewayStatus !== 'success') {
            throw new UnexpectedValueException('Paystack no longer reports this previously successful payment as successful.');
        }
    }
}
