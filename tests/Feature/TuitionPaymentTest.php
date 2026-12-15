<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ConfirmationFeePayment;
use App\Models\Setting;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TuitionPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'paystack.paymentUrl' => 'https://api.paystack.co',
            'paystack.secretKey' => 'tuition-test-key',
            'paystack.administration_subaccount' => 'ACCT_testCompany',
            'paystack.tuition_company_subaccount' => null,
            'paystack.tuition_secret_key' => null,
            'paystack.tuition_pass_fees' => false,
        ]);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);

        Setting::setSetting('school_fee', 7025025, 'integer');
        Setting::setSetting('school_fee_full_charge', 206600, 'integer');
        Setting::setSetting('school_fee_instalment_charge', 145686, 'integer');
    }

    public function test_tuition_is_available_only_after_verified_payment_and_admission_confirmation(): void
    {
        Http::fake();
        [$user, $application] = $this->applicant('Admitted');
        $dashboard = route('dashboard', [], false);
        $checkout = route('tuition-payment.checkout', 1, false);
        $fullCheckout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);
        $this->actingAs($user);

        $confirmation = $this->payConfirmationFee($user, $application);
        $this->get($dashboard)->assertOk()->assertDontSee('School Fees')->assertDontSee('₦70,250.25');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->post($fullCheckout)->assertRedirect($dashboard)->assertSessionHas('error');

        $confirmation->update(['status' => 'pending']);
        $application->update(['status' => 'Confirmed']);
        $this->get($dashboard)->assertOk()->assertDontSee('School Fees');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        $confirmation->update(['status' => 'success']);
        $this->get($dashboard)->assertOk()->assertSee('School Fees')
            ->assertSee('₦70,250.25')->assertSee('₦2,066.00')->assertSee('₦72,316.25')
            ->assertSee('₦1,456.86')->assertSee('₦36,581.98')->assertSee('₦36,581.99')
            ->assertSee($checkout)->assertSee($fullCheckout)
            ->assertDontSee(route('tuition-payment.checkout', 2, false));

        DB::table('programme_tuition_fees')->insert(['programme' => 'Matric Arts', 'amount' => 5050000]);
        [$artsStudent, $artsApplication] = $this->applicant('Confirmed', 'matric_arts');
        $this->payConfirmationFee($artsStudent, $artsApplication);
        $this->actingAs($artsStudent)->get($dashboard)->assertOk()
            ->assertSee('₦70,250.25')->assertSee('₦72,316.25')->assertDontSee('₦50,500.00');
        Http::assertNothingSent();
    }

    public function test_checkout_tracks_two_verified_instalments_and_preserves_the_original_tuition(): void
    {
        Setting::setSetting('school_fee', 8000000, 'integer');
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $initialized = [];
        $verified = [];
        $this->fakePaystack($initialized, $verified);

        $dashboard = route('dashboard', [], false);
        $firstCheckout = route('tuition-payment.checkout', 1, false);
        $secondCheckout = route('tuition-payment.checkout', 2, false);
        $fullCheckout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);
        $this->post($secondCheckout)->assertRedirect($dashboard)->assertSessionHas('error');
        Http::assertNothingSent();

        $this->post($firstCheckout)->assertRedirect('https://checkout.paystack.com/attempt-1');
        $firstPayment = $application->tuitionPayments()->firstOrFail();
        $this->assertSame(4145686, $initialized[$firstPayment->reference]['amount']);
        $this->assertSame(145686, $firstPayment->portal_charge);
        $this->assertTrue($firstPayment->fees_included);
        $this->assertSame('ACCT_testCompany', $firstPayment->company_subaccount);
        $this->assertSame('ACCT_testCompany', $initialized[$firstPayment->reference]['subaccount']);
        $this->assertSame(4000000, $initialized[$firstPayment->reference]['transaction_charge']);
        $this->assertSame('subaccount', $initialized[$firstPayment->reference]['bearer']);
        $this->assertSame(route('tuition-payment.callback'), $initialized[$firstPayment->reference]['callback_url']);
        $this->post($fullCheckout)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->post($firstCheckout)->assertRedirect($firstPayment->authorization_url);
        $this->assertCount(1, $initialized);

        $firstCallback = route('tuition-payment.callback', ['reference' => $firstPayment->reference], false);
        $verified[$firstPayment->reference] = ['status' => 'success', 'amount' => 1];
        $this->get($firstCallback)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertSame('pending', $firstPayment->fresh()->status);

        $verified[$firstPayment->reference] = [
            'status' => 'success', 'amount' => 4145686, 'fees' => 72186,
            'split' => ['shares' => [
                'integration' => 4000000, 'paystack' => 72186,
                'subaccounts' => [['subaccount_code' => 'ACCT_testCompany', 'amount' => 73500]],
            ]],
        ];
        $this->actingAs(User::factory()->create())->get($firstCallback)->assertNotFound();
        $this->actingAs($user)->post($firstCheckout)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertSame('success', $firstPayment->fresh()->status);

        Setting::setSetting('school_fee', 9000000, 'integer');
        Setting::setSetting('school_fee_instalment_charge', 200000, 'integer');
        $this->get($dashboard)->assertOk()->assertSee($secondCheckout)->assertSee('₦80,000.00')->assertDontSee($fullCheckout);
        $this->post($fullCheckout)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->post($secondCheckout)->assertRedirect('https://checkout.paystack.com/attempt-2');
        $secondPayment = $application->tuitionPayments()->where('instalment', 2)->firstOrFail();
        $this->assertSame(4145686, $initialized[$secondPayment->reference]['amount']);
        $this->assertSame(145686, $secondPayment->portal_charge);
        $this->assertSame(4000000, $initialized[$secondPayment->reference]['transaction_charge']);

        $verified[$secondPayment->reference] = ['status' => 'success', 'amount' => 4145686, 'fees' => 72186];
        $secondCallback = route('tuition-payment.callback', ['reference' => $secondPayment->reference], false);
        $this->get($secondCallback)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->get($secondCallback)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertSame(0, $secondPayment->fresh()->paystack_surcharge);
        $this->post($secondCheckout)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->post(route('tuition-payment.checkout', 3, false))->assertNotFound();
        $this->assertCount(2, $initialized);
        $this->assertSame(8291372, (int) $application->tuitionPayments()->where('status', 'success')->sum('amount'));
        $this->get($dashboard)->assertOk()->assertSee('School fees paid in full.')
            ->assertSee('Receipt for instalment 1')->assertSee('Receipt for instalment 2');
        $this->get(route('my-payment-history.index', ['type' => 'tuition'], false))->assertOk()
            ->assertSee('School fees (instalment 1)')->assertSee('School fees (instalment 2)')
            ->assertSee(route('my-payment-history.receipt', ['tuition', $secondPayment->id]));
    }

    public function test_full_payment_uses_the_configured_charge_without_an_extra_surcharge(): void
    {
        Setting::setSetting('school_fee', 8000000, 'integer');
        config([
            'paystack.tuition_secret_key' => 'dedicated-tuition-test-key',
            'paystack.tuition_company_subaccount' => 'ACCT_testCompany',
        ]);
        [$user, $application] = $this->applicant('Confirmed', '');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $initialized = [];
        $verified = [];
        $this->fakePaystack($initialized, $verified);

        $dashboard = route('dashboard', [], false);
        $fullCheckout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);
        $firstCheckout = route('tuition-payment.checkout', 1, false);
        $this->post($fullCheckout)->assertRedirect('https://checkout.paystack.com/attempt-1');
        $payment = $application->tuitionPayments()->firstOrFail();
        $this->assertSame(8206600, $initialized[$payment->reference]['amount']);
        $this->assertSame(206600, $payment->portal_charge);
        $this->assertSame(8000000, $initialized[$payment->reference]['transaction_charge']);
        $this->assertSame('ACCT_testCompany', $initialized[$payment->reference]['subaccount']);
        $this->assertSame('subaccount', $initialized[$payment->reference]['bearer']);
        $this->assertArrayNotHasKey('split', $initialized[$payment->reference]);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request->hasHeader('Authorization', 'Bearer dedicated-tuition-test-key'));
        $this->post($firstCheckout)->assertRedirect($dashboard)->assertSessionHas('error');

        $callback = route('tuition-payment.callback', ['reference' => $payment->reference], false);
        $verified[$payment->reference] = [
            'status' => 'success',
            'amount' => 8339700,
            'fees' => 133100,
        ];
        $this->get($callback)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        $verified[$payment->reference] = [
            'status' => 'success',
            'amount' => 8206600,
            'fees' => 133100,
            'split' => ['shares' => [
                'integration' => 7999900,
                'paystack' => 133100,
                'subaccounts' => [['subaccount_code' => 'ACCT_otherCompany', 'amount' => 73500]],
            ]],
        ];
        $this->get($callback)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        $verified[$payment->reference]['split']['shares']['integration'] = 8000000;
        $this->get($callback)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertSame('pending', $payment->fresh()->status);

        $verified[$payment->reference]['split']['shares']['subaccounts'][0]['subaccount_code'] = 'ACCT_testCompany';
        $this->get($callback)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertSame(0, $payment->fresh()->paystack_surcharge);
        $this->post($firstCheckout)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertCount(1, $initialized);

        $receipt = route('my-payment-history.receipt', ['tuition', $payment->id], false);
        $this->get($dashboard)->assertOk()->assertSee('School fees paid in full.')
            ->assertSee($receipt)->assertDontSee($firstCheckout)->assertDontSee($fullCheckout);
        $this->get(route('my-payment-history.index', ['type' => 'tuition'], false))->assertOk()
            ->assertSee('School fees (full payment)')->assertSee('NGN 82,066.00');
        $this->get($receipt)->assertDownload('receipt-' . $payment->reference . '.pdf');
    }

    public function test_an_existing_instalment_keeps_its_original_price(): void
    {
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $application->tuitionPayments()->create([
            'user_id' => $user->id,
            'programme' => 'Matric Science',
            'email' => $user->email,
            'tuition_amount' => 5050001,
            'instalment' => 1,
            'amount' => 2525000,
            'currency' => 'NGN',
            'reference' => 'TUITION-BEFORE-SHARED-FEE',
            'status' => 'success',
            'authorization_url' => 'https://checkout.paystack.com/legacy',
        ]);
        $this->actingAs($user);
        $initialized = [];
        $verified = [];
        $this->fakePaystack($initialized, $verified);

        $this->get(route('dashboard', [], false))->assertOk()->assertSee('₦50,500.01')->assertSee('₦1,456.86');
        $this->post(route('tuition-payment.checkout', 2, false))->assertRedirect('https://checkout.paystack.com/attempt-1');
        $secondPayment = $application->tuitionPayments()->where('instalment', 2)->firstOrFail();
        $this->assertSame(2670687, $initialized[$secondPayment->reference]['amount']);
        $this->assertSame(145686, $secondPayment->portal_charge);
        $this->assertSame(2525001, $initialized[$secondPayment->reference]['transaction_charge']);
    }

    public function test_a_pending_payment_with_separate_paystack_fees_can_still_be_verified(): void
    {
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $payment = $application->tuitionPayments()->create([
            'user_id' => $user->id,
            'programme' => 'Matric Science',
            'email' => $user->email,
            'tuition_amount' => 8000000,
            'instalment' => TuitionPayment::IN_FULL,
            'amount' => 8073500,
            'portal_charge' => 73500,
            'currency' => 'NGN',
            'reference' => 'TUITION-LEGACY-PENDING',
            'status' => 'pending',
            'authorization_url' => 'https://checkout.paystack.com/legacy',
        ]);
        $payment->company_subaccount = 'ACCT_testCompany';
        $payment->save();
        $initialized = [$payment->reference => [
            'id' => 1000, 'amount' => $payment->amount, 'currency' => 'NGN', 'email' => $user->email,
        ]];
        $verified = [$payment->reference => ['status' => 'success', 'amount' => 8206600, 'fees' => 133100]];
        $this->fakePaystack($initialized, $verified);

        $dashboard = route('dashboard', [], false);
        $this->actingAs($user)->get($dashboard)->assertOk()->assertSee('₦80,735.00')
            ->assertSee('Check or resume payment');
        $this->get(route('tuition-payment.callback', ['reference' => $payment->reference], false))
            ->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertFalse($payment->fresh()->fees_included);
        $this->assertSame(133100, $payment->fresh()->paystack_surcharge);
    }

    public function test_an_unset_or_free_school_fee_never_starts_checkout(): void
    {
        Http::fake();
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $dashboard = route('dashboard', [], false);
        $checkout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);

        Setting::where('key', 'school_fee')->delete();
        $this->get($dashboard)->assertOk()->assertSee('The admissions office will post your school fees amount here.')
            ->assertDontSee($checkout);
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        Setting::setSetting('school_fee', 0, 'integer');
        $this->get($dashboard)->assertOk()->assertSee('No school fees are due.')->assertDontSee($checkout);
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_confirmed_students_can_open_the_dashboard_during_a_schema_upgrade(): void
    {
        Http::fake();
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $dashboard = route('dashboard', [], false);
        $checkout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);
        $callback = route('tuition-payment.callback', ['reference' => 'pending-tuition'], false);

        Schema::drop('tuition_payments');
        $this->get($dashboard)->assertOk()->assertSee('School fees payments are temporarily unavailable.');

        (require database_path('migrations/2026_12_13_000003_create_tuition_payments_table.php'))->up();
        $this->get($dashboard)->assertOk()->assertSee('School fees payments are temporarily unavailable.');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->get($callback)->assertRedirect($dashboard)->assertSessionHas('error');

        (require database_path('migrations/2026_12_14_000001_add_charges_to_tuition_payments_table.php'))->up();
        (require database_path('migrations/2026_12_14_000002_add_company_subaccount_to_tuition_payments_table.php'))->up();
        $this->get($dashboard)->assertOk()->assertSee('School fees checkout is temporarily unavailable.');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_new_payments_require_configured_charges_and_a_company_subaccount(): void
    {
        Http::fake();
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $dashboard = route('dashboard', [], false);
        $checkout = route('tuition-payment.checkout', TuitionPayment::IN_FULL, false);

        config(['paystack.tuition_pass_fees' => true]);
        $this->get($dashboard)->assertOk()->assertSee('School fees checkout is temporarily unavailable.')->assertDontSee($checkout);
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        config(['paystack.tuition_pass_fees' => false, 'paystack.tuition_company_subaccount' => null, 'paystack.administration_subaccount' => null]);
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        config(['paystack.tuition_company_subaccount' => 'ACCT_testCompany']);
        Setting::where('key', 'school_fee_full_charge')->delete();
        $this->get($dashboard)->assertOk()->assertDontSee($checkout)
            ->assertSee(route('tuition-payment.checkout', 1, false));
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertFalse($application->tuitionPayments()->exists());
        Http::assertNothingSent();
    }

    public function test_a_new_attempt_requires_a_verified_failed_payment(): void
    {
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $initialized = [];
        $verified = [];
        $this->fakePaystack($initialized, $verified);

        $checkout = route('tuition-payment.checkout', 1, false);
        $this->post($checkout)->assertRedirect('https://checkout.paystack.com/attempt-1');
        $payment = $application->tuitionPayments()->firstOrFail();
        $verified[$payment->reference] = ['status' => 'pending'];
        $this->post($checkout)->assertRedirect(route('dashboard', [], false))->assertSessionHas('status');
        $this->assertCount(1, $initialized);

        $verified[$payment->reference] = ['status' => 'failed'];
        $this->post($checkout)->assertRedirect('https://checkout.paystack.com/attempt-2');
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame(1, $application->tuitionPayments()->where('status', 'pending')->count());
    }

    private function applicant(string $status, string $programme = 'matric_science'): array
    {
        $user = User::factory()->create();
        $application = Application::create([
            'application_id' => $user->mat_id,
            'surname' => $user->last_name,
            'firstname' => $user->first_name,
            'phone' => '08000000000',
            'dob' => '2007-01-01',
            'gender' => 'Female',
            'state' => 'Sokoto',
            'lga' => 'Wamakko',
            'country' => 'Nigeria',
            'application_type' => $programme,
            'status' => $status,
            'email' => $user->email,
        ]);

        return [$user, $application];
    }

    private function payConfirmationFee(User $user, Application $application): ConfirmationFeePayment
    {
        return ConfirmationFeePayment::create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'reference' => 'CONF-' . $application->id,
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
        ]);
    }

    private function fakePaystack(array &$initialized, array &$verified): void
    {
        Http::fake(function (Request $request) use (&$initialized, &$verified) {
            if ($request->url() === 'https://api.paystack.co/transaction/initialize') {
                $data = $request->data();
                $initialized[$data['reference']] = $data + ['id' => 1000 + count($initialized)];

                return Http::response(['status' => true, 'data' => [
                    'reference' => $data['reference'],
                    'authorization_url' => 'https://checkout.paystack.com/attempt-' . count($initialized),
                ]]);
            }

            $reference = basename($request->url());
            $this->assertSame('https://api.paystack.co/transaction/verify/' . $reference, $request->url());
            $this->assertArrayHasKey($reference, $initialized);
            $data = $initialized[$reference];

            return Http::response(['status' => true, 'data' => array_replace([
                'reference' => $reference,
                'id' => $data['id'],
                'status' => 'abandoned',
                'amount' => $data['amount'],
                'fees' => 30000,
                'requested_amount' => $data['amount'],
                'currency' => $data['currency'],
                'customer' => ['email' => $data['email']],
            ], $verified[$reference] ?? [])]);
        });
    }
}
