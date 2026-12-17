<?php

namespace Tests\Feature;

use App\Http\Controllers\ApplicantController;
use App\Models\Application;
use App\Services\ConfirmationNumber;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConfirmationNumberTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_id');
            $table->string('application_type');
            $table->string('status');
            $table->timestamps();
        });
        $migration = require database_path('migrations/2026_09_25_000001_add_confirmation_numbers.php');
        $migration->up();
        Carbon::setTestNow(Carbon::parse('2026-09-25 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    private function applicant(string $programme, string $status = 'Confirmed'): Application
    {
        return Application::create([
            'application_id' => 'MAT2500123',
            'application_type' => $programme,
            'status' => $status,
        ]);
    }

    public function test_all_matric_and_remedial_programmes_share_their_yearly_sequences(): void
    {
        $numbers = new ConfirmationNumber;
        $science = $this->applicant('Matric Science');
        $this->assertSame('2610001', $numbers->forApplication($science));
        $this->assertSame('2610002', $numbers->forApplication($this->applicant('matric_arts')));
        $this->assertSame('2620001', $numbers->forApplication($this->applicant('Remedial Science')));
        $this->assertSame('2620002', $numbers->forApplication($this->applicant('Remedial Arts')));
        $this->assertSame('2630001', $numbers->forApplication($this->applicant('JAMB Training Science')));
        $this->assertSame('2610001', $numbers->forApplication($science));
        $this->assertSame('MAT2500123', $science->fresh()->application_id);

        Carbon::setTestNow(Carbon::parse('2027-01-01'));
        $this->assertSame('2710001', $numbers->forApplication($this->applicant('Matric Science')));
        $this->assertSame('2720001', $numbers->forApplication($this->applicant('Remedial Science')));
        $this->assertSame('2730001', $numbers->forApplication($this->applicant('JAMB Training Science')));
        $this->assertSame('2610001', $numbers->forApplication($science));
    }

    public function test_matric_number_skips_a_number_already_used_by_another_programme(): void
    {
        $existing = $this->applicant('JAMB Training Science');
        $existing->confirmation_number = '2610001';
        $existing->save();

        $this->assertSame('2610002', (new ConfirmationNumber)->forApplication($this->applicant('Matric Science')));
    }

    public function test_only_confirmation_letter_uses_new_number(): void
    {
        $applicant = $this->applicant('Matric Science');
        $controller = new ApplicantController;
        $confirmation = new \ReflectionMethod($controller, 'generateConfirmationLetterPDF');
        $confirmation->setAccessible(true);
        $html = $confirmation->invoke($controller, $applicant, 'Test Student')->getContent();
        $this->assertSame(2, substr_count($html, '2610001'));
        $this->assertStringNotContainsString('MAT2500123', $html);
        $this->assertStringContainsString('2026/2027 SESSION CONFIRMATION OF ADMISSION', $html);
        $this->assertStringContainsString('2027 JAMB UTME', $html);
        $this->assertStringNotContainsString('2025/2026', $html);

        $admission = new \ReflectionMethod($controller, 'generateAdmissionLetterPDF');
        $admission->setAccessible(true);
        $html = $admission->invoke($controller, $applicant, 'Test Student')->getContent();
        $this->assertStringContainsString('MAT2500123', $html);
        $this->assertStringNotContainsString('2610001', $html);
    }

    public function test_unconfirmed_applicants_cannot_consume_a_serial(): void
    {
        $this->expectException(\LogicException::class);
        (new ConfirmationNumber)->forApplication($this->applicant('Matric Science', 'Admitted'));
    }

    public function test_unmapped_programmes_keep_existing_numbering(): void
    {
        $this->assertNull((new ConfirmationNumber)->forApplication($this->applicant('JAMB Training Accounting')));
        $this->assertSame(0, DB::table('confirmation_sequences')->count());
    }
}
