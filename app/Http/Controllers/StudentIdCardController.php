<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Application;
use App\Services\AcademicSessionService;
use App\Services\ConfirmationNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class StudentIdCardController extends Controller
{
    public function index(Request $request, AcademicSessionService $sessions)
    {
        $data = $request->validate(['search' => 'nullable|string|max:100']);
        $search = trim($data['search'] ?? '');
        $viewingSession = $sessions->viewing();
        $query = $this->confirmedStudents($viewingSession);

        foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $pattern = '%' . $term . '%';
            $query->where(function (Builder $query) use ($pattern) {
                $query->where('firstname', 'like', $pattern)
                    ->orWhere('middlename', 'like', $pattern)
                    ->orWhere('surname', 'like', $pattern)
                    ->orWhere('application_id', 'like', $pattern)
                    ->orWhere('confirmation_number', 'like', $pattern);
            });
        }

        $students = $query->orderBy('surname')->orderBy('firstname')->orderBy('id')
            ->paginate(25, ['id', 'application_id', 'confirmation_number', 'firstname', 'middlename', 'surname', 'application_type'])
            ->withQueryString();

        return view('student-id-cards.index', compact('students', 'viewingSession', 'search'));
    }

    public function printCard(string $id, AcademicSessionService $sessions, ConfirmationNumber $numbers)
    {
        $viewingSession = $sessions->viewing();
        $student = $this->confirmedStudents($viewingSession)->findOrFail($id);
        $studentNumber = $numbers->forApplication($student) ?? $student->application_id;
        $photoUrl = $student->photo && is_file(public_path($student->photo))
            ? asset($student->photo)
            : null;

        return response()
            ->view('student-id-cards.print', compact('student', 'studentNumber', 'viewingSession', 'photoUrl'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function confirmedStudents(?AcademicSession $session): Builder
    {
        $query = Application::query()->where('status', 'Confirmed');

        return $session ? $query->where('academic_session_id', $session->id) : $query->whereRaw('1 = 0');
    }
}
