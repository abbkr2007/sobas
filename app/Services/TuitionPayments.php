<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ProgrammeTuitionFee;
use App\Models\TuitionPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class TuitionPayments
{
    public function plan(Application $application): array
    {
        $payments = $application->tuitionPayments()->oldest('id')->get();
        $firstPayment = $payments->first();
        $programme = $firstPayment->programme ?? $application->programme_name;
        $amount = $firstPayment->tuition_amount ?? ProgrammeTuitionFee::amountFor($programme);
        $instalments = [];

        if ($amount !== null && $amount >= ProgrammeTuitionFee::MIN_NAIRA_FOR_INSTALMENTS * 100) {
            $firstAmount = intdiv($amount, 2);
            $instalments = [1 => $firstAmount, 2 => $amount - $firstAmount];
        }

        return [
            'programme' => $programme,
            'amount' => $amount,
            'instalments' => $instalments,
            'paid' => $payments->where('status', 'success')->keyBy('instalment'),
            'pending' => $payments->where('status', 'pending')->keyBy('instalment'),
        ];
    }

    public function initialize(TuitionPayment $payment): string
    {
        $response = $this->gateway()->post('/transaction/initialize', [
            'email' => $payment->email,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'reference' => $payment->reference,
            'callback_url' => route('tuition-payment.callback'),
        ])->throw()->json();

        $url = $response['data']['authorization_url'] ?? null;
        if (($response['status'] ?? null) !== true
            || ($response['data']['reference'] ?? null) !== $payment->reference
            || !is_string($url)
            || !filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new UnexpectedValueException('Paystack did not return a valid tuition checkout.');
        }

        return $url;
    }

    public function verify(TuitionPayment $payment): string
    {
        $response = $this->gateway()->get('/transaction/verify/' . rawurlencode($payment->reference))->throw();
        $data = json_decode($response->body(), true, 512, JSON_BIGINT_AS_STRING);
        $transaction = $data['data'] ?? [];
        $status = $transaction['status'] ?? null;

        if (($data['status'] ?? null) !== true
            || ($transaction['reference'] ?? null) !== $payment->reference
            || !is_string($status)) {
            throw new UnexpectedValueException('Paystack did not verify the tuition reference.');
        }

        if ($status === 'success') {
            $transactionId = (string) ($transaction['id'] ?? '');
            if (!ctype_digit($transactionId)
                || (string) ($transaction['amount'] ?? '') !== (string) $payment->amount
                || ($transaction['currency'] ?? null) !== $payment->currency
                || strcasecmp((string) ($transaction['customer']['email'] ?? ''), $payment->email) !== 0) {
                throw new UnexpectedValueException('The verified transaction did not match the tuition payment.');
            }

            $payment->update(['status' => 'success', 'transaction_id' => $transactionId]);
        } elseif (in_array($status, ['failed', 'reversed'], true)) {
            $payment->update(['status' => 'failed']);
        }

        return $status;
    }

    private function gateway(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('paystack.paymentUrl') ?: 'https://api.paystack.co', '/'))
            ->withToken((string) config('paystack.secretKey'))
            ->acceptJson()
            ->withOptions(['connect_timeout' => 5])
            ->timeout(10);
    }
}
