<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdminUser;
use App\Models\Application;
use App\Models\ConfirmationFeePayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMenuAccessTest extends TestCase
{
    private AdminUser $fullAdmin;
    private AcademicSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);

        $this->session = AcademicSession::create(['start_year' => 2026, 'end_year' => 2027, 'is_active' => true]);
        $this->fullAdmin = AdminUser::factory()->create();
    }

    public function test_full_admin_can_create_staff_with_access_to_only_the_selected_menu(): void
    {
        $response = $this->actingAs($this->fullAdmin, 'admin')->get('/admin-users')->assertOk()->assertSee('Add Admin')->assertSee('Full access')
            ->assertSee('data-bs-target="#portalSidebar"', false)
            ->assertSee('aria-controls="enrollment-menu-portal"', false)
            ->assertSeeInOrder(['id="user-menu-portal"', 'href="' . route('admin-users.index') . '"', 'href="' . route('users.index') . '"'], false);
        $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Main navigation"'));
        $this->get('/admin-users/create')->assertOk()->assertSee('Menu access')
            ->assertSee('value="admin.student-id-cards"', false)->assertSee('Student ID Cards');
        $staff = $this->createStaff(['admin.admissions']);
        $this->assertTrue(Hash::check('staff-password', $staff->password));
        $this->assertDatabaseMissing('users', ['email' => $staff->email]);
        $this->get('/admin-users')->assertOk()->assertSee($staff->email)
            ->assertSee('href="' . route('admin-users.edit', $staff) . '"', false)
            ->assertSee('action="' . route('admin-users.destroy', $staff) . '"', false)
            ->assertDontSee('action="' . route('admin-users.destroy', $this->fullAdmin) . '"', false);

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['login' => $staff->email, 'password' => 'staff-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($staff, 'admin');
        $this->assertGuest('web');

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
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.admissions']);
        $this->get('/admin-users/' . $staff->id . '/edit')->assertOk()->assertSee('Edit admin account');
        $this->patchJson('/admin-users/' . $staff->id, ['menus' => ['admin-users']])
            ->assertUnprocessable()->assertJsonValidationErrors('menus.0');
        $this->patchJson('/admin-users/' . $this->fullAdmin->id, ['menus' => []])->assertNotFound();
        $this->patch('/admin-users/' . $staff->id, ['menus' => ['admin.applicants', 'admin.settings']])->assertRedirect('/admin-users');

        $this->actingAs($staff->fresh(), 'admin');
        $this->get('/admissions')->assertForbidden();
        $this->get('/applicants')->assertOk();
        $this->get('/admin/registration-settings')->assertOk();

        $this->actingAs($this->fullAdmin, 'admin')->patch('/admin-users/' . $staff->id, [])->assertRedirect('/admin-users');
        $this->actingAs($staff->fresh(), 'admin')->get('/applicants')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard access.');
    }

    public function test_full_admin_can_edit_a_migrated_staff_account_and_optionally_change_its_password(): void
    {
        $legacyStaff = User::factory()->create([
            'id' => $this->fullAdmin->id + 1,
            'user_type' => AdminUser::STAFF_ADMIN_TYPE,
        ]);
        $staff = AdminUser::factory()->create([
            'id' => $legacyStaff->id,
            'user_type' => AdminUser::STAFF_ADMIN_TYPE,
            'email' => $legacyStaff->email,
            'password' => $legacyStaff->password,
            'login_name' => $legacyStaff->mat_id,
            'remember_token' => 'staff-remember-token',
        ]);
        Password::broker('admins')->createToken($staff);
        $url = route('admin-users.update', $staff, false);

        $this->actingAs($this->fullAdmin, 'admin')->get(route('admin-users.edit', $staff, false))
            ->assertOk()->assertSee('value="' . $staff->email . '"', false)->assertSee('New password (optional)');
        $this->patch($url, ['first_name' => 'Updated', 'last_name' => 'Staff', 'email' => $staff->email, 'password' => ''])
            ->assertRedirect('/admin-users')->assertSessionHasNoErrors();
        $this->assertSame('Updated Staff', $staff->fresh()->full_name);
        $this->assertSame($staff->password, $staff->fresh()->password);
        $this->assertSame($staff->remember_token, $staff->fresh()->remember_token);

        $this->patchJson($url, ['password' => 'different-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->patchJson($url, ['email' => $this->fullAdmin->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patch($url, [
            'email' => 'updated-staff@example.test',
            'password' => 'different-password',
            'password_confirmation' => 'different-password',
            'menus' => ['admin.admissions'],
        ])->assertRedirect('/admin-users')->assertSessionHasNoErrors();

        $updated = $staff->fresh();
        $this->assertSame('updated-staff@example.test', $updated->email);
        $this->assertTrue(Hash::check('different-password', $updated->password));
        $this->assertNull($updated->email_verified_at);
        $this->assertNull($updated->remember_token);
        $this->assertSame($legacyStaff->mat_id, $updated->login_name);
        $this->assertTrue($updated->canAccessAdminMenu('admin.admissions'));
        $this->assertSame($legacyStaff->email, $legacyStaff->fresh()->email);
        $this->assertDatabaseMissing('admin_password_resets', ['email' => $legacyStaff->email]);

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['login' => $updated->email, 'password' => 'different-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($updated, 'admin');
    }

    public function test_only_full_admins_can_delete_staff_accounts_and_applicant_records_are_preserved(): void
    {
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.admissions']);
        $applicant = User::factory()->create(['id' => $staff->id]);
        $role = Role::findOrCreate('test-role', 'web');
        $staff->assignRole($role);
        $applicant->assignRole($role);
        $applicant->givePermissionTo(Permission::findByName('admin.admissions', 'web'));
        Password::broker('admins')->createToken($staff);
        Password::broker('users')->createToken($applicant);
        $url = route('admin-users.destroy', $staff, false);

        $this->patchJson($url, ['email' => $applicant->email])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->deleteJson(route('admin-users.destroy', $this->fullAdmin, false))->assertNotFound();
        $this->actingAs($staff, 'admin')->deleteJson($url)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($applicant, 'web')->deleteJson($url)->assertForbidden();
        $this->actingAs($this->fullAdmin, 'admin')->delete($url)
            ->assertRedirect('/admin-users')->assertSessionHas('success', 'Admin account deleted.');

        $this->assertDatabaseMissing('admin_users', ['id' => $staff->id]);
        $this->assertDatabaseHas('admin_users', ['id' => $this->fullAdmin->id]);
        $this->assertDatabaseHas('users', ['id' => $applicant->id, 'email' => $applicant->email]);
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $staff->id, 'model_type' => AdminUser::class]);
        $this->assertDatabaseMissing('model_has_permissions', ['model_id' => $staff->id, 'model_type' => AdminUser::class]);
        $this->assertTrue($applicant->fresh()->hasRole($role));
        $this->assertDatabaseHas('model_has_permissions', ['model_id' => $applicant->id, 'model_type' => User::class]);
        $this->assertDatabaseMissing('admin_password_resets', ['email' => $staff->email]);
        $this->assertDatabaseHas('password_resets', ['email' => $applicant->email]);

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['login' => $staff->email, 'password' => 'staff-password'])->assertSessionHasErrors('login');
        $this->app['auth']->forgetGuards();
        $this->withSession([Auth::guard('admin')->getName() => $staff->id])->get('/dashboard')->assertRedirect('/login');
    }

    public function test_new_staff_can_have_dashboard_access_only(): void
    {
        $this->actingAs($this->fullAdmin, 'admin')->get('/admin-users/create')->assertOk()->assertSee('Menu access (optional)');

        foreach (['omitted' => [], 'empty' => ['menus' => []], 'null' => ['menus' => null]] as $option => $menus) {
            $email = $option . '@example.test';
            $this->post('/admin-users', $menus + [
                'first_name' => 'Dashboard', 'last_name' => 'Admin', 'email' => $email,
                'password' => 'staff-password', 'password_confirmation' => 'staff-password',
            ])->assertRedirect('/admin-users')->assertSessionHasNoErrors();

            $staff = AdminUser::where('email', $email)->firstOrFail();
            $this->assertSame(AdminUser::STAFF_ADMIN_TYPE, $staff->user_type);
            $this->assertSame([], $staff->adminMenus());
            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        $this->actingAs($staff, 'admin')->get('/dashboard')->assertOk()->assertSee('Dashboard access.');
        $this->get('/admin/registration-settings')->assertForbidden();
    }

    public function test_failed_menu_save_returns_to_the_form_and_rolls_back_the_account(): void
    {
        DB::unprepared("CREATE TRIGGER reject_staff_permission BEFORE INSERT ON model_has_permissions
            BEGIN SELECT RAISE(ABORT, 'Test permission save failure'); END");

        $this->actingAs($this->fullAdmin, 'admin')->from('/admin-users/create')->post('/admin-users', [
            'first_name' => 'Failed', 'last_name' => 'Admin', 'email' => 'failed-admin@example.test',
            'password' => 'staff-password', 'password_confirmation' => 'staff-password',
            'menus' => ['admin.settings'],
        ])->assertRedirect('/admin-users/create')->assertSessionHas('error')->assertSessionMissing('_old_input.password');

        $this->assertDatabaseMissing('admin_users', ['email' => 'failed-admin@example.test']);
        $this->assertDatabaseMissing('permissions', ['name' => 'admin.settings']);
    }

    public function test_permission_management_rejects_unknown_permissions_without_changing_assignments(): void
    {
        $role = Role::findOrCreate('test-role', 'web');
        $this->actingAs($this->fullAdmin, 'admin')->post('/permission', ['title' => 'test-permission'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $permission = Permission::findByName('test-permission', 'web');

        $this->put('/role-permission-update', ['permission' => [$role->name => [$permission->id]]])
            ->assertRedirect('/role-permission')->assertSessionHasNoErrors();
        $this->putJson('/role-permission-update', ['permission' => [$role->name => [$permission->id + 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('permission');

        $this->assertSame([$permission->id], $role->fresh()->permissions->modelKeys());
    }

    public function test_invalid_applicant_edits_return_validation_errors(): void
    {
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $this->createApplicantRecord($applicant);

        $this->actingAs($this->fullAdmin, 'admin');
        foreach (['first_name' => '', 'email' => $this->fullAdmin->email, 'mat_id' => 'MAT-EDITED'] as $column => $value) {
            $this->postJson('/users/inline-update', ['id' => $applicant->id, 'column' => $column, 'value' => $value])
                ->assertUnprocessable()->assertJsonValidationErrors('value');
            $this->assertSame($applicant->{$column}, $applicant->fresh()->{$column});
        }
    }

    public function test_legacy_application_links_work_for_the_applicant_without_school_history(): void
    {
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $application = $this->createApplicantRecord($applicant);

        $this->actingAs($applicant)->get('/application/slip')->assertRedirect('/applications/' . $application->id . '/acknowledgment');
        $this->get('/application-preview/' . $application->id)->assertOk()->assertSee($applicant->mat_id);
        $this->actingAs(User::factory()->create())->get('/application-preview/' . $application->id)->assertNotFound();
    }

    public function test_users_menu_access_only_allows_managing_applicant_accounts(): void
    {
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.users']);
        $applicant = User::factory()->create(['id' => $staff->id, 'academic_session_id' => $this->session->id]);

        $this->actingAs($staff, 'admin')->getJson('/users', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.id', $applicant->id);
        $this->get('/users')->assertOk()
            ->assertSee('id="user-menu-portal"', false)
            ->assertDontSee('href="' . route('admin-users.index') . '"', false);
        $this->postJson('/users/inline-update', ['id' => $applicant->id, 'column' => 'first_name', 'value' => 'Updated'])->assertOk();
        $this->assertSame('Updated', $applicant->fresh()->first_name);
        $this->assertSame($staff->first_name, $staff->fresh()->first_name);
        $this->postJson('/users/inline-update', ['id' => $this->fullAdmin->id, 'column' => 'plain_password', 'value' => 'changed'])
            ->assertNotFound();
        $this->deleteJson('/users/' . $this->fullAdmin->id)->assertNotFound();
        $this->patchJson('/admin-users/' . $staff->id, ['menus' => ['admin.settings']])->assertForbidden();
        $this->putJson('/role-permission-update', [])->assertForbidden();
        $this->postJson('/academic-sessions/create', ['start_year' => 2027])->assertForbidden();
        $this->deleteJson('/users/by-session', ['academic_session_id' => $this->session->id])
            ->assertOk()->assertJsonPath('count', 1);
        $this->assertDatabaseMissing('users', ['id' => $applicant->id]);
        $this->assertDatabaseHas('admin_users', ['id' => $staff->id]);
    }

    public function test_staff_cannot_open_application_records_from_an_unassigned_section(): void
    {
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.applicants']);
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $application = $this->createApplicantRecord($applicant);

        $this->actingAs($staff, 'admin')->getJson('/applicant/' . $application->id . '/details')->assertOk();
        $this->postJson('/applicants/' . $application->id . '/update-status', ['status' => 'Admitted'])->assertOk();
        $this->postJson('/applicants/admit-all', ['academic_session_id' => $this->session->id])
            ->assertOk()->assertJsonPath('count', 0);
        $this->getJson('/applicant/' . $application->id . '/details')->assertNotFound();
        $this->get('/applications/' . $application->id . '/acknowledgment')->assertForbidden();
        $this->postJson('/admissions/' . $application->id . '/confirm')->assertForbidden();
        $this->assertSame('Admitted', $application->fresh()->status);
    }

    public function test_student_id_card_access_is_independent_from_confirmation_access(): void
    {
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.student-id-cards']);
        $this->get(route('admin-users.edit', $staff, false))->assertOk()
            ->assertSee('value="admin.student-id-cards"', false);

        $this->actingAs($staff, 'admin')->get('/dashboard')->assertOk()
            ->assertSee('href="' . route('student-id-cards.index') . '"', false)
            ->assertDontSee('href="' . route('confirmations.index') . '"', false);
        $this->get('/student-id-cards')->assertOk();
        $this->get('/confirmations')->assertForbidden();

        $this->actingAs($this->fullAdmin, 'admin')
            ->patch(route('admin-users.update', $staff, false), ['menus' => ['admin.confirmations']])
            ->assertRedirect('/admin-users');
        $this->actingAs($staff->fresh(), 'admin')->get('/confirmations')->assertOk();
        $this->get('/student-id-cards')->assertForbidden();
    }

    public function test_migration_preserves_existing_confirmation_staff_id_card_access(): void
    {
        $this->actingAs($this->fullAdmin, 'admin');
        $staff = $this->createStaff(['admin.confirmations']);
        $other = AdminUser::factory()->create(['user_type' => AdminUser::STAFF_ADMIN_TYPE]);
        $applicant = User::factory()->create();
        $applicant->givePermissionTo(Permission::findByName('admin.confirmations', 'web'));

        $migration = require database_path('migrations/2026_12_19_000002_separate_student_id_card_permission.php');
        $migration->up();
        $migration->up();
        $this->assertTrue($staff->fresh()->canAccessAdminMenu('admin.student-id-cards'));
        $this->assertFalse($other->fresh()->canAccessAdminMenu('admin.student-id-cards'));
        $this->assertFalse($applicant->fresh()->hasDirectPermission('admin.student-id-cards'));
        $this->actingAs($staff->fresh(), 'admin')->get('/student-id-cards')->assertOk();
        $this->get('/confirmations')->assertOk();
    }

    public function test_student_id_cards_require_confirmation_and_follow_the_viewed_session(): void
    {
        $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
        $admitted = $this->createApplicantRecord($applicant, 'Admitted');
        $pending = $this->createApplicantRecord(User::factory()->create(['academic_session_id' => $this->session->id]));
        $oldSession = AcademicSession::create(['start_year' => 2025, 'end_year' => 2026, 'is_active' => false]);
        $oldStudent = $this->createApplicantRecord(User::factory()->create(['academic_session_id' => $oldSession->id]), 'Confirmed');
        $printUrl = route('student-id-cards.print', $admitted->id, false);

        $this->actingAs($this->fullAdmin, 'admin')->get('/student-id-cards')->assertOk()->assertSee('No confirmed students found.');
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
            ->assertSee('S/N')
            ->assertSee('<td>1</td>', false)
            ->assertSee($admitted->application_id)->assertSee($studentNumber)
            ->assertDontSee($pending->application_id)->assertDontSee($oldStudent->application_id);
        $this->get($printUrl)->assertOk()
            ->assertSee('Print ID Card')->assertSee($applicant->full_name)
            ->assertSee($studentNumber)->assertSee($this->session->label);

        $staff = $this->createStaff(['admin.student-id-cards']);
        $this->actingAs($staff, 'admin')->get('/student-id-cards')->assertOk()->assertSee($admitted->application_id);
        $this->get($printUrl)->assertOk();

        Setting::setSetting('viewing_academic_session_id', $oldSession->id, 'integer');
        $this->get('/student-id-cards')->assertOk()
            ->assertSee($oldStudent->application_id)->assertDontSee($admitted->application_id);
        $this->get($printUrl)->assertNotFound();
        $this->get(route('student-id-cards.print', $oldStudent->id, false))->assertOk()->assertSee($oldSession->label);

        $this->app['auth']->forgetGuards();
        $this->actingAs($applicant, 'web')->get('/student-id-cards')->assertForbidden();
        $this->get(route('student-id-cards.print', $oldStudent->id, false))->assertForbidden();
    }

    public function test_student_id_card_serial_numbers_continue_across_pages(): void
    {
        for ($index = 0; $index < 26; $index++) {
            $applicant = User::factory()->create(['academic_session_id' => $this->session->id]);
            $this->createApplicantRecord($applicant, 'Confirmed');
        }

        $this->actingAs($this->fullAdmin, 'admin')
            ->get('/student-id-cards?page=2')
            ->assertOk()
            ->assertSee('<td>26</td>', false);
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

    private function createStaff(array $menus): AdminUser
    {
        $this->post('/admin-users', [
            'first_name' => 'Staff',
            'last_name' => 'Admin',
            'email' => 'staff@example.test',
            'password' => 'staff-password',
            'password_confirmation' => 'staff-password',
            'menus' => $menus,
        ])->assertRedirect('/admin-users')->assertSessionHasNoErrors();

        $staff = AdminUser::where('email', 'staff@example.test')->firstOrFail();
        $this->assertSame(AdminUser::STAFF_ADMIN_TYPE, $staff->user_type);
        $this->assertSame($menus, array_keys($staff->adminMenus()));

        return $staff;
    }
}
