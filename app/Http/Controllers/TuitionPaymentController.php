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
                    return redirect()->route('dashboard')->with('error', 'Tuition payments open after admission is confirmed and the confirmation fee is verified.');
                }

                $plan = $tuition->plan($application);
                if ($plan['paid']->has($instalment)) {
                    return redirect()->route('dashboard')->with('success', 'This tuition instalment is already paid.');
                }
                if ($instalment === 2 && !$plan['paid']->has(1)) {
                    return redirect()->route('dashboard')->with('error', 'Pay the first tuition instalment before starting the second.');
                }
                if (!isset($plan['instalments'][$instalment])) {
                    return redirect()->route('dashboard')->with('error', 'Contact the admissions office for your tuition payment details.');
                }

                $pending = $plan['pending']->get($instalment);
                if ($pending) {
                    $status = $tuition->verify($pending);
                    if ($status === 'success') {
                        return redirect()->route('dashboard')->with('success', 'Tuition instalment paid.');
                    }
                    if (in_array($status, ['abandoned', 'ongoing'], true)) {
                        return redirect()->away($pending->authorization_url);
                    }
                    if ($pending->status === 'pending') {
                        return redirect()->route('dashboard')->with('status', 'Paystack is processing your payment. Check its status again shortly.');
                    }
                }

                $payment = $application->tuitionPayments()->make([
                    'user_id' => $user->id,
                    'programme' => $plan['programme'],
                    'email' => $application->email ?: $user->email,
                    'tuition_amount' => $plan['amount'],
                    'instalment' => $instalment,
                    'amount' => $plan['instalments'][$instalment],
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

            return redirect()->route('dashboard')->with('error', 'Tuition checkout is temporarily unavailable. Please try again.');
        }
    }

    public function callback(Request $request, TuitionPayments $tuition)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'user', 403);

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
                    return redirect()->route('dashboard')->with('success', 'Tuition instalment paid.');
                }
                if ($payment->status === 'failed') {
                    return redirect()->route('dashboard')->with('error', 'The tuition payment failed. You can try again from your dashboard.');
                }

                return redirect()->route('dashboard')->with('status', 'Check your tuition card for the latest payment status.');
            });
        } catch (ConnectionException | RequestException | UnexpectedValueException $exception) {
            Log::warning('Tuition payment could not be verified.', ['payment_id' => $payment->id, 'exception' => get_class($exception)]);

            return redirect()->route('dashboard')->with('error', 'Payment verification is temporarily unavailable. Check the payment status before trying again.');
        }
    }
}
