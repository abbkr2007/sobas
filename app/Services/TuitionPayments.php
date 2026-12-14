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
        $checkoutConfigured = $this->companySubaccount() !== null;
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
            'checkout_configured' => $checkoutConfigured,
            'checkout' => !$paidInFull && ($checkoutConfigured || $pending)
                ? array_intersect_key($amounts, array_flip($options))
                : [],
        ];
    }

    public function initialize(TuitionPayment $payment): string
    {
        $companySubaccount = $this->companySubaccount();
        if ($companySubaccount === null) {
            throw new UnexpectedValueException('The school fees payout configuration is incomplete.');
        }

        $payment->company_subaccount = $companySubaccount;
        $payload = [
            'email' => $payment->email,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'reference' => $payment->reference,
            'callback_url' => route('tuition-payment.callback'),
        ];
        if ($payment->portal_charge > 0) {
            $payload['split'] = [
                'name' => $payment->reference,
                'type' => 'flat',
                'currency' => $payment->currency,
                'bearer_type' => 'account',
                'subaccounts' => [['subaccount' => $companySubaccount, 'share' => $payment->portal_charge]],
            ];
        }

        $response = $this->gateway($payment)->post('/transaction/initialize', $payload)->throw()->json();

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
        $response = $this->gateway($payment)->get('/transaction/verify/' . rawurlencode($payment->reference))->throw();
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
                || ($transaction['currency'] ?? null) !== $payment->currency
                || strcasecmp((string) ($transaction['customer']['email'] ?? ''), $payment->email) !== 0) {
                throw new UnexpectedValueException('The verified transaction did not match the tuition payment.');
            }

            if ($payment->company_subaccount !== null) {
                $this->verifySettlement($payment, $transaction, $surcharge);
            } elseif ($surcharge > 0 && (
                (string) ($transaction['requested_amount'] ?? '') !== (string) $payment->amount
                || (string) ($transaction['fees'] ?? '') !== (string) $surcharge
            )) {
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

    private function companySubaccount(): ?string
    {
        $subaccount = config('paystack.tuition_company_subaccount');
        if (config('paystack.tuition_pass_fees') !== true
            || !is_string($subaccount) || !preg_match('/^ACCT_[A-Za-z0-9]+$/D', $subaccount)
            || !Schema::hasColumn('tuition_payments', 'company_subaccount')) {
            return null;
        }

        return $subaccount;
    }

    private function verifySettlement(TuitionPayment $payment, array $transaction, int $surcharge): void
    {
        if (filter_var($transaction['fees'] ?? null, FILTER_VALIDATE_INT) !== $surcharge) {
            throw new UnexpectedValueException('Paystack did not confirm that the checkout charge was paid separately.');
        }

        $shares = $transaction['split']['shares'] ?? null;
        if ($shares === null) {
            return;
        }

        $companyShares = $shares['subaccounts'] ?? [];
        $schoolAmount = $payment->amount - $payment->portal_charge;
        $companyShare = $companyShares[0] ?? [];
        if (filter_var($shares['integration'] ?? null, FILTER_VALIDATE_INT) !== $schoolAmount
            || filter_var($shares['paystack'] ?? null, FILTER_VALIDATE_INT) !== $surcharge
            || !is_array($companyShares) || count($companyShares) !== ($payment->portal_charge > 0 ? 1 : 0)
            || ($payment->portal_charge > 0 && (
                ($companyShare['subaccount_code'] ?? null) !== $payment->company_subaccount
                || filter_var($companyShare['amount'] ?? null, FILTER_VALIDATE_INT) !== $payment->portal_charge
            ))) {
            throw new UnexpectedValueException('The verified Paystack shares did not match the school and company amounts.');
        }
    }

    private function gateway(TuitionPayment $payment): PendingRequest
    {
        $secret = $payment->company_subaccount !== null ? config('paystack.tuition_secret_key') : null;

        return Http::baseUrl(rtrim(config('paystack.paymentUrl') ?: 'https://api.paystack.co', '/'))
            ->withToken($secret ?: (string) config('paystack.secretKey'))
            ->acceptJson()
            ->withOptions(['connect_timeout' => 5])
            ->timeout(10);
    }
}
