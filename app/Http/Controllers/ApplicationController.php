<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use App\Models\Application;
use App\Models\User;

class ApplicationController extends Controller
{
    public function create()
    {
        return redirect()->route('dashboard');
    }

    public function store(Request $request)
    
    {
        abort_unless($request->user()->user_type === 'user', 403);

        $data = $request->validate([
            'application_id'        => 'required',
            'surname'                => 'required',
            'firstname'              => 'required',
            'middlename'              => 'nullable',
            'phone'                  => 'required',
            'email'                  => 'required|email',
            'dob'                    => 'required|date',
            'place_of_birth'         => 'nullable',
            'gender'                  => 'required',
            'state'                   => 'required',
            'lga'                     => 'required',
            'town'                    => 'nullable',
            'country'                 => 'required',
            'foreign_country'         => 'nullable',
            'home_address'             => 'nullable',
            'guardian'                 => 'nullable',
            'guardian_address'         => 'nullable',
            'guardian_phone'           => 'nullable',
            'application_type'         => ['required', 'string', Rule::in(config('programmes'))],

            'school_name.*'             => 'required',
            'school_from.*'              => 'required',
            'school_to.*'                => 'required',

            'first_exam_type'             => 'required',
            'first_exam_year'              => 'required',
            'first_exam_number'            => 'required',
            'first_center_number'          => 'required',
            'first_subject.*'               => 'required',
            'first_grade.*'                  => 'required',

            'second_exam_type'                => 'nullable',
            'second_exam_year'                 => 'nullable',
            'second_exam_number'               => 'nullable',
            'second_center_number'             => 'nullable',
            'second_subject.*'                  => 'nullable',
            'second_grade.*'                     => 'nullable',

            'photo' => 'required|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $extension = strtolower($photo->getClientOriginalExtension());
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
        if ($request->school_name) {
            foreach ($request->school_name as $i => $name) {
                if ($name) {
                    $schools[] = [
                        'name' => $name,
                        'from' => $request->school_from[$i] ?? null,
                        'to' => $request->school_to[$i] ?? null
                    ];
                }
            }
        }
        $data['schools'] = $schools;

        $data['first_subjects'] = $request->first_subject ?? [];
        $data['first_grades'] = $request->first_grade ?? [];
        $data['second_subjects'] = $request->second_subject ?? [];
        $data['second_grades'] = $request->second_grade ?? [];
        $data['status'] = 'Pending';
        $data['academic_session_id'] = User::where('mat_id', $data['application_id'])->value('academic_session_id');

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
}
