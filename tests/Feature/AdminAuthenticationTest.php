<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_preserves_legacy_admin_sign_in_and_permissions(): void
    {
        $legacyStaff = User::factory()->create(['user_type' => AdminUser::STAFF_ADMIN_TYPE]);
        $legacyStaff->setRememberToken('legacy-remember-token');
        $legacyStaff->save();
        $legacyFull = User::factory()->create(['user_type' => AdminUser::FULL_ADMIN_TYPE, 'mat_id' => null]);
        $legacyDemo = User::factory()->create(['user_type' => AdminUser::DEMO_ADMIN_TYPE]);
        $applicant = User::factory()->create();
        $role = Role::findOrCreate('school-staff', 'web');
        $permission = Permission::findOrCreate('admin.admissions', 'web');
        $legacyStaff->assignRole($role);
        $legacyStaff->givePermissionTo($permission);

        $migration = require database_path('migrations/2026_12_15_000002_create_admin_users_table.php');
        $migration->up();

        $this->assertDatabaseCount('admin_users', 3);
        $this->assertDatabaseCount('users', 4);
        $this->assertSame($applicant->mat_id, $applicant->fresh()->mat_id);
        $staff = AdminUser::findOrFail($legacyStaff->id);
        $this->assertSame($legacyStaff->password, $staff->password);
        $this->assertSame($legacyStaff->email, $staff->email);
        $this->assertSame($legacyStaff->mat_id, $staff->login_name);
        $this->assertTrue($staff->hasRole($role));
        $this->assertSame(['admin.admissions' => 'Admission'], $staff->adminMenus());
        $this->assertTrue(AdminUser::findOrFail($legacyFull->id)->isFullAdmin());
        $this->assertSame([], AdminUser::findOrFail($legacyDemo->id)->adminMenus());

        $web = Auth::guard('web');
        $this->assertNull($web->getProvider()->retrieveByToken($legacyStaff->id, 'legacy-remember-token'));
        $this->withSession([$web->getName() => $legacyStaff->id])->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['login' => $legacyStaff->mat_id, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($staff, 'admin');
        $this->assertGuest('web');
        $this->get('/admissions')->assertOk();
        $this->get('/admin-users')->assertForbidden();

        $staff->syncPermissions([]);
        $migration->up();
        $this->assertSame([], $staff->fresh()->adminMenus());
    }

    public function test_guards_keep_sessions_separate_when_account_ids_overlap(): void
    {
        $applicant = User::factory()->create();
        $admin = AdminUser::factory()->create([
            'id' => $applicant->id,
            'password' => Hash::make('admin-password'),
        ]);
        $applicantSessionKey = Auth::guard('web')->getName();
        $adminSessionKey = Auth::guard('admin')->getName();

        $this->post('/login', ['login' => $applicant->email, 'password' => 'password', 'remember' => 'on'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas($applicantSessionKey, $applicant->id)
            ->assertSessionMissing($adminSessionKey)
            ->assertCookie(Auth::guard('web')->getRecallerName());
        Auth::forgetGuards();
        $this->get('/admin-users')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login')
            ->assertSessionMissing($applicantSessionKey)->assertSessionMissing($adminSessionKey);

        $this->post('/login', ['login' => $admin->email, 'password' => 'admin-password', 'remember' => 'on'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas($adminSessionKey, $admin->id)
            ->assertSessionMissing($applicantSessionKey)
            ->assertCookie(Auth::guard('admin')->getRecallerName());
        Auth::forgetGuards();
        $this->get('/admin-users')->assertOk();
        $this->get('/my-payment-history')->assertForbidden();
        $this->post('/confirm-password', ['password' => 'admin-password'])
            ->assertRedirect('/dashboard')->assertSessionHas('auth.password_confirmed_at');

        $this->withSession(['last_activity' => time() - (config('session.inactivity_timeout', 60) + 1) * 60])
            ->get('/dashboard')->assertRedirect('/login')
            ->assertSessionMissing($adminSessionKey)->assertSessionMissing($applicantSessionKey);
        $this->assertGuest('admin');
    }

    public function test_admin_password_resets_leave_applicant_credentials_intact(): void
    {
        Notification::fake();
        $applicant = User::factory()->create();
        $admin = AdminUser::factory()->create(['id' => $applicant->id]);
        $this->post('/forgot-password', ['email' => $applicant->email])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => $admin->email])->assertSessionHas('status');
        $this->assertDatabaseHas('password_resets', ['email' => $applicant->email]);
        $this->assertDatabaseHas('admin_password_resets', ['email' => $admin->email]);
        $this->assertDatabaseMissing('password_resets', ['email' => $admin->email]);
        $this->assertDatabaseMissing('admin_password_resets', ['email' => $applicant->email]);

        Notification::assertSentTo($admin, ResetPassword::class, function (ResetPassword $notification) use ($admin) {
            $this->post('/reset-password', [
                'email' => $admin->email,
                'token' => $notification->token,
                'password' => 'updated-admin-password',
                'password_confirmation' => 'updated-admin-password',
            ])->assertRedirect('/login')->assertSessionHasNoErrors();

            return true;
        });

        $this->assertTrue(Hash::check('updated-admin-password', $admin->fresh()->password));
        $this->assertSame($applicant->password, $applicant->fresh()->password);
        $this->assertDatabaseMissing('admin_password_resets', ['email' => $admin->email]);
        $this->assertDatabaseHas('password_resets', ['email' => $applicant->email]);
    }
}
