<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use App\Models\Application;

class ApplicationController extends Controller
{
    public function create()
    {
        return redirect()->route('dashboard');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'user' && filled($user->mat_id), 403);

        $data = $request->validate([
            'application_id' => ['required', 'string', Rule::in([$user->mat_id])],
            'surname' => 'required|string|max:255',
            'firstname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'phone' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'dob' => 'required|date',
            'place_of_birth' => 'nullable|string|max:255',
            'gender' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'lga' => 'required|string|max:255',
            'town' => 'nullable|string|max:255',
            'country' => 'required|string|max:255',
            'foreign_country' => 'nullable|string|max:255',
            'home_address' => 'nullable|string|max:255',
            'guardian' => 'nullable|string|max:255',
            'guardian_address' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:255',
            'application_type' => ['required', 'string', Rule::in(config('programmes'))],
            'school_name' => 'nullable|array',
            'school_name.*' => 'required|string',
            'school_from' => 'nullable|array',
            'school_from.*' => 'required|string',
            'school_to' => 'nullable|array',
            'school_to.*' => 'required|string',
            'first_exam_type' => 'required|string|max:255',
            'first_exam_year' => 'required|string|max:255',
            'first_exam_number' => 'required|string|max:255',
            'first_center_number' => 'required|string|max:255',
            'first_subject' => 'nullable|array',
            'first_subject.*' => 'required|string',
            'first_grade' => 'nullable|array',
            'first_grade.*' => 'required|string',
            'second_exam_type' => 'nullable|string|max:255',
            'second_exam_year' => 'nullable|string|max:255',
            'second_exam_number' => 'nullable|string|max:255',
            'second_center_number' => 'nullable|string|max:255',
            'second_subject' => 'nullable|array',
            'second_subject.*' => 'nullable|string',
            'second_grade' => 'nullable|array',
            'second_grade.*' => 'nullable|string',
            'photo' => 'required|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $extension = $photo->extension();
            $matNo = preg_replace('/[^A-Za-z0-9_-]/', '', $data['application_id']);

            $uniqueName = $matNo . '.' . ($extension ?: 'jpg');
            $destinationPath = public_path('images/photos');
            if (!is_dir($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $photo->move($destinationPath, $uniqueName);

            $data['photo'] = 'images/photos/' . $uniqueName;
        }

        $schools = [];
        foreach ($data['school_name'] ?? [] as $i => $name) {
            $schools[] = [
                'name' => $name,
                'from' => $data['school_from'][$i] ?? null,
                'to' => $data['school_to'][$i] ?? null,
            ];
        }
        $data['schools'] = $schools;

        $data['first_subjects'] = $data['first_subject'] ?? [];
        $data['first_grades'] = $data['first_grade'] ?? [];
        $data['second_subjects'] = $data['second_subject'] ?? [];
        $data['second_grades'] = $data['second_grade'] ?? [];
        $data['status'] = 'Pending';
        $data['academic_session_id'] = $user->academic_session_id;

        $application = Application::create($data);

        // Send confirmation email to applicant
        try {
            Mail::to($application->email)->send(new \App\Mail\ApplicationConfirmationMail($application));
        } catch (\Exception $e) {
            Log::error('Failed to send application confirmation email: ' . $e->getMessage());
        }

        // flash the id to session so we can open it in JS
        return redirect()->back()->with([
            'success' => 'Application submitted successfully.',
            'application_id' => $application->id
        ]);
    }

    public function show($id)
    {
        $user = auth()->user();
        abort_unless($user->isFullAdmin() || $user->user_type === 'user', 403);

        $query = Application::query();
        if (!$user->isFullAdmin()) {
            $query->where('application_id', $user->mat_id);
        }

        $application = $query->findOrFail($id);

        return view('applications.acknowledgment', compact('application'));
    }

    public function slip(Request $request)
    {
        $user = $request->user();
        abort_unless($user->user_type === 'user' && filled($user->mat_id), 403);

        $application = Application::where('application_id', $user->mat_id)->firstOrFail();

        return redirect()->route('applications.show', $application);
    }
}
