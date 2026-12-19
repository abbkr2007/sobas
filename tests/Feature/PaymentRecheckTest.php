<?php

namespace Tests\Feature;

use App\Mail\UserRegisteredMail;
use App\Models\AcademicSession;
use App\Models\AdminUser;
use App\Models\Application;
use App\Models\ApplicationPaymentAttempt;
use App\Models\ConfirmationFeePayment;
use App\Models\Payment;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Services\PaymentVerification;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Unicodeveloper\Paystack\Facades\Paystack;

class PaymentRecheckTest extends TestCase
{
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://localhost',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'paystack.paymentUrl' => 'https://api.paystack.co',
            'paystack.secretKey' => 'main-key',
            'paystack.administration_subaccount' => 'ACCT_company',
        ]);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);
        $this->session = AcademicSession::create(['start_year' => 2026, 'end_year' => 2027, 'is_active' => true]);
    }

    public function test_admin_recovers_a_registration_attempt_once_and_callback_can_finish(): void
    {
        Mail::fake();
        Paystack::shouldReceive('getAuthorizationUrl')->once()->andReturnSelf();
        Paystack::shouldReceive('redirectNow')->once()->andReturn(redirect('https://checkout.paystack.com/test'));
        $this->post(route('register', [], false), [
            'first_name' => 'Ada', 'last_name' => 'Applicant',
            'email' => 'ada@example.com', 'phone_number' => '08000000000',
        ])->assertRedirect(route('payment.redirectToGateway'));
        $this->get(route('payment.redirectToGateway', [], false))
            ->assertRedirect('https://checkout.paystack.com/test');
        $attempt = ApplicationPaymentAttempt::firstOrFail();
        $transaction = $this->transaction($attempt->reference, $attempt->amount, $attempt->email);
        Http::fake(['*' => Http::response(['status' => true, 'data' => $transaction])]);

        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 99;
        $this->actingAs($admin, 'admin')->get(route('payment-history.index', ['type' => 'application'], false))
            ->assertOk()->assertSee($attempt->reference)->assertSee('Pending')
            ->assertSee('Recheck all pending payments')->assertDontSee('Recheck Paystack');
        $this->post(route('payment-history.recheck', ['application_attempt', $attempt->id], false))
            ->assertSessionHas('success');
        $this->assertSame('success', $attempt->fresh()->status);
        $this->assertSame(1, User::where('email', $attempt->email)->count());
        $this->assertSame(1, Payment::where('reference', $attempt->reference)->count());
        app(PaymentVerification::class)->verifyApplication($attempt->fresh(), $transaction);
        Mail::assertSent(UserRegisteredMail::class, 1);

        Paystack::shouldReceive('getPaymentData')->once()->andReturn(['status' => true, 'data' => $transaction]);
        $this->get(route('payment.callback', [], false))->assertRedirect(route('slip'));
        $this->assertSame(1, User::where('email', $attempt->email)->count());
    }

    public function test_owner_can_recheck_confirmation_but_not_another_applicants_payment(): void
    {
        $owner = User::factory()->create(['academic_session_id' => $this->session->id]);
        $other = User::factory()->create(['academic_session_id' => $this->session->id]);
        $application = $this->application($owner, 'Admitted');
        $payment = ConfirmationFeePayment::create([
            'user_id' => $owner->id, 'application_id' => $application->id,
            'reference' => 'CONF-recheck', 'amount' => 1100000, 'currency' => 'NGN', 'status' => 'pending',
        ]);
        $url = route('my-payment-history.recheck', ['confirmation', $payment->id], false);
        $transaction = $this->transaction($payment->reference, $payment->amount, $owner->email);
        $transaction['status'] = 'pending';
        Http::fake(function () use (&$transaction) {
            return Http::response(['status' => true, 'data' => $transaction]);
        });
        $this->actingAs($other)->post($url)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($owner)->post($url)->assertSessionHas('success', 'Paystack recheck complete. Payment status: pending.');
        $this->assertSame('pending', $payment->fresh()->status);
        $transaction = $this->transaction($payment->reference, 1, $owner->email);
        $this->actingAs($owner)->post($url)->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        $transaction = $this->transaction($payment->reference, $payment->amount, $owner->email);
        $this->post($url)->assertSessionHas('success');
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('Admitted', $application->fresh()->status);
        $transaction['status'] = 'reversed';
        $this->post($url)->assertSessionHas('error');
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_recorded_application_payment_can_be_rechecked_and_gateway_errors_preserve_status(): void
    {
        $user = User::factory()->create(['academic_session_id' => $this->session->id]);
        $payment = Payment::create([
            'user_id' => $user->id, 'reference' => 'APP-recorded', 'amount' => 100000,
            'currency' => 'NGN', 'status' => 'pending',
        ]);
        $gatewayResponse = Http::response([], 503);
        Http::fake(function () use (&$gatewayResponse) {
            return $gatewayResponse;
        });
        $url = route('my-payment-history.recheck', ['application', $payment->id], false);
        $this->actingAs($user)->post($url)->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);
        $gatewayResponse = Http::response(['status' => true, 'data' => $this->transaction($payment->reference, $payment->amount, $user->email)]);
        $this->post($url)->assertSessionHas('success');
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_admin_cannot_recheck_an_attempt_in_a_different_academic_session(): void
    {
        $otherSession = AcademicSession::create(['start_year' => 2025, 'end_year' => 2026, 'is_active' => false]);
        $attempt = ApplicationPaymentAttempt::create([
            'academic_session_id' => $otherSession->id, 'first_name' => 'Ada', 'last_name' => 'Applicant',
            'email' => 'ada@example.com', 'phone_number' => '08000000000',
            'reference' => 'APP-other-session', 'amount' => 100000, 'currency' => 'NGN', 'status' => 'pending',
        ]);
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 99;
        Http::fake();
        $this->actingAs($admin, 'admin')->post(route('payment-history.recheck', ['application_attempt', $attempt->id], false))
            ->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_pending_recheck_list_includes_all_pages_and_respects_ownership_and_session(): void
    {
        $owner = User::factory()->create(['academic_session_id' => $this->session->id]);
        $otherSession = AcademicSession::create(['start_year' => 2025, 'end_year' => 2026, 'is_active' => false]);
        $other = User::factory()->create(['academic_session_id' => $otherSession->id]);
        for ($i = 1; $i <= 26; $i++) {
            Payment::create([
                'user_id' => $owner->id, 'reference' => 'APP-pending-' . $i,
                'amount' => 100000, 'currency' => 'NGN', 'status' => 'pending',
            ]);
        }
        $application = $this->application($owner, 'Admitted');
        ConfirmationFeePayment::create([
            'user_id' => $owner->id, 'application_id' => $application->id,
            'reference' => 'CONF-pending', 'amount' => 100000, 'currency' => 'NGN', 'status' => 'pending',
        ]);
        $application->tuitionPayments()->create([
            'user_id' => $owner->id, 'programme' => 'Science', 'email' => $owner->email,
            'tuition_amount' => 100000, 'instalment' => 0, 'amount' => 100000,
            'currency' => 'NGN', 'reference' => 'TUITION-pending', 'status' => 'pending',
            'authorization_url' => 'https://checkout.paystack.com/test',
        ]);
        Payment::create(['user_id' => $owner->id, 'reference' => 'APP-paid', 'amount' => 100000, 'currency' => 'NGN', 'status' => 'success']);
        Payment::create(['user_id' => $other->id, 'reference' => 'APP-other', 'amount' => 100000, 'currency' => 'NGN', 'status' => 'pending']);
        $attempt = ApplicationPaymentAttempt::create([
            'academic_session_id' => $this->session->id, 'first_name' => 'Ada', 'last_name' => 'Applicant',
            'email' => 'ada@example.com', 'phone_number' => '08000000000',
            'reference' => 'APP-attempt', 'amount' => 100000, 'currency' => 'NGN', 'status' => 'pending',
        ]);
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 99;
        $this->actingAs($admin, 'admin')
            ->getJson(route('payment-history.pending-rechecks', ['type' => 'confirmation', 'status' => 'success'], false))
            ->assertOk()->assertJsonCount(29, 'payments')->assertSee($attempt->reference)
            ->assertSee('CONF-pending')->assertSee('TUITION-pending')
            ->assertDontSee('APP-paid')->assertDontSee('APP-other');
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner, 'web')->getJson(route('my-payment-history.pending-rechecks', [], false))
            ->assertOk()->assertJsonCount(28, 'payments')->assertDontSee($attempt->reference)->assertDontSee('APP-other');
    }

    public function test_bulk_recheck_returns_outcomes_and_skips_payments_no_longer_pending(): void
    {
        $user = User::factory()->create(['academic_session_id' => $this->session->id]);
        $payment = Payment::create([
            'user_id' => $user->id, 'reference' => 'APP-bulk', 'amount' => 100000,
            'currency' => 'NGN', 'status' => 'pending',
        ]);
        $transaction = $this->transaction($payment->reference, 1, $user->email);
        Http::fake(function () use (&$transaction) {
            return Http::response(['status' => true, 'data' => $transaction]);
        });
        $url = route('my-payment-history.recheck', ['application', $payment->id], false);
        $this->actingAs($user)->postJson($url, ['pending_only' => true])
            ->assertUnprocessable()->assertJsonStructure(['message']);
        $this->assertSame('pending', $payment->fresh()->status);
        $transaction = $this->transaction($payment->reference, $payment->amount, $user->email);
        $this->postJson($url, ['pending_only' => true])->assertOk()->assertJsonPath('status', 'success');
        $this->postJson($url, ['pending_only' => true])->assertOk()->assertJsonPath('status', 'skipped');
        Http::assertSentCount(2);
    }

    public function test_tuition_recheck_uses_its_own_paystack_account(): void
    {
        config(['paystack.tuition_secret_key' => 'tuition-key']);
        $user = User::factory()->create(['academic_session_id' => $this->session->id]);
        $application = $this->application($user, 'Confirmed');
        $payment = $application->tuitionPayments()->make([
            'user_id' => $user->id,
            'programme' => 'Science', 'email' => $user->email, 'tuition_amount' => 100000,
            'instalment' => 0, 'amount' => 110000, 'portal_charge' => 10000,
            'currency' => 'NGN', 'reference' => 'TUITION-recheck', 'status' => 'pending',
            'authorization_url' => 'https://checkout.paystack.com/test',
            'fees_included' => true,
        ]);
        $payment->company_subaccount = 'ACCT_company';
        $payment->save();
        $transaction = $this->transaction($payment->reference, $payment->amount, $user->email) + ['fees' => 1000];
        Http::fake(['*' => Http::response(['status' => true, 'data' => $transaction])]);
        $this->actingAs($user)->post(route('my-payment-history.recheck', ['tuition', $payment->id], false))
            ->assertSessionHas('success');
        $this->assertSame('success', $payment->fresh()->status);
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer tuition-key');
        });
    }

    private function transaction(string $reference, $amount, string $email): array
    {
        return [
            'id' => 12345, 'reference' => $reference, 'status' => 'success',
            'amount' => (int) $amount, 'currency' => 'NGN', 'customer' => ['email' => $email],
        ];
    }

    private function application(User $user, string $status): Application
    {
        return Application::create([
            'application_id' => $user->mat_id, 'email' => $user->email, 'status' => $status,
            'academic_session_id' => $this->session->id,
            'surname' => $user->last_name, 'firstname' => $user->first_name,
            'phone' => '08000000000', 'dob' => '2007-01-01', 'gender' => 'Female',
            'state' => 'Sokoto', 'lga' => 'Wamakko', 'country' => 'Nigeria',
            'application_type' => 'matric_science',
        ]);
    }
}
