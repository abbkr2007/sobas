<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_applicants_can_authenticate_using_their_matric_number()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->mat_id,
            'password' => 'password',
        ])->assertRedirect(RouteServiceProvider::HOME);

        $this->assertAuthenticatedAs($user);
    }

    public function test_confirmed_applicants_can_authenticate_using_their_confirmation_number()
    {
        $user = User::factory()->create();
        $application = $this->createApplicationFor($user, 'Confirmed');
        $application->confirmation_number = '2610001';
        $application->save();

        $this->post('/login', [
            'login' => '2610001',
            'password' => 'password',
        ])->assertRedirect(RouteServiceProvider::HOME);

        $this->assertAuthenticatedAs($user);
    }

    public function test_applicants_cannot_authenticate_using_a_confirmation_number_before_confirmation()
    {
        $user = User::factory()->create();
        $application = $this->createApplicationFor($user, 'Admitted');
        $application->confirmation_number = '2610001';
        $application->save();

        $this->post('/login', [
            'login' => '2610001',
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest('web');
    }

    private function createApplicationFor(User $user, string $status): Application
    {
        return Application::create([
            'application_id' => $user->mat_id,
            'surname' => $user->last_name,
            'firstname' => $user->first_name,
            'phone' => $user->phone_number,
            'email' => $user->email,
            'dob' => '2000-01-01',
            'gender' => 'Female',
            'state' => 'Sokoto',
            'lga' => 'Sokoto',
            'country' => 'Nigeria',
            'application_type' => 'Matric Science',
            'status' => $status,
        ]);
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }
}
