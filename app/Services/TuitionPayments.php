<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Setting;
use App\Models\TuitionPayment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use UnexpectedValueException;

class TuitionPayments
{
    public const MAX_NAIRA = 1000000;
    public const MIN_NAIRA_FOR_INSTALMENTS = 100;
    public const PORTAL_CHARGE = 73500;

    public function isAvailable(): bool
    {
        return Schema::hasColumns('tuition_payments', ['portal_charge', 'paystack_surcharge']);
    }

    public function plan(Application $application): ?array
    {
        if (!$this->isAvailable()) {
            return null;
        }

        $payments = $application->tuitionPayments()
            ->whereIn('status', ['success', 'pending'])->oldest('id')->get();
        $firstPayment = $payments->first();
        $amount = $firstPayment->tuition_amount ?? Setting::getSetting('school_fee');
        $portalCharge = $firstPayment ? (int) $firstPayment->portal_charge : self::PORTAL_CHARGE;
        $paid = $payments->where('status', 'success')->keyBy('instalment');
        $pending = $payments->firstWhere('status', 'pending');
        $paidInFull = $paid->has(TuitionPayment::IN_FULL) || ($paid->has(1) && $paid->has(2));
        $amounts = [];

        if ($amount >= self::MIN_NAIRA_FOR_INSTALMENTS * 100) {
            $firstHalf = intdiv($amount, 2);
            $amounts = [
                TuitionPayment::IN_FULL => $amount + $portalCharge,
                1 => $firstHalf + $portalCharge,
                2 => $amount - $firstHalf,
            ];
        }

        $options = $paid->has(1) ? [2] : [TuitionPayment::IN_FULL, 1];
        if ($pending) {
            $options = [$pending->instalment];
        }

        return [
            'programme' => $firstPayment->programme ?? $application->programme_name ?? '',
            'amount' => $amount,
            'portal_charge' => $portalCharge,
            'amounts' => $amounts,
            'paid' => $paid,
            'pending' => $pending,
            'paid_in_full' => $paidInFull,
            'checkout' => $paidInFull ? [] : array_intersect_key($amounts, array_flip($options)),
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
            $amountPaid = filter_var($transaction['amount'] ?? null, FILTER_VALIDATE_INT);
            $surcharge = $amountPaid === false ? -1 : $amountPaid - $payment->amount;
            if (!ctype_digit($transactionId)
                || $surcharge < 0
                || ($surcharge > 0 && (
                    (string) ($transaction['requested_amount'] ?? '') !== (string) $payment->amount
                    || (string) ($transaction['fees'] ?? '') !== (string) $surcharge
                ))
                || ($transaction['currency'] ?? null) !== $payment->currency
                || strcasecmp((string) ($transaction['customer']['email'] ?? ''), $payment->email) !== 0) {
                throw new UnexpectedValueException('The verified transaction did not match the tuition payment.');
            }

            $payment->update([
                'status' => 'success',
                'transaction_id' => $transactionId,
                'paystack_surcharge' => $surcharge,
            ]);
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
