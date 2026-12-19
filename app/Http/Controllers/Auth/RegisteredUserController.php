<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\UserRegisteredMail;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Payment;
use App\Models\ApplicationPaymentAttempt;
use App\Services\AcademicSessionService;
use App\Services\ApplicantFees;
use App\Services\PaymentVerification;
use Unicodeveloper\Paystack\Facades\Paystack;

class RegisteredUserController extends Controller
{
    // Show registration form
    public function create()
    {
        // Check if registration is open
        $registrationOpen = Setting::getSetting('registration_open', true);
        
        if (!$registrationOpen) {
            $closedMessage = Setting::getSetting('registration_closed_message', 'Application portal is currently closed.');
            return view('auth.registration-closed', ['message' => $closedMessage]);
        }

        return view('auth.register');
    }

    // Store user data temporarily before payment
    public function store(Request $request)
    {
        // Check if registration is open
        $registrationOpen = Setting::getSetting('registration_open', true);
        
        if (!$registrationOpen) {
            return back()->with('error', Setting::getSetting('registration_closed_message', 'Application is currently closed.'));
        }

        $emailRules = ['required', 'string', 'email', 'max:255', 'unique:users,email'];
        if (Schema::hasTable('admin_users')) {
            $emailRules[] = 'unique:admin_users,email';
        }

        $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'email'        => $emailRules,
            'phone_number' => 'required|string|max:20',
        ]);

        $fees = ApplicantFees::checkoutAmounts();
        $amountInKobo = $fees['application_fee'] + $fees['administration_fee'];

        $request->session()->put('user_data', [
            'first_name'   => $request->first_name,
            'last_name'    => $request->last_name,
            'phone_number' => $request->phone_number,
            'email'        => $request->email,
            'amount'       => $amountInKobo
        ]);

        return redirect()->route('payment.redirectToGateway');
    }

    // Redirect user to Paystack
    public function redirectToGateway(Request $request)
    {
        $userData = $request->session()->get('user_data');

        if (!$userData) {
            return redirect('/')->with('error', 'Please complete the application details before paying.');
        }

        // Always calculate the price on the server, including for older sessions.
        $fees = ApplicantFees::checkoutAmounts();
        $split = ApplicantFees::paystackSplit($fees['application_fee']);
        if ($split === null) {
            return redirect('/')->with('error', 'Payments are temporarily unavailable. Please try again later.');
        }

        $userData['amount'] = $fees['application_fee'] + $fees['administration_fee'];
        $request->session()->put('user_data', $userData);

        $session = app(AcademicSessionService::class)->current();
        if (!$session) {
            return redirect()->route('register')->with('error', 'Academic session is not configured. Please contact support.');
        }

        $attempt = ApplicationPaymentAttempt::create([
            'academic_session_id' => $session->id,
            'first_name' => $userData['first_name'],
            'last_name' => $userData['last_name'],
            'email' => $userData['email'],
            'phone_number' => $userData['phone_number'],
            'reference' => 'APP-' . Str::uuid(),
            'amount' => $userData['amount'],
            'currency' => 'NGN',
            'status' => 'pending',
        ]);
        $request->session()->put('application_payment_attempt', $attempt->id);

        try {
            return Paystack::getAuthorizationUrl([
                'email'  => $userData['email'],
                'amount' => $userData['amount'],
                'currency' => 'NGN',
                'reference' => $attempt->reference,
                'callback_url' => route('payment.callback'),
            ] + $split)->redirectNow();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('register')->with('error', 'Payment checkout is temporarily unavailable. Please try again.');
        }
    }

    // Handle Paystack callback
    public function handleGatewayCallback(Request $request)
    {
        $attemptId = $request->session()->get('application_payment_attempt');
        if ($attemptId) {
            $attempt = ApplicationPaymentAttempt::findOrFail($attemptId);
            try {
                $details = Paystack::getPaymentData();
                if (($details['status'] ?? null) !== true || !is_array($details['data'] ?? null)) {
                    throw new \UnexpectedValueException('Paystack did not return a valid transaction.');
                }
                $status = app(PaymentVerification::class)->verifyApplication($attempt, $details['data']);
                if ($status !== 'success') {
                    return redirect('/')->with('error', 'Payment is not yet verified. Please contact support before paying again.');
                }
                $payment = Payment::findOrFail($attempt->fresh()->payment_id);
                $request->session()->put('last_user_id', $payment->user_id);
                $request->session()->forget(['application_payment_attempt', 'user_data']);

                return redirect()->route('slip')->with('success', 'Payment successful!');
            } catch (\Throwable $exception) {
                report($exception);
                return redirect('/')->with('error', 'Payment or registration could not be completed. Please contact support if you were charged.');
            }
        }

        $userData = $request->session()->get('user_data');
        if (!$userData) {
            return redirect('/')->with('error', 'Session expired or user data missing.');
        }

        try {
            $paymentDetails = Paystack::getPaymentData();

            if ($paymentDetails['status'] && $paymentDetails['data']['status'] === 'success') {

                $transaction = $paymentDetails['data'];
                if ((int) ($transaction['amount'] ?? 0) !== (int) $userData['amount']
                    || ($transaction['currency'] ?? '') !== 'NGN'
                    || strcasecmp($transaction['customer']['email'] ?? '', $userData['email']) !== 0) {
                    return redirect('/')->with('error', 'Payment details do not match your application. Please contact support.');
                }

                $session = app(AcademicSessionService::class)->current();
                if (!$session) {
                    return redirect('/')->with('error', 'Academic session is not configured. Please contact support.');
                }

                $year = substr((string) $session->start_year, -2);
                $prefix = 'MAT' . $year;
                $number = User::nextMatSerial($session->id, $prefix);
                $matId = $prefix . str_pad($number, 5, '0', STR_PAD_LEFT);

                // Generate random password
                $plainPassword = Str::random(10);

                // Create user
                $user = User::create([
                    'first_name'     => $userData['first_name'],
                    'last_name'      => $userData['last_name'],
                    'phone_number'   => $userData['phone_number'],
                    'email'          => $userData['email'],
                    'password'       => Hash::make($plainPassword),
                    'plain_password' => $plainPassword,
                    'user_type'      => 'user',
                    'mat_id'         => $matId,
                    'academic_session_id' => $session->id,
                ]);

                // Save payment
                $payment = Payment::create([
                    'user_id'        => $user->id,
                    'reference'      => $paymentDetails['data']['reference'],
                    'transaction_id' => $paymentDetails['data']['id'],
                    'amount'         => $paymentDetails['data']['amount'],
                    'currency'       => $paymentDetails['data']['currency'],
                    'status'         => $paymentDetails['data']['status'],
                ]);

                // Send registration email
                Mail::to($user->email)->send(new UserRegisteredMail($user));
                

                // Store user ID for slip page
                $request->session()->put('last_user_id', $user->id);
                $request->session()->forget('user_data');

                return redirect()->route('slip')->with('success', 'Payment successful!');
            }

            return redirect('/')->with('error', 'Payment failed. Please try again.');

        } catch (\Exception $e) {
            Log::error('Paystack callback error: '.$e->getMessage());
            return redirect('/')->with('error', 'An error occurred during registration.');
        }
    }
}
