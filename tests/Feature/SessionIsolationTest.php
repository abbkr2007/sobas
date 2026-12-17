<?php

namespace Tests\Feature;

use App\Mail\ApplicantAdmittedMail;
use App\Models\AcademicSession;
use App\Models\AdminUser;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use App\Services\AcademicSessionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;
use Yajra\DataTables\Utilities\Request as DataTablesRequest;

class SessionIsolationTest extends TestCase
{
    use \Tests\Support\SessionFixtures;

    private $current;
    private $previous;

    protected function setUp(): void
    {
        parent::setUp();
        // These tests send multiple HTTP requests through the same application instance.
        $this->app->bind('datatables.request', DataTablesRequest::class);
        config(['app.url' => 'http://localhost', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['mat_id', 'first_name', 'last_name', 'email', 'phone_number', 'plain_password', 'password'] as $column) {
                $table->string($column)->nullable();
            }
            $table->string('user_type')->default('user');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->timestamps();
        });
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            foreach (['application_id', 'application_type', 'surname', 'firstname', 'middlename', 'email', 'gender', 'state', 'lga', 'photo', 'confirmation_number'] as $column) {
                $table->string($column)->nullable();
            }
            $table->string('status')->default('Pending');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_09_26_000001_create_confirmation_fee_payments_table.php'))->up();
        $this->setUpSessionFixtures();
        $this->current = AcademicSession::where('start_year', 2026)->first();
        $this->previous = AcademicSession::create(['start_year' => 2025, 'end_year' => 2026, 'is_active' => false]);
        $this->actingAs(new AdminUser(['email' => 'admin@example.test', 'user_type' => AdminUser::FULL_ADMIN_TYPE]), 'admin');
    }

    private function applicant(AcademicSession $session, string $status, string $serial): Application
    {
        return Application::create([
            'application_id' => 'MAT' . substr($session->start_year, -2) . $serial,
            'academic_session_id' => $session->id, 'status' => $status,
            'surname' => 'Applicant' . $session->start_year,
            'email' => 'applicant@example.test', 'application_type' => 'Matric Science',
        ]);
    }

    public function test_lists_exports_search_and_programmes_follow_settings_not_url_year(): void
    {
        foreach (['applicants' => 'Pending', 'admissions' => 'Admitted', 'confirmations' => 'Confirmed'] as $page => $status) {
            $new = $this->applicant($this->current, $status, (string) (100 + strlen($page)));
            $old = $this->applicant($this->previous, $status, (string) (100 + strlen($page)));
            if ($page === 'confirmations') {
                $new->update(['confirmation_number' => '2610001']);
                $old->update(['confirmation_number' => '2510001']);
            }
            foreach ([$this->current, $this->previous] as $selected) {
                Setting::setSetting('viewing_academic_session_id', $selected->id, 'integer');
                $expected = $selected->id === $this->current->id ? $new : $old;
                $hidden = $selected->id === $this->current->id ? $old : $new;
                $params = ['year' => 1999, 'session_id' => 'all', 'fee_status' => 'unpaid'];
                $this->getJson(route($page . '.index', $params, false), ['X-Requested-With' => 'XMLHttpRequest'])
                    ->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.application_id', $expected->application_id);
                if ($page === 'confirmations') {
                    $this->getJson(route($page . '.index', $params, false), ['X-Requested-With' => 'XMLHttpRequest'])
                        ->assertOk()->assertJsonPath('data.0.confirmation_number', $expected->confirmation_number);
                }
                $search = [
                    'search' => ['value' => $hidden->application_id],
                    'columns' => [['data' => 'application_id', 'name' => 'application_id', 'searchable' => 'true']],
                ];
                $this->getJson(route($page . '.index', $params + $search, false), ['X-Requested-With' => 'XMLHttpRequest'])
                    ->assertOk()->assertJsonPath('recordsFiltered', 0);
                $response = $this->get(route($page . '.export', $params, false))->assertOk();
                $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));
                $export = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
                $this->assertStringContainsString($expected->application_id, $export);
                $this->assertStringNotContainsString($hidden->application_id, $export);
                $this->get(route($page . '.index', [], false))->assertOk()->assertDontSee('yearFilter')->assertSee($selected->label);
            }
        }
    }

    public function test_enrollment_lists_search_by_applicant_name(): void
    {
        $params = [
            'fee_status' => 'unpaid',
            'search' => ['value' => 'bELLo MAR'],
            'columns' => [
                ['data' => 'application_id', 'name' => 'application_id', 'searchable' => 'true'],
                ['data' => 'full_name', 'name' => 'full_name', 'searchable' => 'true'],
            ],
        ];

        foreach (['applicants' => 'Pending', 'admissions' => 'Admitted', 'confirmations' => 'Confirmed'] as $page => $status) {
            $serial = (string) (100 + strlen($page));
            $match = $this->applicant($this->current, $status, $serial);
            $match->update(['firstname' => 'Maryam', 'surname' => 'Bello']);
            $previous = $this->applicant($this->previous, $status, $serial);
            $previous->update(['firstname' => 'Maryam', 'surname' => 'Bello']);
            $other = $this->applicant($this->current, $status, '2' . $serial);
            $other->update(['firstname' => 'Maryam', 'surname' => 'Yusuf']);

            $this->getJson(route($page . '.index', $params, false), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()
                ->assertJsonPath('recordsTotal', 2)
                ->assertJsonPath('recordsFiltered', 1)
                ->assertJsonPath('data.0.application_id', $match->application_id);
        }
    }

    public function test_full_admin_applications_default_to_all_statuses_and_allow_status_filtering(): void
    {
        $pending = $this->applicant($this->current, 'Pending', '00201');
        $admitted = $this->applicant($this->current, 'Admitted', '00202');
        $confirmed = $this->applicant($this->current, 'Confirmed', '00203');

        $this->get(route('applicants.index', [], false))->assertOk()
            ->assertSee('All statuses')
            ->assertSee('Status');

        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->getJson(route('applicants.index', [], false), $headers)->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('recordsTotal', 3);

        $this->getJson(route('applicants.index', ['status' => 'Admitted'], false), $headers)->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.application_id', $admitted->application_id);

        $export = $this->get(route('applicants.export', [], false))->assertOk()->streamedContent();
        foreach ([$pending, $admitted, $confirmed] as $application) {
            $this->assertStringContainsString($application->application_id, $export);
        }
    }

    public function test_bulk_admit_only_changes_pending_applications_in_the_selected_session(): void
    {
        Mail::fake();
        $pendingOne = $this->applicant($this->current, 'Pending', '00101');
        $pendingTwo = $this->applicant($this->current, 'Pending', '00102');
        $alreadyAdmitted = $this->applicant($this->current, 'Admitted', '00103');
        $confirmed = $this->applicant($this->current, 'Confirmed', '00104');
        $otherSession = $this->applicant($this->previous, 'Pending', '00105');
        $url = route('applicants.admit-all', [], false);

        $this->get(route('applicants.index', [], false))->assertOk()
            ->assertSee($this->current->label)->assertSee('Admit all pending')
            ->assertSee('aria-expanded="false" aria-controls="enrollment-menu-portal"', false)
            ->assertDontSee('portal-nav__nested show', false);
        $this->postJson($url, ['academic_session_id' => $this->current->id])
            ->assertOk()->assertJsonPath('count', 2)
            ->assertJsonPath('emails_sent', 2)->assertJsonPath('email_failures', 0);

        $this->assertSame('Admitted', $pendingOne->fresh()->status);
        $this->assertSame('Admitted', $pendingTwo->fresh()->status);
        $this->assertSame('Admitted', $alreadyAdmitted->fresh()->status);
        $this->assertSame('Confirmed', $confirmed->fresh()->status);
        $this->assertSame('Pending', $otherSession->fresh()->status);
        Mail::assertSent(ApplicantAdmittedMail::class, 2);
        Mail::assertSent(ApplicantAdmittedMail::class, function ($mail) use ($pendingOne) {
            return $mail->application->id === $pendingOne->id;
        });
        Mail::assertSent(ApplicantAdmittedMail::class, function ($mail) use ($pendingTwo) {
            return $mail->application->id === $pendingTwo->id;
        });

        Setting::setSetting('viewing_academic_session_id', $this->previous->id, 'integer');
        $this->postJson($url, ['academic_session_id' => $this->current->id])->assertStatus(409);
        $this->assertSame('Pending', $otherSession->fresh()->status);
    }

    public function test_bulk_admit_reports_missing_applicant_email(): void
    {
        Mail::fake();
        $applicant = $this->applicant($this->current, 'Pending', '00106');
        $applicant->update(['email' => null]);

        $this->postJson(route('applicants.admit-all', [], false), [
            'academic_session_id' => $this->current->id,
        ])->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('emails_sent', 0)
            ->assertJsonPath('email_failures', 1)
            ->assertJsonPath('message', '1 pending application admitted; 0 admission emails sent. 1 email failed; check the application logs.');

        $this->assertSame('Admitted', $applicant->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_dashboard_and_users_switch_without_changing_registration(): void
    {
        $this->applicant($this->current, 'Pending', '00001');
        $this->applicant($this->previous, 'Pending', '00001');
        $this->applicant($this->previous, 'Admitted', '00002');
        $listedUser = User::create([
            'mat_id' => 'MAT2500001',
            'academic_session_id' => $this->previous->id,
            'first_name' => 'Amina',
            'last_name' => 'Bello',
        ]);
        $this->get(route('dashboard', [], false))->assertOk()->assertViewHas('currentSessionApplicationCount', 1);
        Setting::setSetting('viewing_academic_session_id', $this->previous->id, 'integer');
        $this->get(route('dashboard', [], false))->assertOk()
            ->assertViewHas('currentSessionApplicationCount', 2)->assertViewHas('sessionTodayCount', 2)->assertViewHas('sessionUserCount', 1);
        $this->getJson(route('users.index', ['academic_session_id' => $this->current->id], false), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.DT_RowIndex', 1)
            ->assertJsonPath('data.0.id', $listedUser->id)
            ->assertJsonPath('data.0.mat_id', 'MAT2500001');
        $exportUrl = route('users.export', ['academic_session_id' => $this->previous->id]);
        $this->get(route('users.index', [], false))
            ->assertOk()
            ->assertSee('Users')
            ->assertSee('S/N')
            ->assertSee('href="' . $exportUrl . '"', false)
            ->assertDontSee('User Management');
        $export = $this->get($exportUrl)->assertDownload('users_2025_2026.csv')->streamedContent();
        $this->assertStringContainsString('MAT2500001,2025/2026,Amina,Bello,', $export);
        $this->assertSame($this->current->id, app(AcademicSessionService::class)->current()->id);
        $this->assertStringStartsWith('MAT26', User::generateMatId());
    }

    public function test_outside_session_actions_and_bulk_deletion_are_blocked(): void
    {
        $old = $this->applicant($this->previous, 'Admitted', '00001');
        $this->postJson(route('admissions.programme', $old->id, false), ['programme' => 'Remedial Science'])->assertNotFound();
        $this->postJson(route('admissions.confirm', $old->id, false))->assertNotFound()->assertJson(['success' => false]);
        $this->assertSame('Admitted', $old->fresh()->status);
        $user = User::create(['mat_id' => 'MAT2500001', 'academic_session_id' => $this->previous->id]);
        $this->deleteJson(route('users.destroy-by-session', [], false), ['academic_session_id' => $this->previous->id])->assertStatus(409);
        $this->assertNotNull($user->fresh());
        $this->get(route('users.export', ['academic_session_id' => $this->previous->id], false))->assertStatus(409);
    }

    public function test_settings_separate_viewing_registration_and_historical_session_creation(): void
    {
        $this->post(route('admin.registration.update', [], false), [
            'registration_open' => 1, 'registration_closed_message' => 'Closed',
            'application_fee_naira' => 10000, 'administration_fee_naira' => 1000, 'confirmation_fee_naira' => 10000,
            'academic_session_id' => $this->current->id, 'viewing_academic_session_id' => $this->previous->id,
            'new_session_start_year' => 2024,
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->current->id, app(AcademicSessionService::class)->current()->id);
        $this->assertSame($this->previous->id, app(AcademicSessionService::class)->viewing()->id);
        $this->assertFalse(AcademicSession::where('start_year', 2024)->first()->is_active);
        $this->get(route('admin.registration.index', [], false))->assertOk()->assertSee('Session to view and manage');
    }

    public function test_missing_selected_session_never_falls_back_to_all_records(): void
    {
        $this->applicant($this->current, 'Pending', '00001');
        Setting::setSetting('viewing_academic_session_id', 99999, 'integer');
        $this->getJson(route('applicants.index', [], false), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('recordsTotal', 0);
        $this->get(route('dashboard', [], false))->assertOk()->assertViewHas('currentSessionApplicationCount', 0);
    }
}
