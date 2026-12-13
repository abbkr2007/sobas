<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register', [], false));

        $response->assertStatus(200);
    }

    public function test_application_details_are_held_until_payment()
    {
        Setting::setSetting('application_fee', 1250050, 'integer');
        Setting::setSetting('administration_fee', 100000, 'integer');

        $this->post(route('register', [], false), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'phone_number' => '08000000000',
        ])->assertRedirect(route('payment.redirectToGateway'))
            ->assertSessionHas('user_data.amount', 1350050);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
