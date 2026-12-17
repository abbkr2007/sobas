<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Application;
use App\Models\ConfirmationFeePayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Unicodeveloper\Paystack\Facades\Paystack;

class ConfirmationPaymentTest extends TestCase
{
    use \Tests\Support\SessionFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'paystack.administration_subaccount' => 'ACCT_testCompany']);
        URL::forceRootUrl('http://localhost');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('mat_id')->unique();
            $table->string('email');
            $table->string('password')->nullable();
            $table->string('user_type')->default('user');
            $table->timestamps();
        });
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_id');
            $table->string('application_type')->nullable();
            $table->string('status');
            $table->string('email');
            $table->string('surname')->nullable();
            $table->string('firstname')->nullable();
            $table->string('middlename')->nullable();
            $table->string('gender')->nullable();
            $table->string('state')->nullable();
            $table->string('lga')->nullable();
            $table->timestamps();
        });
        $confirmationMigration = require database_path('migrations/2026_09_25_000001_add_confirmation_numbers.php');
        $confirmationMigration->up();
        $paymentMigration = require database_path('migrations/2026_09_26_000001_create_confirmation_fee_payments_table.php');
        $paymentMigration->up();
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type')->default('string');
            $table->text('description')->nullable();
            $table->timestamps();
        });
        $this->setUpSessionFixtures(2026);
    }

    public function test_verified_payment_is_recorded_without_confirming_the_admission(): void
    {
        $application = $this->admittedApplication();
        $user = $this->applicantUser();
        $payment = ConfirmationFeePayment::create([
            'application_id' => $application->id,
            'user_id' => $user->id,
            'reference' => 'CONF-test-reference',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'pending',
        ]);
        $this->actingAs($user);
        $this->withSession(['confirmation_payment' => [
            'payment_id' => $payment->id,
            'reference' => $payment->reference,
            'user_id' => $user->id,
        ]]);
        Paystack::shouldReceive('getPaymentData')->once()->andReturn([
            'status' => true,
            'data' => [
                'id' => 12345,
                'reference' => 'CONF-test-reference',
                'status' => 'success',
                'amount' => 1100000,
                'currency' => 'NGN',
                'customer' => ['email' => 'applicant@example.com'],
            ],
        ]);

        $response = $this->get(route('confirmation-payment.callback', [], false));
        $this->assertSame(302, $response->getStatusCode(), $response->getContent());

        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_admitted_applicant_checkout_splits_the_configured_confirmation_fee(): void
    {
        $application = $this->admittedApplication();
        Setting::setSetting('confirmation_fee', 1250000, 'integer');
        Setting::setSetting('administration_fee', 125020, 'integer');
        $user = $this->applicantUser();
        $this->actingAs($user);
        Paystack::shouldReceive('getAuthorizationUrl')->once()->with(\Mockery::on(function ($payload) {
            return $payload['email'] === 'applicant@example.com'
                && $payload['amount'] === 1375020
                && $payload['currency'] === 'NGN'
                && strpos($payload['reference'], 'CONF-') === 0
                && $payload['callback_url'] === route('confirmation-payment.callback')
                && $payload['subaccount'] === 'ACCT_testCompany'
                && $payload['transaction_charge'] === 1250000
                && $payload['bearer'] === 'subaccount';
        }))->andReturnSelf();
        Paystack::shouldReceive('redirectNow')->once()->andReturn(redirect('https://checkout.paystack.com/confirmation'));

        $response = $this->post(route('confirmation-payment.checkout', [], false));

        $response->assertRedirect('https://checkout.paystack.com/confirmation');
        $this->assertDatabaseHas('confirmation_fee_payments', [
            'application_id' => $application->id,
            'user_id' => $user->id,
            'amount' => 1375020,
            'status' => 'pending',
        ]);
        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_applicants_cannot_confirm_admissions_through_status_endpoints(): void
    {
        $application = $this->admittedApplication();
        $this->actingAs($this->applicantUser());

        $confirmResponse = $this->postJson(route('admissions.confirm', $application->id, false));
        $this->assertSame(403, $confirmResponse->getStatusCode(), $confirmResponse->getContent());
        $statusResponse = $this->postJson(route('applicants.update-status', $application->id, false), ['status' => 'Confirmed']);
        $this->assertSame(403, $statusResponse->getStatusCode(), $statusResponse->getContent());

        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_confirmation_checkout_handles_gateway_errors_without_leaving_a_pending_payment(): void
    {
        $this->admittedApplication();
        $this->actingAs($this->applicantUser());
        Paystack::shouldReceive('getAuthorizationUrl')->once()->andThrow(new \RuntimeException('Gateway unavailable'));

        $this->post(route('confirmation-payment.checkout', [], false))->assertRedirect('/dashboard')
            ->assertSessionHas('error')->assertSessionMissing('confirmation_payment');
        $this->assertDatabaseCount('confirmation_fee_payments', 0);
    }

    public function test_confirmation_checkout_requires_the_company_subaccount(): void
    {
        config(['paystack.administration_subaccount' => null]);
        $this->admittedApplication();
        $this->actingAs($this->applicantUser());
        Paystack::shouldReceive('getAuthorizationUrl')->never();

        $this->post(route('confirmation-payment.checkout', [], false))->assertRedirect('/dashboard')
            ->assertSessionHas('error')->assertSessionMissing('confirmation_payment');
        $this->assertDatabaseCount('confirmation_fee_payments', 0);
    }

    public function test_admin_settings_save_all_fee_values_in_kobo(): void
    {
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 8;
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.registration.update', [], false), [
            'registration_open' => '1',
            'registration_closed_message' => 'Applications are closed.',
            'application_fee_naira' => '12500.50',
            'administration_fee_naira' => '1250.20',
            'confirmation_fee_naira' => '10000.00',
        ]);

        $this->assertSame(1250050, Setting::getSetting('application_fee'));
        $this->assertSame(125020, Setting::getSetting('administration_fee'));
        $this->assertSame(1000000, Setting::getSetting('confirmation_fee'));
    }

    public function test_admissions_list_and_export_show_the_selected_confirmation_fee_status(): void
    {
        $paid = $this->admittedApplication();
        $pending = $this->admittedApplication('MAT2600002');
        $noPayment = $this->admittedApplication('MAT2600003');
        foreach ([[$paid, 'success'], [$pending, 'pending']] as [$application, $status]) {
            $user = $this->applicantUser($application->application_id);
            ConfirmationFeePayment::create([
                'application_id' => $application->id,
                'user_id' => $user->id,
                'reference' => 'CONF-' . $application->application_id,
                'amount' => 1100000,
                'currency' => 'NGN',
                'status' => $status,
            ]);
        }

        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $this->actingAs($admin, 'admin');

        $this->get('/admissions')->assertOk()->assertViewHas('feeStatus', 'all')
            ->assertSee('All admitted applicants')
            ->assertDontSee('Confirmation Fee</th>', false)
            ->assertSee('Confirmation Fee Paid')->assertSee('Confirmation Fee Not Paid');

        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->getJson('/admissions', $headers)->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('data.0.confirmation_fee_status', 'Paid');

        $this->getJson('/admissions?fee_status=paid', $headers)->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.application_id', $paid->application_id)
            ->assertJsonPath('data.0.confirmation_fee_status', 'Paid');

        $unpaid = $this->getJson('/admissions?fee_status=unpaid', $headers)->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.confirmation_fee_status', 'Not Paid')
            ->assertJsonPath('data.1.confirmation_fee_status', 'Not Paid')
            ->assertJsonPath('data.0.actions', '');
        $this->assertEqualsCanonicalizing(
            [$pending->application_id, $noPayment->application_id],
            array_column($unpaid->json('data'), 'application_id')
        );

        $allCsv = $this->get('/admissions/export')->assertOk()->streamedContent();
        foreach ([$paid, $pending, $noPayment] as $application) {
            $this->assertStringContainsString($application->application_id, $allCsv);
        }

        $paidCsv = $this->get('/admissions/export?fee_status=paid')->assertOk()->streamedContent();
        $this->assertStringContainsString($paid->application_id, $paidCsv);
        $this->assertStringContainsString(',Paid,', $paidCsv);
        $this->assertStringNotContainsString($pending->application_id, $paidCsv);

        $unpaidCsv = $this->get('/admissions/export?fee_status=unpaid')->assertOk()->streamedContent();
        $this->assertStringContainsString($pending->application_id, $unpaidCsv);
        $this->assertStringContainsString($noPayment->application_id, $unpaidCsv);
        $this->assertStringContainsString(',"Not Paid",', $unpaidCsv);
        $this->assertStringNotContainsString($paid->application_id, $unpaidCsv);
    }

    public function test_submission_success_dashboard_shows_programme_and_verification_notice(): void
    {
        $application = $this->admittedApplication();
        $user = $this->applicantUser();
        $this->actingAs($user)
            ->withSession([
                'success' => 'Application submitted successfully.',
                'application_id' => $application->id,
            ])
            ->get(route('dashboard', [], false))
            ->assertOk()
            ->assertSee('Your application for Matric Science has been received.')
            ->assertSee('Check this dashboard for your admission decision')
            ->assertSee('verification and confirmation.');
    }

    public function test_admin_cannot_set_confirmed_through_the_generic_status_editor(): void
    {
        $application = $this->admittedApplication();
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 8;
        $this->actingAs($admin, 'admin');

        $this->postJson(route('applicants.update-field', $application->id, false), [
            'field' => 'status',
            'value' => 'Confirmed',
        ])->assertStatus(422);

        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_admin_can_confirm_an_admitted_applicant_once_the_fee_is_verified(): void
    {
        $application = $this->admittedApplication();
        $application->application_type = 'Matric Arts';
        $application->save();
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 8;
        $this->actingAs($admin, 'admin');

        $this->postJson(route('admissions.confirm', $application->id, false))->assertUnprocessable();
        $this->assertSame('Admitted', $application->fresh()->status);

        ConfirmationFeePayment::create([
            'application_id' => $application->id,
            'user_id' => $this->applicantUser()->id,
            'reference' => 'CONF-paid-before-admission',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
        ]);

        $this->postJson(route('admissions.confirm', $application->id, false))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('Confirmed', $application->fresh()->status);
    }

    private function admittedApplication(string $applicationId = 'MAT2600001'): Application
    {
        return Application::create([
            'application_id' => $applicationId,
            'application_type' => 'Matric Science',
            'status' => 'Admitted',
            'email' => 'applicant@example.com',
        ]);
    }

    private function applicantUser(string $applicationId = 'MAT2600001'): User
    {
        return User::create([
            'mat_id' => $applicationId,
            'email' => 'applicant@example.com',
            'user_type' => 'user',
            'password' => 'test-password',
        ]);
    }
}
