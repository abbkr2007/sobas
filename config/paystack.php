<?php

/*
 * This file is part of the Laravel Paystack package.
 *
 * (c) Prosper Otemuyiwa <prosperotemuyiwa@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

return [

    /**
     * Public Key From Paystack Dashboard
     *
     */
    'publicKey' => getenv('PAYSTACK_PUBLIC_KEY'),

    /**
     * Secret Key From Paystack Dashboard
     *
     */
    'secretKey' => getenv('PAYSTACK_SECRET_KEY'),

    /**
     * Paystack Payment URL
     *
     */
    'paymentUrl' => getenv('PAYSTACK_PAYMENT_URL'),

    /**
     * Optional email address of the merchant
     *
     */
    'merchantEmail' => getenv('MERCHANT_EMAIL'),

    // Amounts are in kobo. The main account receives the application fee.
    'application_fee' => 1000000,
    'administration_fee' => 100000,
    'confirmation_fee' => 1000000,
    'administration_subaccount' => env('PAYSTACK_ADMIN_SUBACCOUNT'),

    'tuition_company_subaccount' => env('PAYSTACK_TUITION_COMPANY_SUBACCOUNT'),
    'tuition_pass_fees' => env('PAYSTACK_TUITION_PASS_FEES', false),
    'tuition_secret_key' => env('PAYSTACK_TUITION_SECRET_KEY'),

];
