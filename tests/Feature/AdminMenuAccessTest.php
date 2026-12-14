<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\ConfirmationFeePayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminMenuAccessTest extends TestCase
{
    private User $fullAdmin;
    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);

        $this->session = AcademicSession::create(['start_year' => 2026, 'end_year' => 2027, 'is_active' => true]);
        $this->fullAdmin = User::factory()->create([
            'user_type' => 'admin',
            'mat_id' => null,
            'academic_session_id' => $this->session->id,
        ]);
    }

    public function test_full_admin_can_create_staff_with_access_to_only_the_selected_menu(): void
    {
        $response = $this->actingAs($this->fullAdmin)->get('/admin-users')->assertOk()->assertSee('Add Admin')->assertSee('Full access')
            ->assertSee('data-bs-target="#portalSidebar"', false)
            ->assertSee('aria-controls="enrollment-menu-portal"', false)
            ->assertSeeInOrder(['id="user-menu-portal"', 'href="' . route('admin-users.index') . '"', 'href="' . route('users.index') . '"'], false);
        $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Main navigation"'));
        $this->get('/admin-users/create')->assertOk()->assertSee('Menu access');
        $staff = $this->createStaff(['admin.admissions']);
        $this->assertTrue(Hash::check('staff-password', $staff->password));
        $this->assertNull($staff->plain_password);
        $this->assertNull($staff->academic_session_id);
        $this->get('/admin-users')->assertOk()->assertSee($staff->email)->assertSee('Edit access');

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['login' => $staff->email, 'password' => 'staff-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($staff);

        $this->get('/dashboard')->assertOk()
            ->assertSee('Administration dashboard')
            ->assertSee('href="' . route('admissions.index') . '"', false)
            ->assertDontSee('href="' . route('applicants.index') . '"', false)
            ->assertDontSee('href="' . route('admin-users.index') . '"', false)
            ->assertDontSee('Total Applications');

        $this->get('/admissions')->assertOk()->assertSee('Admission List')->assertDontSee('Change in Settings');
        $this->get('/admissions/export')->assertOk();
        $this->get('/applicants')->assertForbidden();
        $this->get('/applicants/export')->assertForbidden();
        $this->get('/confirmations')->assertForbidden();
        $this->get('/student-id-cards')->assertForbidden();
        $this->get('/admin/payment-history')->assertForbidden();
        $this->get('/admin/registration-settings')->assertForbidden();
        $this->get('/admin-users')->assertForbidden();
        $this->postJson('/admin-users', [])->assertForbidden();
        $this->postJson('/application-submit', [])->assertForbidden();
    }

    public function test_full_admin_can_replace_and_remove_a_staff_accounts_menu_access(): void
    {
        $this->actingAs($this->fullAdmin);
        $staff = $this->createStaff(['admin.admissions']);
        $this->get('/admin-users/' . $staff->id . '/edit')->assertOk()->assertSee('Edit admin access');
        $this->patchJson('/admin-users/' . $staff->id, ['menus' => ['admin-users']])
            ->assertUnprocessable()->assertJsonValidationErrors('menus.0');
        $this->patchJson('/admin-users/' . $this->fullAdmin->id, ['menus' => []])->assertNotFound();
        $this->patch('/admin-users/' . $staff->id, ['menus' => ['admin.applicants', 'admin.settings']])->assertRedirect('/admin-users');

        $this->actingAs($staff->fresh());
        $this->get('/admissions')->assertForbidden();
        $this->get('/applicants')->assertOk();
        $this->get('/admin/registration-settings')->assertOk();

        $this->actingAs($this->fullAdmin)->patch('/admin-users/' . $staff->id, [])->assertRedirect('/admin-users');
        $this->actingAs($staff->fresh())->get('/applicants')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard access.');
    }

    public function test_users_menu_access_only_allows_managing_applicant_accounts(): void
    {
        $this->actingAs($this->fullAdmin);
        $staff = $this->createStaff(['admin.users']);
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);

        $this->actingAs($staff)->getJson('/users', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.id', $applicant->id);
        $this->get('/users')->assertOk()
            ->assertSee('id="user-menu-portal"', false)
            ->assertDontSee('href="' . route('admin-users.index') . '"', false);
        $this->postJson('/users/inline-update', ['id' => $applicant->id, 'column' => 'first_name', 'value' => 'Updated'])->assertOk();
        $this->assertSame('Updated', $applicant->fresh()->first_name);
        $this->postJson('/users/inline-update', ['id' => $this->fullAdmin->id, 'column' => 'plain_password', 'value' => 'changed'])
            ->assertNotFound();
        $this->deleteJson('/users/' . $this->fullAdmin->id)->assertNotFound();
        $this->patchJson('/admin-users/' . $staff->id, ['menus' => ['admin.settings']])->assertForbidden();
        $this->putJson('/role-permission-update', [])->assertForbidden();
        $this->postJson('/academic-sessions/create', ['start_year' => 2027])->assertForbidden();
    }

    public function test_staff_cannot_open_application_records_from_an_unassigned_section(): void
    {
        $this->actingAs($this->fullAdmin);
        $staff = $this->createStaff(['admin.applicants']);
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $application = $this->createApplicantRecord($applicant);

        $this->actingAs($staff)->getJson('/applicant/' . $application->id . '/details')->assertOk();
        $this->postJson('/applicants/' . $application->id . '/update-status', ['status' => 'Admitted'])->assertOk();
        $this->getJson('/applicant/' . $application->id . '/details')->assertNotFound();
        $this->get('/applications/' . $application->id . '/acknowledgment')->assertForbidden();
        $this->postJson('/admissions/' . $application->id . '/confirm')->assertForbidden();
        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_student_id_cards_require_confirmation_and_follow_the_viewed_session(): void
    {
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $admitted = $this->createApplicantRecord($applicant, 'Admitted');
        $pending = $this->createApplicantRecord(User::factory()->create(['academic_session_id' => $this->session->id]));
        $oldSession = AcademicSession::create(['start_year' => 2025, 'end_year' => 2026, 'is_active' => false]);
        $oldStudent = $this->createApplicantRecord(User::factory()->create(['academic_session_id' => $oldSession->id]), 'Confirmed');
        $printUrl = route('student-id-cards.print', $admitted->id, false);

        $this->actingAs($this->fullAdmin)->get('/student-id-cards')->assertOk()->assertSee('No confirmed students found.');
        $this->get($printUrl)->assertNotFound();
        $this->get(route('student-id-cards.print', $pending->id, false))->assertNotFound();
        $this->get(route('student-id-cards.print', $oldStudent->id, false))->assertNotFound();
        $this->assertNull($admitted->fresh()->confirmation_number);

        ConfirmationFeePayment::create([
            'application_id' => $admitted->id,
            'user_id' => $applicant->id,
            'reference' => 'CONF-id-card-test',
            'amount' => 1100000,
            'currency' => 'NGN',
            'status' => 'success',
        ]);
        $this->postJson(route('admissions.confirm', $admitted->id, false))->assertOk();
        $studentNumber = $admitted->fresh()->confirmation_number;
        $this->assertNotEmpty($studentNumber);
        $this->get('/student-id-cards?search=' . $studentNumber)->assertOk()
            ->assertSee($admitted->application_id)->assertSee($studentNumber)
            ->assertDontSee($pending->application_id)->assertDontSee($oldStudent->application_id);
        $this->get($printUrl)->assertOk()
            ->assertSee('Print ID Card')->assertSee($applicant->full_name)
            ->assertSee($studentNumber)->assertSee($this->session->label);

        $staff = $this->createStaff(['admin.confirmations']);
        $this->actingAs($staff)->get('/student-id-cards')->assertOk()->assertSee($admitted->application_id);
        $this->get($printUrl)->assertOk();

        Setting::setSetting('viewing_academic_session_id', $oldSession->id, 'integer');
        $this->get('/student-id-cards')->assertOk()
            ->assertSee($oldStudent->application_id)->assertDontSee($admitted->application_id);
        $this->get($printUrl)->assertNotFound();
        $this->get(route('student-id-cards.print', $oldStudent->id, false))->assertOk()->assertSee($oldSession->label);

        $this->actingAs($applicant)->get('/student-id-cards')->assertForbidden();
        $this->get(route('student-id-cards.print', $oldStudent->id, false))->assertForbidden();
    }

    private function createApplicantRecord(User $applicant, string $status = 'Pending'): Application
    {
        return Application::create([
            'application_id' => $applicant->mat_id,
            'academic_session_id' => $applicant->academic_session_id,
            'firstname' => $applicant->first_name,
            'surname' => $applicant->last_name,
            'email' => $applicant->email,
            'phone' => '08000000000',
            'dob' => '2007-01-01',
            'gender' => 'Female',
            'state' => 'Kaduna',
            'lga' => 'Sabon Gari',
            'country' => 'Nigeria',
            'application_type' => 'Matric Science',
            'status' => $status,
        ]);
    }

    private function createStaff(array $menus): User
    {
        $this->post('/admin-users', [
            'first_name' => 'Staff',
            'last_name' => 'Admin',
            'email' => 'staff@example.test',
            'password' => 'staff-password',
            'password_confirmation' => 'staff-password',
            'menus' => $menus,
        ])->assertRedirect('/admin-users')->assertSessionHasNoErrors();

        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $this->assertSame(User::STAFF_ADMIN_TYPE, $staff->user_type);
        $this->assertSame($menus, array_keys($staff->adminMenus()));

        return $staff;
    }
}
