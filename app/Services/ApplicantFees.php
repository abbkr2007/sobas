<?php

namespace App\Services;

use App\Models\Setting;

class ApplicantFees
{
    /** The application, administration and confirmation charges in kobo. */
    public static function checkoutAmounts(): array
    {
        $defaults = [
            'application_fee' => config('paystack.application_fee'),
            'administration_fee' => config('paystack.administration_fee'),
            'confirmation_fee' => config('paystack.confirmation_fee'),
        ];
        $savedAmounts = Setting::whereIn('key', array_keys($defaults))->pluck('value', 'key');

        foreach ($defaults as $key => $amount) {
            $defaults[$key] = (int) $savedAmounts->get($key, $amount);
        }

        return $defaults;
    }

    public static function paystackSplit(int $schoolAmount): ?array
    {
        $code = config('paystack.administration_subaccount');
        $subaccount = is_string($code) ? trim($code) : '';
        if (!preg_match('/^ACCT_[A-Za-z0-9]+$/D', $subaccount)) {
            return null;
        }

        return [
            'subaccount' => $subaccount,
            'transaction_charge' => $schoolAmount,
            'bearer' => 'subaccount',
        ];
    }

    public static function formatNaira(int $amount): string
    {
        return '₦' . number_format($amount / 100, 2);
    }
}
