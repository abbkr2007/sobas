<?php

namespace Tests\Feature;

use App\Mail\ApplicationConfirmationMail;
use App\Models\AcademicSession;
use App\Models\AdminUser;
use App\Models\Application;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolFeeSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);
    }

    public function test_admin_can_save_and_clear_the_shared_school_fee(): void
    {
        $admin = AdminUser::factory()->create();
        $settings = route('admin.registration.index', [], false);
        $update = route('admin.registration.update', [], false);

        $this->actingAs($admin, 'admin')->get($settings)->assertOk()
            ->assertSee('class="portal-workspace"', false)
            ->assertSeeInOrder([
                'Application fee (NGN)', 'Confirmation fee (NGN)', 'School fees amount (NGN)',
                'Full payment charge (NGN)', 'Charge per instalment (NGN)',
            ]);

        $this->from($settings)->post($update, $this->settingsPayload('45000.50'))
            ->assertRedirect($settings)->assertSessionHasNoErrors();

        $this->assertSame(4500050, Setting::getSetting('school_fee'));
        $this->assertSame(1250050, Setting::getSetting('application_fee'));
        $this->assertSame(100000, Setting::getSetting('administration_fee'));
        $this->assertSame(1000000, Setting::getSetting('confirmation_fee'));
        $this->assertSame(206600, Setting::getSetting('school_fee_full_charge'));
        $this->assertSame(145686, Setting::getSetting('school_fee_instalment_charge'));

        $this->postJson($update, $this->settingsPayload('40000.501'))
            ->assertUnprocessable()->assertJsonValidationErrors(['school_fee_naira']);
        $this->postJson($update, $this->settingsPayload('99.99'))
            ->assertUnprocessable()->assertJsonValidationErrors(['school_fee_naira']);
        $this->postJson($update, array_replace($this->settingsPayload('45000.50'), [
            'school_fee_full_charge_naira' => '2066.001',
            'school_fee_instalment_charge_naira' => '0',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['school_fee_full_charge_naira', 'school_fee_instalment_charge_naira']);
        $this->assertSame(4500050, Setting::getSetting('school_fee'));

        $this->from($settings)->post($update, $this->settingsPayload('0'))
            ->assertRedirect($settings)->assertSessionHasNoErrors();
        $this->assertSame(0, Setting::getSetting('school_fee'));

        $this->from($settings)->post($update, array_replace($this->settingsPayload(''), [
            'school_fee_full_charge_naira' => '',
            'school_fee_instalment_charge_naira' => '',
        ]))
            ->assertRedirect($settings)->assertSessionHasNoErrors();
        $this->assertNull(Setting::getSetting('school_fee'));
        $this->assertNull(Setting::getSetting('school_fee_full_charge'));
        $this->assertNull(Setting::getSetting('school_fee_instalment_charge'));

        $this->post(route('logout', [], false))->assertRedirect(route('login', [], false));
        $this->get(route('register', [], false))->assertOk()
            ->assertSee('Continue to payment')->assertDontSee('View tuition fees by programme')
            ->assertDontSee('Application fee')->assertDontSee('Administration fee')->assertDontSee('Total due now')
            ->assertDontSee('₦45,000.50')->assertDontSee('₦13,500.50');
    }

    public function test_applicants_choose_and_submit_programmes_without_tuition_prices(): void
    {
        Mail::fake();
        Setting::setSetting('school_fee', 7025025, 'integer');
        $session = AcademicSession::create(['start_year' => 2026, 'end_year' => 2027, 'is_active' => true]);
        $applicant = User::factory()->create([
            'mat_id' => 'MAT' . Str::upper(Str::random(12)),
            'academic_session_id' => $session->id,
            'first_name' => 'Amina',
            'last_name' => 'Bello',
        ]);
        $dashboard = route('dashboard', [], false);
        $submit = route('application.submit', [], false);

        $this->actingAs($applicant)->get(route('application.form', [], false))->assertRedirect($dashboard);
        $this->get($dashboard)->assertOk()->assertSee('value="JAMB Training Science"', false)
            ->assertSee('value="Amina" required', false)->assertSee('value="Bello" required', false)
            ->assertDontSee('data-tuition', false)->assertDontSee('₦70,250.25');
        $this->postJson($submit, ['application_type' => 'Unknown programme'])->assertUnprocessable()
            ->assertJsonValidationErrors('application_type');
        $this->postJson($submit, ['application_id' => 'MAT-OTHER', 'school_name' => 'School'])
            ->assertUnprocessable()->assertJsonValidationErrors(['application_id', 'school_name']);

        $photoPath = public_path('images/photos/' . $applicant->mat_id . '.png');
        try {
            $this->from($dashboard)->post($submit, [
                'application_id' => $applicant->mat_id,
                'surname' => 'Different surname',
                'firstname' => 'Different first name',
                'email' => $applicant->email,
                'phone' => '08000000000',
                'dob' => '2007-01-01',
                'gender' => 'Female',
                'state' => 'Sokoto',
                'lga' => 'Wamakko',
                'country' => 'Nigeria',
                'application_type' => 'JAMB Training Science',
                'first_exam_type' => 'WAEC',
                'first_exam_year' => '2025',
                'first_exam_number' => '12345678',
                'first_center_number' => '87654321',
                'photo' => UploadedFile::fake()->createWithContent('photo.png', base64_decode(
                    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aG5sAAAAASUVORK5CYII='
                )),
            ])->assertRedirect($dashboard)->assertSessionHasNoErrors();
            Mail::assertSent(ApplicationConfirmationMail::class);
        } finally {
            if (is_file($photoPath)) {
                unlink($photoPath);
            }
        }

        $application = Application::where('application_id', $applicant->mat_id)->firstOrFail();
        $this->assertSame('Different first name', $application->firstname);
        $this->assertSame('Different surname', $application->surname);
        $this->assertSame($applicant->first_name, $applicant->fresh()->first_name);
        $this->assertSame($applicant->last_name, $applicant->fresh()->last_name);
        $this->get($dashboard)->assertOk()->assertSee('Application submitted successfully')->assertDontSee('₦70,250.25');

        $application->update(['application_type' => 'jamb_training_science']);
        $this->get($dashboard)->assertOk()->assertSee('JAMB Training Science')->assertDontSee('₦70,250.25');
    }

    private function settingsPayload(string $schoolFee): array
    {
        return [
            'registration_open' => '1',
            'registration_closed_message' => 'Applications are closed.',
            'application_fee_naira' => '12500.50',
            'administration_fee_naira' => '1000.00',
            'confirmation_fee_naira' => '10000.00',
            'school_fee_naira' => $schoolFee,
            'school_fee_full_charge_naira' => '2066.00',
            'school_fee_instalment_charge_naira' => '1456.86',
        ];
    }
}
