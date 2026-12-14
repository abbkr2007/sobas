<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ConfirmationFeePayment;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        ]);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);

        DB::table('programme_tuition_fees')->insert([
            ['programme' => 'Matric Science', 'amount' => 7025025],
            ['programme' => 'Matric Arts', 'amount' => 5050000],
        ]);
    }

    public function test_tuition_is_available_only_after_verified_payment_and_admission_confirmation(): void
    {
        Http::fake();
        [$user, $application] = $this->applicant('Admitted');
        $dashboard = route('dashboard', [], false);
        $checkout = route('tuition-payment.checkout', 1, false);
        $this->actingAs($user);

        $confirmation = $this->payConfirmationFee($user, $application);
        $this->get($dashboard)->assertOk()->assertDontSee('Programme tuition')->assertDontSee('₦70,250.25');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        $confirmation->update(['status' => 'pending']);
        $application->update(['status' => 'Confirmed']);
        $this->get($dashboard)->assertOk()->assertDontSee('Programme tuition');
        $this->post($checkout)->assertRedirect($dashboard)->assertSessionHas('error');

        $confirmation->update(['status' => 'success']);
        $this->get($dashboard)->assertOk()->assertSee('Programme tuition')
            ->assertSee('₦70,250.25')->assertSee('₦35,125.12')->assertSee('₦35,125.13')
            ->assertDontSee('₦50,500.00')->assertSee($checkout)->assertDontSee(route('tuition-payment.checkout', 2));
        Http::assertNothingSent();
    }

    public function test_checkout_tracks_two_verified_instalments_and_preserves_the_original_tuition(): void
    {
        [$user, $application] = $this->applicant('Confirmed');
        $this->payConfirmationFee($user, $application);
        $this->actingAs($user);
        $initialized = [];
        $verified = [];
        $this->fakePaystack($initialized, $verified);

        $dashboard = route('dashboard', [], false);
        $firstCheckout = route('tuition-payment.checkout', 1, false);
        $secondCheckout = route('tuition-payment.checkout', 2, false);
        $this->post($secondCheckout)->assertRedirect($dashboard)->assertSessionHas('error');
        Http::assertNothingSent();

        $this->post($firstCheckout)->assertRedirect('https://checkout.paystack.com/attempt-1');
        $firstPayment = $application->tuitionPayments()->firstOrFail();
        $this->assertSame(3512512, $initialized[$firstPayment->reference]['amount']);
        $this->assertSame(route('tuition-payment.callback'), $initialized[$firstPayment->reference]['callback_url']);
        $this->post($firstCheckout)->assertRedirect($firstPayment->authorization_url);
        $this->assertCount(1, $initialized);

        $firstCallback = route('tuition-payment.callback', ['reference' => $firstPayment->reference], false);
        $verified[$firstPayment->reference] = ['status' => 'success', 'amount' => 1];
        $this->get($firstCallback)->assertRedirect($dashboard)->assertSessionHas('error');
        $this->assertSame('pending', $firstPayment->fresh()->status);

        $verified[$firstPayment->reference] = ['status' => 'success'];
        $this->actingAs(User::factory()->create())->get($firstCallback)->assertNotFound();
        $this->actingAs($user)->post($firstCheckout)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->assertSame('success', $firstPayment->fresh()->status);

        DB::table('programme_tuition_fees')->where('programme', 'Matric Science')->update(['amount' => 9000000]);
        $this->get($dashboard)->assertOk()->assertSee($secondCheckout)->assertSee('₦70,250.25');
        $this->post($secondCheckout)->assertRedirect('https://checkout.paystack.com/attempt-2');
        $secondPayment = $application->tuitionPayments()->where('instalment', 2)->firstOrFail();
        $this->assertSame(3512513, $initialized[$secondPayment->reference]['amount']);

        $verified[$secondPayment->reference] = ['status' => 'success'];
        $secondCallback = route('tuition-payment.callback', ['reference' => $secondPayment->reference], false);
        $this->get($secondCallback)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->get($secondCallback)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->post($secondCheckout)->assertRedirect($dashboard)->assertSessionHas('success');
        $this->post(route('tuition-payment.checkout', 3, false))->assertNotFound();
        $this->assertCount(2, $initialized);
        $this->assertSame(7025025, (int) $application->tuitionPayments()->where('status', 'success')->sum('amount'));
        $this->get($dashboard)->assertOk()->assertSee('Tuition paid in full.');
        $this->get(route('my-payment-history.index', ['type' => 'tuition'], false))->assertOk()
            ->assertSee('Tuition instalment 1')->assertSee('Tuition instalment 2')
            ->assertSee(route('my-payment-history.receipt', ['tuition', $secondPayment->id]));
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

    private function applicant(string $status): array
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
            'application_type' => 'matric_science',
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
                'currency' => $data['currency'],
                'customer' => ['email' => $data['email']],
            ], $verified[$reference] ?? [])]);
        });
    }
}
