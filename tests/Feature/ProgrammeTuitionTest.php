<?php

namespace Tests\Feature;

use App\Mail\ApplicationConfirmationMail;
use App\Models\AcademicSession;
use App\Models\Application;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProgrammeTuitionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        $this->artisan('migrate')->assertExitCode(0);
    }

    public function test_settings_save_and_clear_programme_tuition_without_changing_other_amounts(): void
    {
        $admin = User::factory()->create(['user_type' => 'admin', 'mat_id' => null]);
        $settings = route('admin.registration.index', [], false);
        $update = route('admin.registration.update', [], false);

        $this->actingAs($admin)->get($settings)->assertOk()
            ->assertSee('class="portal-workspace"', false)
            ->assertSeeInOrder(['Application fee (NGN)', 'Confirmation fee (NGN)', 'Programme tuition fees (NGN)']);

        $this->from($settings)->post($update, $this->settingsPayload([
            'Matric Science' => '45000.50',
            'JAMB Training Sociology' => '0',
            'Remedial Arabic & Islamic Studies' => '32500.75',
        ]))->assertRedirect($settings)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('programme_tuition_fees', ['programme' => 'Matric Science', 'amount' => 4500050]);
        $this->assertDatabaseHas('programme_tuition_fees', ['programme' => 'JAMB Training Sociology', 'amount' => 0]);

        $this->postJson($update, $this->settingsPayload(['Matric Science' => '40000.501', 'Unlisted programme' => '10']))
            ->assertUnprocessable()->assertJsonValidationErrors(['tuition_fees_naira', 'tuition_fees_naira.Matric Science']);
        $this->postJson($update, $this->settingsPayload(['Matric Science' => '99.99']))
            ->assertUnprocessable()->assertJsonValidationErrors(['tuition_fees_naira.Matric Science']);

        $this->from($settings)->post($update, $this->settingsPayload(['Matric Science' => '']))
            ->assertRedirect($settings)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('programme_tuition_fees', ['programme' => 'Matric Science', 'amount' => null]);
        $this->assertDatabaseHas('programme_tuition_fees', ['programme' => 'Remedial Arabic & Islamic Studies', 'amount' => 3250075]);

        $this->post(route('logout', [], false))->assertRedirect(route('login', [], false));
        $this->get(route('register', [], false))->assertOk()
            ->assertSee('Continue to payment')->assertDontSee('View tuition fees by programme')
            ->assertDontSee('Application fee')->assertDontSee('Administration fee')->assertDontSee('Total due now')
            ->assertDontSee('₦32,500.75')->assertDontSee('₦13,500.50');
    }

    public function test_applicants_choose_and_submit_programmes_without_tuition_prices(): void
    {
        Mail::fake();
        DB::table('programme_tuition_fees')->insert(['programme' => 'JAMB Training Science', 'amount' => 7025025]);
        $session = AcademicSession::create(['start_year' => 2026, 'end_year' => 2027, 'is_active' => true]);
        $applicant = User::factory()->create([
            'mat_id' => 'MAT' . Str::upper(Str::random(12)),
            'academic_session_id' => $session->id,
        ]);
        $dashboard = route('dashboard', [], false);
        $submit = route('application.submit', [], false);

        $this->actingAs($applicant)->get(route('application.form', [], false))->assertRedirect($dashboard);
        $this->get($dashboard)->assertOk()->assertSee('value="JAMB Training Science"', false)
            ->assertDontSee('data-tuition', false)->assertDontSee('₦70,250.25');
        $this->postJson($submit, ['application_type' => 'Unknown programme'])->assertUnprocessable()
            ->assertJsonValidationErrors('application_type');

        $photoPath = public_path('images/photos/' . $applicant->mat_id . '.png');
        try {
            $this->from($dashboard)->post($submit, [
                'application_id' => $applicant->mat_id,
                'surname' => $applicant->last_name,
                'firstname' => $applicant->first_name,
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
        $this->get($dashboard)->assertOk()->assertSee('Application submitted successfully')->assertDontSee('₦70,250.25');

        $application->update(['application_type' => 'jamb_training_science']);
        $this->get($dashboard)->assertOk()->assertSee('JAMB Training Science')->assertDontSee('₦70,250.25');
    }

    private function settingsPayload(array $tuition): array
    {
        return [
            'registration_open' => '1',
            'registration_closed_message' => 'Applications are closed.',
            'application_fee_naira' => '12500.50',
            'administration_fee_naira' => '1000.00',
            'confirmation_fee_naira' => '10000.00',
            'tuition_fees_naira' => $tuition,
        ];
    }
}
