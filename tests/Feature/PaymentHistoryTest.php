<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaymentHistoryTest extends TestCase
{
    use \Tests\Support\SessionFixtures;

    private $activeSessionId;
    private $previousSessionId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        $this->activeSessionId = DB::table('academic_sessions')->insertGetId([
            'start_year' => 2026,
            'end_year' => 2027,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->previousSessionId = DB::table('academic_sessions')->insertGetId([
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('mat_id')->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email');
            $table->string('password')->nullable();
            $table->string('user_type')->default('user');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->timestamps();
        });
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_id');
            $table->string('application_type')->nullable();
            $table->string('status');
            $table->string('email');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->string('status');
            $table->string('reference')->unique();
            $table->timestamps();
        });

        $paymentMigration = require database_path('migrations/2026_09_26_000001_create_confirmation_fee_payments_table.php');
        $paymentMigration->up();
        (require database_path('migrations/2026_12_13_000003_create_tuition_payments_table.php'))->up();
        $this->setUpSessionFixtures(2026);
    }

    public function test_admin_history_combines_both_payment_types_and_downloads_receipts(): void
    {
        $userId = DB::table('users')->insertGetId([
            'mat_id' => 'MAT2600001',
            'first_name' => 'Ada',
            'last_name' => 'Applicant',
            'email' => 'ada@example.com',
            'user_type' => 'user',
            'academic_session_id' => $this->activeSessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $applicationId = DB::table('applications')->insertGetId([
            'application_id' => 'MAT2600001',
            'application_type' => 'Matric Science',
            'status' => 'Admitted',
            'email' => 'ada@example.com',
            'academic_session_id' => $this->activeSessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $applicationPaymentId = DB::table('payments')->insertGetId([
            'user_id' => $userId,
            'transaction_id' => 'reg-txn-1',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'REG-REF-1',
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ]);
        $confirmationPaymentId = DB::table('confirmation_fee_payments')->insertGetId([
            'application_id' => $applicationId,
            'user_id' => $userId,
            'transaction_id' => 'conf-txn-1',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'CONF-REF-1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $previousUserId = DB::table('users')->insertGetId([
            'mat_id' => 'MAT2500001',
            'first_name' => 'Previous',
            'last_name' => 'Applicant',
            'email' => 'previous@example.com',
            'user_type' => 'user',
            'academic_session_id' => $this->previousSessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'user_id' => $previousUserId,
            'transaction_id' => 'previous-txn',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'PREVIOUS-SESSION-REF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \App\Models\Setting::setSetting('application_fee', 5000000, 'integer');
        $this->withSession(['last_user_id' => $userId])->get(route('slip', [], false))
            ->assertOk()->assertSee('Application payment slip')->assertSee('REG-REF-1')->assertSee('₦11,000.00');

        $this->actingAs($this->adminUser(), 'admin');

        $this->get(route('payment-history.index', [], false))
            ->assertOk()
            ->assertSee('Payment History')
            ->assertSee(route('payment-history.index'))
            ->assertSee('Application fee')
            ->assertSee('Confirmation fee')
            ->assertSee('REG-REF-1')
            ->assertSee('CONF-REF-1');

        // URL filters cannot override the session selected in Settings.
        $this->get(route('payment-history.index', ['session_id' => $this->previousSessionId], false))
            ->assertOk()->assertDontSee('PREVIOUS-SESSION-REF')->assertSee('REG-REF-1');
        $this->get(route('payment-history.index', ['session_id' => 'all'], false))
            ->assertOk()->assertDontSee('PREVIOUS-SESSION-REF')->assertSee('REG-REF-1');
        \App\Models\Setting::setSetting('viewing_academic_session_id', $this->previousSessionId, 'integer');
        $this->get(route('payment-history.index', [], false))
            ->assertOk()->assertSee('PREVIOUS-SESSION-REF')->assertDontSee('REG-REF-1');
        $this->get(route('payment-history.receipt', ['application', $applicationPaymentId], false))->assertNotFound();
        $this->get(route('payment-history.receipt', ['confirmation', $confirmationPaymentId], false))->assertNotFound();
        \App\Models\Setting::setSetting('viewing_academic_session_id', null, 'integer');

        foreach ([['application', $applicationPaymentId], ['confirmation', $confirmationPaymentId]] as [$source, $paymentId]) {
            $response = $this->get(route('payment-history.receipt', [$source, $paymentId], false));
            $response->assertOk()->assertHeader('content-type', 'application/pdf');
            $pdf = $response->getContent();
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringContainsString('/Subtype /Image', $pdf);
            preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pageObjects);
            $this->assertCount(1, $pageObjects[0], 'Each payment receipt must fit on one page.');
        }
    }

    public function test_receipt_is_not_available_for_unpaid_payment_and_non_admins_are_denied(): void
    {
        $userId = DB::table('users')->insertGetId([
            'mat_id' => 'MAT2600002',
            'first_name' => 'Sam',
            'last_name' => 'Pending',
            'email' => 'sam@example.com',
            'user_type' => 'user',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $applicationId = DB::table('applications')->insertGetId([
            'application_id' => 'MAT2600002',
            'application_type' => 'Matric Science',
            'status' => 'Admitted',
            'email' => 'sam@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $paymentId = DB::table('confirmation_fee_payments')->insertGetId([
            'application_id' => $applicationId,
            'user_id' => $userId,
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'pending',
            'reference' => 'CONF-PENDING',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->adminUser(), 'admin')
            ->get(route('payment-history.receipt', ['confirmation', $paymentId], false))
            ->assertNotFound();

        $applicant = new User(['mat_id' => 'MAT2600002', 'email' => 'sam@example.com', 'user_type' => 'user']);
        $applicant->id = $userId;
        $this->app['auth']->forgetGuards();
        $this->actingAs($applicant, 'web')
            ->get(route('payment-history.index', [], false))
            ->assertForbidden();
    }

    public function test_applicant_sees_only_own_payment_history_and_receipts(): void
    {
        $applicantId = DB::table('users')->insertGetId([
            'mat_id' => 'MAT2600003',
            'first_name' => 'Alex',
            'last_name' => 'Applicant',
            'email' => 'alex@example.com',
            'user_type' => 'user',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherUserId = DB::table('users')->insertGetId([
            'mat_id' => 'MAT2600004',
            'first_name' => 'Other',
            'last_name' => 'Applicant',
            'email' => 'other@example.com',
            'user_type' => 'user',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $applicationId = DB::table('applications')->insertGetId([
            'application_id' => 'MAT2600003',
            'application_type' => 'Matric Science',
            'status' => 'Admitted',
            'email' => 'alex@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'user_id' => $applicantId,
            'transaction_id' => 'own-app-transaction',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'OWN-APP-REF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('confirmation_fee_payments')->insert([
            'application_id' => $applicationId,
            'user_id' => $applicantId,
            'transaction_id' => 'own-conf-transaction',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'OWN-CONF-REF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'user_id' => $otherUserId,
            'transaction_id' => 'other-transaction',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
            'reference' => 'OTHER-REF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $applicant = new User(['mat_id' => 'MAT2600003', 'email' => 'alex@example.com', 'user_type' => 'user']);
        $applicant->id = $applicantId;
        $this->actingAs($applicant);

        $this->get(route('my-payment-history.index', [], false))
            ->assertOk()
            ->assertSee('Your application, confirmation, and school fee payments')
            ->assertDontSee('Academic session')
            ->assertSee(route('my-payment-history.index'))
            ->assertSee('OWN-APP-REF')
            ->assertSee('OWN-CONF-REF')
            ->assertDontSee('OTHER-REF');

        $this->getJson(route('my-payment-history.index', ['search' => 'OTHER-REF'], false), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('my-payment-history.index', ['search' => 'OWN-CONF'], false), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertJsonPath('total', 1);
        $confirmationPaymentId = DB::table('confirmation_fee_payments')->where('reference', 'OWN-CONF-REF')->value('id');
        $otherPaymentId = DB::table('payments')->where('reference', 'OTHER-REF')->value('id');
        $this->get(route('my-payment-history.receipt', ['confirmation', $confirmationPaymentId], false))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('my-payment-history.receipt', ['application', $otherPaymentId], false))
            ->assertNotFound();
    }

    public function test_search_paginates_results_and_numbers_rows_across_pages(): void
    {
        $userId = DB::table('users')->insertGetId([
            'mat_id' => 'SEARCH001', 'first_name' => 'Ada', 'last_name' => 'Lovelace',
            'email' => 'ada@example.com', 'user_type' => 'user',
            'academic_session_id' => $this->activeSessionId,
        ]);
        for ($i = 1; $i <= 26; $i++) {
            DB::table('payments')->insert([
                'user_id' => $userId, 'amount' => 10000, 'currency' => 'NGN',
                'status' => 'success', 'reference' => 'SEARCH-' . $i,
                'transaction_id' => 'transaction-' . $i, 'created_at' => now(),
            ]);
        }
        DB::table('payments')->insert([
            'user_id' => $userId, 'amount' => 10000, 'currency' => 'NGN',
            'status' => 'pending', 'reference' => 'PENDING-SEARCH', 'created_at' => now(),
        ]);
        $this->actingAs($this->adminUser(), 'admin');
        $url = route('payment-history.index', [
            'search' => 'ada lovelace', 'type' => 'application', 'status' => 'success', 'page' => 2,
        ], false);
        $this->get($url)->assertOk()
            ->assertSee('<td class="serial-number">26</td>', false)
            ->assertSee('Showing 26 to 26 of 26 transactions')
            ->assertDontSee('PENDING-SEARCH');
        $response = $this->getJson($url, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('total', 26);
        $this->assertStringContainsString('<td class="serial-number">26</td>', $response->json('html'));
        $this->assertStringContainsString('search=ada', $response->json('html'));
        $this->getJson(route('payment-history.index', ['search' => 'no-match'], false), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertJsonPath('total', 0);
    }

    public function test_history_is_available_before_the_tuition_table_is_created(): void
    {
        Schema::drop('tuition_payments');
        $applicant = User::create([
            'mat_id' => 'MAT2600005', 'email' => 'applicant@example.com', 'user_type' => 'user',
            'academic_session_id' => $this->activeSessionId,
        ]);
        $applicationId = DB::table('applications')->insertGetId([
            'application_id' => $applicant->mat_id, 'email' => $applicant->email, 'status' => 'Admitted',
            'academic_session_id' => $this->activeSessionId,
        ]);
        $payment = [
            'user_id' => $applicant->id, 'amount' => 10000, 'currency' => 'NGN', 'status' => 'success',
        ];
        DB::table('payments')->insert($payment + ['reference' => 'APPLICATION-BEFORE-TUITION']);
        DB::table('confirmation_fee_payments')->insert($payment + [
            'application_id' => $applicationId, 'reference' => 'CONFIRMATION-BEFORE-TUITION',
        ]);

        foreach (['payment-history' => $this->adminUser(), 'my-payment-history' => $applicant] as $route => $user) {
            $this->app['auth']->forgetGuards();
            $this->actingAs($user, $user instanceof AdminUser ? 'admin' : 'web');
            $this->get(route($route . '.index', [], false))->assertOk()
                ->assertSee('APPLICATION-BEFORE-TUITION')
                ->assertSee('CONFIRMATION-BEFORE-TUITION');
            $this->getJson(route($route . '.index', ['type' => 'tuition'], false), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])->assertOk()->assertJsonPath('total', 0);
            $this->get(route($route . '.receipt', ['tuition', 1], false))->assertNotFound();
        }
    }

    private function adminUser(): AdminUser
    {
        $admin = new AdminUser(['email' => 'admin@example.com', 'user_type' => AdminUser::FULL_ADMIN_TYPE]);
        $admin->id = 99;

        return $admin;
    }
}
