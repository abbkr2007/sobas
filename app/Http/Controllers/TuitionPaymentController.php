<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\TuitionPayment;
use App\Services\TuitionPayments;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use UnexpectedValueException;

class TuitionPaymentController extends Controller
{
    public function checkout(Request $request, int $instalment, TuitionPayments $tuition)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'user' && filled($user->mat_id), 403);

        try {
            return DB::transaction(function () use ($user, $instalment, $tuition) {
                $application = Application::where('application_id', $user->mat_id)
                    ->lockForUpdate()->firstOrFail();
                if ($application->status !== 'Confirmed' || !$application->paidConfirmationFees()->exists()) {
                    return redirect()->route('dashboard')->with('error', 'You can pay school fees after your admission is confirmed and your confirmation fee is verified.');
                }

                $plan = $tuition->plan($application);
                if ($plan === null) {
                    return redirect()->route('dashboard')->with('error', 'School fees checkout is temporarily unavailable.');
                }
                if ($plan['paid_in_full'] || $plan['paid']->has($instalment)) {
                    return redirect()->route('dashboard')->with('success', 'This payment is already complete.');
                }

                $pending = $plan['pending'];
                if ($pending && $pending->instalment === $instalment) {
                    $status = $tuition->verify($pending);
                    if ($status === 'success') {
                        return redirect()->route('dashboard')->with('success', 'Payment verified.');
                    }
                    if (in_array($status, ['abandoned', 'ongoing'], true)) {
                        return redirect()->away($pending->authorization_url);
                    }
                    if ($pending->status === 'pending') {
                        return redirect()->route('dashboard')->with('status', 'Paystack is processing your payment. Check its status again shortly.');
                    }
                    $plan = $tuition->plan($application);
                }

                if (!isset($plan['checkout'][$instalment])) {
                    if (empty($plan['checkout_configured'])) {
                        return redirect()->route('dashboard')->with('error', 'School fees checkout is temporarily unavailable.');
                    }
                    return redirect()->route('dashboard')->with('error', 'Choose an available school fees payment on your dashboard.');
                }

                $payment = $application->tuitionPayments()->make([
                    'user_id' => $user->id,
                    'programme' => $plan['programme'],
                    'email' => $application->email ?: $user->email,
                    'tuition_amount' => $plan['amount'],
                    'instalment' => $instalment,
                    'amount' => $plan['checkout'][$instalment],
                    'portal_charge' => $instalment === 2 ? 0 : $plan['portal_charge'],
                    'currency' => 'NGN',
                    'reference' => 'TUITION-' . Str::uuid(),
                    'status' => 'pending',
                ]);
                $payment->authorization_url = $tuition->initialize($payment);
                $payment->save();

                return redirect()->away($payment->authorization_url);
            });
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            Log::warning('Tuition checkout could not be completed.', ['exception' => get_class($exception)]);

            return redirect()->route('dashboard')->with('error', 'School fees checkout is temporarily unavailable. Please try again.');
        }
    }

    public function callback(Request $request, TuitionPayments $tuition)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'user', 403);
        if (!$tuition->isAvailable()) {
            return redirect()->route('dashboard')->with('error', 'School fees verification is temporarily unavailable.');
        }


        $reference = $request->query('reference');
        abort_unless(is_string($reference) && strlen($reference) <= 100, 404);
        $payment = TuitionPayment::where('reference', $reference)->where('user_id', $user->id)->firstOrFail();

        try {
            return DB::transaction(function () use ($payment, $tuition) {
                Application::whereKey($payment->application_id)->lockForUpdate()->firstOrFail();
                $payment->refresh();

                if ($payment->status === 'pending') {
                    $tuition->verify($payment);
                }
                if ($payment->status === 'success') {
                    return redirect()->route('dashboard')->with('success', 'Payment verified.');
                }
                if ($payment->status === 'failed') {
                    return redirect()->route('dashboard')->with('error', 'Your payment failed. You can try again from your dashboard.');
                }

                return redirect()->route('dashboard')->with('status', 'Check your School Fees card for the latest payment status.');
            });
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            Log::warning('Tuition payment could not be verified.', [
                'payment_id' => $payment->id,
                'exception' => get_class($exception),
                'reason' => $exception instanceof UnexpectedValueException ? $exception->getMessage() : null,
            ]);

            return redirect()->route('dashboard')->with('error', 'Payment verification is temporarily unavailable. Check the payment status before trying again.');
        }
    }
}
