<?php

namespace App\Http\Controllers;

use App\Mail\ApplicantAdmittedMail;
use App\Models\Application;
use App\Services\AcademicSessionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use App\Services\ConfirmedApplicantPhoto;
use App\Services\ConfirmationNumber;
use Illuminate\Validation\Rule;

class ApplicantController extends Controller
{
    private const APPLICATION_STATUSES = ['Pending', 'Admitted', 'Confirmed'];
    private const FEE_STATUS_LABELS = ['paid' => 'Paid', 'unpaid' => 'Not Paid'];

    private function sessionApplications(?string $status = null)
    {
        $query = app(AcademicSessionService::class)->scope(Application::query(), 'applications.academic_session_id');

        if ($status !== null && !auth()->user()->isFullAdmin()) {
            $query->where('status', $status);
        }

        return $query;
    }

    private function selectedProgramme(Request $request): ?string
    {
        $programme = $request->input('programme');
        $programme = is_string($programme) ? trim($programme) : '';

        return $programme !== '' ? $programme : null;
    }

    private function selectedFeeStatus(Request $request): string
    {
        $status = $request->input('fee_status');

        return is_string($status) && isset(self::FEE_STATUS_LABELS[$status]) ? $status : 'all';
    }

    private function selectedApplicationStatus(Request $request): ?string
    {
        if (!$request->user()->isFullAdmin()) {
            return 'Pending';
        }

        $status = $request->input('status');

        return in_array($status, self::APPLICATION_STATUSES, true) ? $status : null;
    }

    private function filteredApplications(?string $programme, ?string $status): Builder
    {
        $applications = $this->sessionApplications();
        if ($status !== null) {
            $applications->where('status', $status);
        }

        return $this->applyProgrammeFilter($applications, $programme);
    }

    private function filteredAdmissions(?string $programme, string $feeStatus, array $columns = ['applications.*']): Builder
    {
        $admissions = $this->filteredApplications($programme, 'Admitted')
            ->select($columns)
            ->withExists(['paidConfirmationFees as confirmation_fee_paid']);

        return match ($feeStatus) {
            'paid' => $admissions->whereHas('paidConfirmationFees'),
            'unpaid' => $admissions->whereDoesntHave('paidConfirmationFees'),
            default => $admissions,
        };
    }

    private function confirmationFeeLabel(Application $application): string
    {
        return self::FEE_STATUS_LABELS[$application->confirmation_fee_paid ? 'paid' : 'unpaid'];
    }

    private function availableProgrammes(?string $status = null)
    {
        $query = $this->sessionApplications()
            ->whereNotNull('application_type')
            ->where('application_type', '!=', '');

        if ($status) {
            $query->where('status', $status);
        }

        return $query->distinct()
            ->orderBy('application_type')
            ->pluck('application_type')
            ->values();
    }

    private function applyProgrammeFilter($query, ?string $programme)
    {
        if ($programme) {
            $query->where('application_type', $programme);
        }

        return $query;
    }

    private function applicantDataTable(Builder $applications): EloquentDataTable
    {
        return DataTables::eloquent($applications)
            ->addIndexColumn()
            ->orderColumn('application_id', 'applications.application_id $1, applications.id $1')
            ->addColumn('full_name', function (Application $applicant) {
                $names = [];
                foreach ([$applicant->firstname, $applicant->middlename, $applicant->surname] as $name) {
                    if ($name) {
                        $names[] = ucfirst(strtolower($name));
                    }
                }

                return $names ? implode(' ', $names) : 'N/A';
            })
            ->filterColumn('full_name', function (Builder $query, string $keyword): void {
                $pattern = '%' . mb_strtolower($keyword) . '%';
                $query->whereRaw('LOWER(firstname) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(middlename) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(surname) LIKE ?', [$pattern]);
            });
    }

    public function index(Request $request)
    {
        $selectedProgramme = $this->selectedProgramme($request);
        $selectedStatus = $this->selectedApplicationStatus($request);

        if ($request->ajax()) {
            try {
                $applicants = $this->filteredApplications($selectedProgramme, $selectedStatus)
                    ->select(['id', 'application_id', 'surname', 'firstname', 'middlename', 'application_type', 'gender', 'state', 'lga', 'status', 'created_at']);
                
                return $this->applicantDataTable($applicants)
                ->editColumn('status', function ($row) {
                    $status = $row->status ?? 'Pending';
                    $formattedStatus = ucfirst(strtolower($status));
                    $badgeClass = match($status) {
                        'Admitted' => 'bg-success',
                        'Confirmed' => 'bg-info',
                        'Pending' => 'bg-warning',
                        default => 'bg-secondary',
                    };
                    return '<span class="badge ' . $badgeClass . '">' . e($formattedStatus) . '</span>';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '<div class="table-actions">';
                    $actions .= '<a href="' . route('applicants.show', $row->id) . '" class="btn btn-sm btn-outline-primary" title="View Details"><i class="fas fa-eye" style="font-size: 12px;"></i></a>';
                    if ($row->status === 'Pending') {
                        $actions .= ' <button class="btn btn-sm btn-success update-status" data-id="' . $row->id . '" title="Mark as Admitted"><i class="fas fa-check" style="font-size: 12px;"></i></button>';
                    }

                    return $actions . '</div>';
                })
                ->editColumn('application_type', function ($row) {
                    return $row->programme_name ?? '';
                })
                ->rawColumns(['status', 'actions'])
                ->make(true);
            } catch (\Exception $e) {
                Log::error('DataTable error: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to load data'], 500);
            }
        }

        return view('applicants.index', [
            'viewingSession' => app(AcademicSessionService::class)->viewing(),
            'selectedProgramme' => $selectedProgramme,
            'availableProgrammes' => $this->availableProgrammes($request->user()->isFullAdmin() ? null : 'Pending'),
            'selectedStatus' => $selectedStatus,
            'applicationStatuses' => self::APPLICATION_STATUSES,
        ]);
    }

    public function admissionList(Request $request)
    {
        $feeStatus = $this->selectedFeeStatus($request);
        $viewingSession = app(AcademicSessionService::class)->viewing();
        $availableProgrammes = $this->availableProgrammes('Admitted');
        $selectedProgramme = $this->selectedProgramme($request);

        if ($request->ajax()) {
            try {
                $admissions = $this->filteredAdmissions($selectedProgramme, $feeStatus, [
                    'id', 'application_id', 'surname', 'firstname', 'middlename', 'application_type', 'gender', 'state', 'lga', 'status', 'created_at',
                ]);
                
                Log::info('Admitted Applicants count: ' . $admissions->count());
                
                return $this->applicantDataTable($admissions)
                ->addColumn('status', function ($row) {
                    $status = $row->status ?? 'Admitted';
                    $formattedStatus = ucfirst(strtolower($status));
                    $badgeClass = 'bg-success';
                    return '<span class="badge ' . $badgeClass . '">' . $formattedStatus . '</span>';
                })
                ->addColumn('confirmation_fee_status', fn (Application $row) => $this->confirmationFeeLabel($row))
                ->addColumn('actions', function ($row) {
                    if (!$row->confirmation_fee_paid) {
                        return '';
                    }

                    $actions = '<div class="table-actions">';
                    $actions .= '<button class="btn btn-primary btn-sm confirm-admission" data-id="' . $row->id . '" title="Confirm Admission"><i class="fas fa-check" style="font-size: 12px;"></i></button>';
                    $actions .= '</div>';
                    
                    return $actions;
                })
                ->editColumn('application_type', function ($row) {
                    return $row->programme_name ?? '';
                })
                ->rawColumns(['status', 'actions'])
                ->make(true);
            } catch (\Exception $e) {
                Log::error('DataTable error: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to load data'], 500);
            }
        }

        return view('admissions.index', [
            'viewingSession' => $viewingSession,
            'selectedProgramme' => $selectedProgramme,
            'availableProgrammes' => $availableProgrammes,
            'feeStatus' => $feeStatus,
            'feeStatusLabels' => self::FEE_STATUS_LABELS,
        ]);
    }

    public function updateOfferedProgramme(Request $request, $id)
    {
        $data = $request->validate([
            'programme' => ['required', \Illuminate\Validation\Rule::in(config('programmes'))],
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $data) {
            $application = $this->sessionApplications()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'Admitted') {
                return response()->json(['message' => 'Only admitted applicants can be updated here.'], 422);
            }

            $application->application_type = $data['programme'];
            $application->save();

            return response()->json(['success' => true, 'message' => 'Programme offered updated successfully.']);
        });
    }

    public function confirmationList(Request $request)
    {
        $viewingSession = app(AcademicSessionService::class)->viewing();
        $availableProgrammes = $this->availableProgrammes('Confirmed');
        $selectedProgramme = $this->selectedProgramme($request);

        if ($request->ajax()) {
            try {
                $confirmations = $this->sessionApplications()->select(['id', 'application_id', 'confirmation_number', 'surname', 'firstname', 'middlename', 'application_type', 'gender', 'state', 'lga', 'status', 'created_at'])
                                ->where('status', 'Confirmed');
                $this->applyProgrammeFilter($confirmations, $selectedProgramme);
                
                Log::info('Confirmed Applicants count: ' . $confirmations->count());
                
                return $this->applicantDataTable($confirmations)
                ->addColumn('status', function ($row) {
                    $status = $row->status ?? 'Confirmed';
                    $formattedStatus = ucfirst(strtolower($status));
                    $badgeClass = 'bg-info';
                    return '<span class="badge ' . $badgeClass . '">' . $formattedStatus . '</span>';
                })
                ->addColumn('actions', function ($row) {
                    $actions = '<div class="table-actions">';
                    $actions .= '<a href="' . route('applicant.download-confirmation-letter', $row->id) . '" class="btn btn-info btn-sm" title="Download Confirmation Letter"><i class="fas fa-file-download" style="font-size: 12px;"></i></a>';
                    $actions .= '</div>';
                    
                    return $actions;
                })
                ->editColumn('application_type', function ($row) {
                    return $row->programme_name ?? '';
                })
                ->rawColumns(['status', 'actions'])
                ->make(true);
            } catch (\Exception $e) {
                Log::error('DataTable error: ' . $e->getMessage());
                return response()->json(['error' => 'Failed to load data'], 500);
            }
        }

        return view('confirmations.index', [
            'viewingSession' => $viewingSession,
            'selectedProgramme' => $selectedProgramme,
            'availableProgrammes' => $availableProgrammes,
        ]);
    }

    public function show($id)
    {
        try {
            $applicant = $this->sessionApplications('Pending')->findOrFail($id);
            
            $fullName = collect([$applicant->firstname, $applicant->middlename, $applicant->surname])
                       ->filter()
                       ->implode(' ');
            
            return view('applicants.show', [
                'applicant' => $applicant,
                'fullName' => $fullName ?: 'N/A'
            ]);
        } catch (\Exception $e) {
            return redirect()->route('applicants.index')->with('error', 'Applicant not found');
        }
    }

    public function export(Request $request)
    {
        try {
            $viewingSession = app(AcademicSessionService::class)->viewing();
            $selectedProgramme = $this->selectedProgramme($request);
            $selectedStatus = $this->selectedApplicationStatus($request);
            $applications = $this->filteredApplications($selectedProgramme, $selectedStatus)->get();

            // Define the CSV headers
            $headers = [
                'id', 'application_id', 'surname', 'firstname', 'middlename', 'phone', 'email', 'dob', 
                'place_of_birth', 'gender', 'state', 'lga', 'town', 'country', 'foreign_country', 
                'home_address', 'guardian', 'guardian_address', 'guardian_phone', 'application_type', 
                'photo', 'schools', 'first_exam_type', 'first_exam_year', 'first_exam_number', 
                'first_center_number', 'first_subjects', 'first_grades', 'second_exam_type', 
                'second_exam_year', 'second_exam_number', 'second_center_number', 'second_subjects', 
                'second_grades', 'created_at', 'updated_at', 'status'
            ];

            // Generate filename with current date
            $filename = 'applicants_export_' . ($viewingSession ? str_replace('/', '-', $viewingSession->label) : 'no-session') . '_' . date('Y-m-d_H-i-s') . '.csv';

            // Set headers for CSV download
            $headers_http = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0'
            ];

            // Create a callback function for the response
            $callback = function() use ($applications, $headers) {
                $file = fopen('php://output', 'w');
                
                // Add headers to CSV
                fputcsv($file, $headers);

                // Check if there are applications
                if ($applications->count() > 0) {
                    // Add data rows
                    foreach ($applications as $application) {
                        $row = [];
                        foreach ($headers as $header) {
                            $value = $application->$header ?? '';
                            
                            // Handle JSON fields
                            if (in_array($header, ['schools', 'first_subjects', 'first_grades', 'second_subjects', 'second_grades'])) {
                                if (is_array($value)) {
                                    $value = json_encode($value);
                                } elseif (is_string($value) && !empty($value)) {
                                    // Keep as is if already a string
                                    $value = $value;
                                } else {
                                    $value = '';
                                }
                            }
                            
                            $row[] = $value;
                        }
                        fputcsv($file, $row);
                    }
                } else {
                    // Add a message row if no data
                    $emptyRow = array_fill(0, count($headers), '');
                    $emptyRow[0] = 'No applicant data available';
                    fputcsv($file, $emptyRow);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers_http);

        } catch (\Exception $e) {
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    public function exportAdmissions(Request $request)
    {
        try {
            $viewingSession = app(AcademicSessionService::class)->viewing();
            $selectedProgramme = $this->selectedProgramme($request);
            $feeStatus = $this->selectedFeeStatus($request);
            $applications = $this->filteredAdmissions($selectedProgramme, $feeStatus)->get();

            // Define the CSV headers
            $headers = [
                'id', 'application_id', 'surname', 'firstname', 'middlename', 'phone', 'email', 'dob', 
                'place_of_birth', 'gender', 'state', 'lga', 'town', 'country', 'foreign_country', 
                'home_address', 'guardian', 'guardian_address', 'guardian_phone', 'application_type', 
                'photo', 'schools', 'first_exam_type', 'first_exam_year', 'first_exam_number', 
                'first_center_number', 'first_subjects', 'first_grades', 'second_exam_type', 
                'second_exam_year', 'second_exam_number', 'second_center_number', 'second_subjects', 
                'second_grades', 'confirmation_fee_status', 'created_at', 'updated_at'
            ];

            // Generate filename with current date
            $filename = 'admissions_export_' . ($viewingSession ? str_replace('/', '-', $viewingSession->label) : 'no-session') . '_' . date('Y-m-d_H-i-s') . '.csv';

            // Set headers for CSV download
            $headers_http = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0'
            ];

            // Create a callback function for the response
            $callback = function() use ($applications, $headers) {
                $file = fopen('php://output', 'w');
                
                // Add headers to CSV
                fputcsv($file, $headers);

                // Check if there are admitted applications
                if ($applications->count() > 0) {
                    // Add data rows
                    foreach ($applications as $application) {
                        $row = [];
                        foreach ($headers as $header) {
                            if ($header === 'confirmation_fee_status') {
                                $row[] = $this->confirmationFeeLabel($application);
                                continue;
                            }
                            $value = $application->$header ?? '';
                            
                            // Handle JSON fields
                            if (in_array($header, ['schools', 'first_subjects', 'first_grades', 'second_subjects', 'second_grades'])) {
                                if (is_array($value)) {
                                    $value = json_encode($value);
                                } elseif (is_string($value) && !empty($value)) {
                                    // Keep as is if already a string
                                    $value = $value;
                                } else {
                                    $value = '';
                                }
                            }
                            
                            $row[] = $value;
                        }
                        fputcsv($file, $row);
                    }
                } else {
                    // Add a message row if no data
                    $emptyRow = array_fill(0, count($headers), '');
                    $emptyRow[0] = 'No admitted applicants available';
                    fputcsv($file, $emptyRow);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers_http);

        } catch (\Exception $e) {
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    public function details($id)
    {
        try {
            $applicant = $this->sessionApplications('Pending')->findOrFail($id);
            
            // Format O'Level results
            $oLevelResults = [];
            
            // First exam results
            if ($applicant->first_subjects && $applicant->first_grades) {
                // Check if data is already an array or needs to be exploded
                $subjects = is_array($applicant->first_subjects) 
                    ? $applicant->first_subjects 
                    : explode(',', $applicant->first_subjects);
                $grades = is_array($applicant->first_grades) 
                    ? $applicant->first_grades 
                    : explode(',', $applicant->first_grades);
                
                for ($i = 0; $i < count($subjects) && $i < count($grades); $i++) {
                    $oLevelResults[] = [
                        'subject' => trim($subjects[$i]),
                        'grade' => trim($grades[$i]),
                        'year' => $applicant->first_exam_year ?? 'N/A'
                    ];
                }
            }
            
            // Second exam results
            if ($applicant->second_subjects && $applicant->second_grades) {
                // Check if data is already an array or needs to be exploded
                $subjects = is_array($applicant->second_subjects) 
                    ? $applicant->second_subjects 
                    : explode(',', $applicant->second_subjects);
                $grades = is_array($applicant->second_grades) 
                    ? $applicant->second_grades 
                    : explode(',', $applicant->second_grades);
                
                for ($i = 0; $i < count($subjects) && $i < count($grades); $i++) {
                    $oLevelResults[] = [
                        'subject' => trim($subjects[$i]),
                        'grade' => trim($grades[$i]),
                        'year' => $applicant->second_exam_year ?? 'N/A'
                    ];
                }
            }
            
            $fullName = collect([$applicant->firstname, $applicant->middlename, $applicant->surname])
                       ->filter()
                       ->implode(' ');
            
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $applicant->id,
                    'application_id' => $applicant->application_id,
                    'matric_no' => $applicant->matric_no ?? null,
                    'matric_number' => $applicant->matric_number ?? null,
                    'firstname' => $applicant->firstname,
                    'middlename' => $applicant->middlename,
                    'surname' => $applicant->surname,
                    'full_name' => $fullName ?: 'N/A',
                    'email' => $applicant->email,
                    'phone' => $applicant->phone,
                    'gender' => $applicant->gender,
                    'lga' => $applicant->lga,
                    'state' => $applicant->state,
                    'passport' => $applicant->passport ?? $applicant->photo ?? null,
                    'photo' => $applicant->photo ?? $applicant->passport ?? null,
                    'application_type' => $applicant->application_type ?? 'N/A',
                    'status' => $applicant->status ?? 'Pending',
                    'created_at' => $applicant->created_at ? $applicant->created_at->format('M d, Y - H:i') : 'N/A',
                    'o_level_results' => $oLevelResults
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Applicant not found: ' . $e->getMessage()
            ], 404);
        }
    }

    public function downloadBiodata($id)
    {
        try {
            $applicant = $this->sessionApplications('Pending')->findOrFail($id);
            
            // Generate PDF or return biodata file
            // For now, we'll create a simple response
            $fullName = collect([$applicant->firstname, $applicant->middlename, $applicant->surname])
                       ->filter()
                       ->implode(' ');
            
            $biodataContent = "BIODATA\n\n";
            $biodataContent .= "Application ID: " . ($applicant->application_id ?? 'N/A') . "\n";
            $biodataContent .= "Full Name: " . ($fullName ?: 'N/A') . "\n";
            $biodataContent .= "Email: " . ($applicant->email ?? 'N/A') . "\n";
            $biodataContent .= "Phone: " . ($applicant->phone ?? 'N/A') . "\n";
            $biodataContent .= "Application Type: " . ($applicant->application_type ? strtoupper(str_replace('_', ' ', $applicant->application_type)) : 'N/A') . "\n";
            $biodataContent .= "Date Applied: " . ($applicant->created_at ? $applicant->created_at->format('M d, Y') : 'N/A') . "\n";
            
            $fileName = 'biodata_' . ($applicant->application_id ?? $applicant->id) . '.txt';
            
            return response($biodataContent)
                ->header('Content-Type', 'text/plain')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
                
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Applicant not found: ' . $e->getMessage()
            ], 404);
        }
    }

    public function updateField(Request $request, $id)
    {
        $applicant = $this->sessionApplications('Pending')->findOrFail($id);
        $field = $request->input('field');

        if (!in_array($field, ['application_type', 'status'], true)) {
            return response()->json(['success' => false, 'message' => 'Select a valid field.'], 400);
        }

        if ($field === 'status' && $request->input('value') === 'Confirmed') {
            return response()->json([
                'success' => false,
                'message' => 'Use Confirm in the Admissions list to confirm an admission.',
            ], 422);
        }

        $choices = $field === 'status' ? ['Pending', 'Admitted'] : config('programmes');
        $data = $request->validate(['value' => ['required', 'string', Rule::in($choices)]]);
        $value = $data['value'];

        try {
            $applicant->{$field} = $value;
            $applicant->save();

            // Always send admitted email when status is set to Admitted
            if ($field === 'status' && $value === 'Admitted') {
                try {
                    \Mail::to($applicant->email)->send(new \App\Mail\ApplicantAdmittedMail($applicant));
                } catch (\Exception $e) {
                    \Log::error('Failed to send admitted email: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => ucfirst(str_replace('_', ' ', $field)) . ' updated successfully',
                'data' => [
                    'field' => $field,
                    'value' => $value
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error updating field:', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'The application could not be updated.',
            ], 500);
        }
    }

    public function admissionLetter($id)
    {
        $applicant = $this->sessionApplications('Admitted')->findOrFail($id);

        try {
            $fullName = collect([$applicant->firstname, $applicant->middlename, $applicant->surname])
                       ->filter()
                       ->implode(' ');
            
            // Create admission letter content
            $letterContent = $this->generateAdmissionLetterPDF($applicant, $fullName);
            
            return $letterContent;
            
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'The admission letter could not be generated.',
            ], 500);
        }
    }

    private function academicSessionDetails($applicant): array
    {
        $startYear = null;
        $endYear = null;

        if (Schema::hasTable('academic_sessions')) {
            if (isset($applicant->academic_session_id) && $applicant->academic_session_id) {
                $session = $applicant->academicSession()->first();
                if ($session) {
                    $startYear = (int) $session->start_year;
                    $endYear = (int) $session->end_year;
                }
            }

            if (!$startYear) {
                $session = app(AcademicSessionService::class)->current();
                if ($session) {
                    $startYear = (int) $session->start_year;
                    $endYear = (int) $session->end_year;
                }
            }
        }

        if (!$startYear) {
            $startYear = (int) now()->format('Y');
        }
        if (!$endYear) {
            $endYear = $startYear + 1;
        }

        return [$startYear . '/' . $endYear, (string) $endYear];
    }

    private function generateAdmissionLetterPDF($applicant, $fullName, $confirmationNumber = null, $backUrl = null)
    {
        // Get dynamic data from applicant
        $currentDate = now()->format('d-m-Y');
        $studentName = strtoupper($fullName);
        $programme = strtoupper($applicant->application_type ?? 'N/A');
        $applicationId = $confirmationNumber ?? $applicant->application_id ?? 'N/A';
        [$academicSessionLabel, $utmeYear] = $this->academicSessionDetails($applicant);
        $backButton = $backUrl
            ? '<a class="print-btn back-btn" href="' . e($backUrl) . '">Back</a>'
            : '';
        
        // Get logo URL
        $logoUrl = 'https://sobas.cloud/images/logo.png';
        
        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Confirmation Letter</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
            background: #f8f9fa;
        }

        body {
            font-family: 'Georgia', 'Times New Roman', serif;
            color: #2c3e50;
            background: #f8f9fa;
            padding: 0;
        }

        .a4-sheet {
            width: 210mm;
            height: 297mm;
            margin: 20px auto;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
            border-radius: 8px;
            border: 1.5px solid #2c5aa0;
            padding: 11mm 18mm;
            position: relative;
            box-sizing: border-box;
            overflow: hidden;
        }

        @media print {
            body, html {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .a4-sheet {
                width: 210mm;
                height: 297mm;
                margin: 0 !important;
                padding: 11mm 18mm !important;
                box-shadow: none;
                border: none;
                border-radius: 0;
                page-break-after: avoid;
                page-break-inside: avoid;
                overflow: hidden;
            }
            .print-btn { 
                display: none !important; 
                visibility: hidden !important;
                height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }
        .logo {
            width: 60px;
            height: 60px;
            margin: 0 auto 7px;
            border-radius: 50%;
            background: #fff;
            border: 2px solid #2c5aa0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .header h1 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c5aa0;
            margin-bottom: 2px;
            line-height: 1.2;
        }
        .header h2 {
            font-size: 1rem;
            font-weight: 400;
            color: #444;
            margin-bottom: 2px;
        }
        .header h3 {
            font-size: 0.95rem;
            font-weight: 400;
            color: #888;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 2.5rem;
            color: rgba(44, 90, 160, 0.04);
            font-weight: bold;
            pointer-events: none;
            z-index: 0;
            letter-spacing: 2px;
            user-select: none;
        }

        .content {
            position: relative;
            z-index: 2;
        }
        .document-title {
            text-align: center;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 7px 0;
            margin: 0 -20mm 12px -20mm;
            font-size: 1.05rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-radius: 6px 6px 0 0;
        }
        .date-section {
            text-align: right;
            margin-bottom: 7px;
            color: #7f8c8d;
            font-style: italic;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 2px;
            font-size: 0.9rem;
        }
        .student-info {
            background: #f8f9fa;
            border-left: 5px solid #2c5aa0;
            padding: 6px 12px;
            margin: 10px 0 12px 0;
            border-radius: 0 8px 8px 0;
        }
        .student-name {
            font-size: 1.05rem;
            font-weight: bold;
            color: #2c5aa0;
        }
        .admission-details {
            background: #f9f9f9;
            border: 1.5px solid #fed7d7;
            padding: 6px 12px;
            margin: 10px 0;
            border-radius: 4px;
            position: relative;
        }
        .admission-details::before {
            content: '🎓';
            position: absolute;
            top: -12px;
            left: 12px;
            background: #fff;
            padding: 0 6px;
            font-size: 0.95rem;
        }
        .program-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            padding: 5px 10px;
            border-radius: 3px;
            margin: 6px 0;
            border-left: 5px solid #28a745;
        }
        .program-name {
            font-size: 1rem;
            font-weight: bold;
            color: #155724;
        }
        .admission-number {
            font-size: 1rem;
            font-weight: bold;
            color: #e74c3c;
            background: #fff;
            padding: 2px 8px;
            border-radius: 20px;
            border: 2px solid #e74c3c;
        }
        .important-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 7px 12px;
            margin: 11px 0;
            border-radius: 2px;
            border-left: 5px solid #f39c12;
            font-size: 0.88rem;
            line-height: 1.3;
        }
        .important-note::before {
            content: '⚠️ IMPORTANT: ';
            font-weight: bold;
            color: #d68910;
        }
        .undertaking-section {
            background: #f8f9fa;
            border: 2px solid #2c5aa0;
            padding: 8px 12px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .undertaking-title {
            text-align: center;
            font-size: 1.05rem;
            font-weight: bold;
            color: #2c5aa0;
            margin-bottom: 9px;
            text-transform: uppercase;
            border-bottom: 2px solid #2c5aa0;
            padding-bottom: 5px;
        }
        .signature-section {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #ecf0f1;
        }
        .signature-box {
            text-align: center;
            padding: 6px 0;
            border: 1px dashed #bdc3c7;
            border-radius: 8px;
            background: #fdfdfd;
            width: 45%;
        }
        .signature-line {
            border-bottom: 2px solid #2c3e50;
            margin: 15px auto 10px;
            width: 130px;
        }
        .signature-label {
            font-weight: bold;
            color: #2c3e50;
            font-size: 0.9rem;
        }
        .footer {
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .registrar-section {
            color: #7f8c8d;
            font-style: italic;
            font-size: 0.9rem;
        }
        .barcode-section {
            text-align: center;
        }
        .barcode {
            margin-bottom: 3px;
        }
        .barcode-text {
            font-size: 0.85rem;
            color: #7f8c8d;
            font-family: 'Courier New', monospace;
        }
        .print-btn {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            border: none;
            padding: 6px 18px;
            border-radius: 20px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
            transition: all 0.3s ease;
            margin: 8px auto 0 auto;
            display: block;
        }
        .back-btn {
            width: fit-content;
            text-decoration: none;
            background: #566573;
        }
        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(39, 174, 96, 0.4);
        }
        @media print {
            .print-btn {
                display: none !important;
                visibility: hidden !important;
            }
        }
        p {
            font-size: 0.92rem;
            line-height: 1.35;
        }
    </style>
</head>  
<body> 
    <div class="a4-sheet">
        <div class="watermark">OFFICIAL DOCUMENT</div>
        <div class="header">
            <div class="logo">
                <img src="{$logoUrl}" alt="University Logo"> 
            </div>
            <h1>SCHOOL OF BASIC AND ADVANCED STUDIES (SOBAS)</h1>  
            <h2>Usmanu Danfodiyo University, Sokoto</h2>  
            <h3>OFFICE OF THE REGISTRAR</h3>  
        </div>
        <div class="content">
            <div class="document-title">
                {$academicSessionLabel} SESSION CONFIRMATION OF ADMISSION
            </div>
            <div class="date-section">
                Date: {$currentDate}
            </div>
            <div class="student-info">
                <div class="student-name">
                    Name: {$studentName}
                </div>
            </div>
            <p style="text-align: justify; margin: 10px 0;">
                <strong>This is to confirm that the above named has been offered Provisional admission into the School of Basic and Advanced Studies, Usmanu Danfodiyo University, Sokoto for the {$academicSessionLabel} Academic Session.</strong>
            </p>
            <div class="admission-details">
                <div class="program-info">
                    <div>
                        <div class="program-name">
                            Programme: {$programme}
                        </div>
                        <div style="margin-top: 3px; color: #6c757d; font-size: 0.88rem;">One Year Programme</div>
                    </div>
                    <div class="admission-number">
                        {$applicationId}
                    </div>
                </div>
            </div>
            <p style="text-align: justify; margin: 10px 0;">
                Relevant Departments, where applicable, are requested to note and register the Candidate accordingly subject to the candidate's acceptance of the undertaking below:
            </p>
            <div class="important-note">
                Please note that your admission into the University will be subject to passing the School's examination and obtaining the University's minimum cut off marks from {$utmeYear} JAMB UTME. You will also be required to obtain a minimum of 75% attendance of lessons in all the subjects to be allowed to write examinations.
            </div>
            <div class="undertaking-section">
                <div class="undertaking-title">UNDERTAKING</div>
                <p style="text-align: justify; margin: 7px 0; font-size: 0.9rem; line-height: 1.3;">
                    <strong>I, {$studentName},</strong> the undersigned, hereby accept the provisional admission offered to me. I further accept that this offer may be withdrawn by the University within the duration of the study if it is discovered that I have not satisfied the entry requirements or that my entry qualification is otherwise than as presented at the time of registration.
                </p>
                <div class="signature-section">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">Signature of Student</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">Administrative Secretary</div>
                    </div>
                </div>
            </div>
            <div class="footer">
                <div class="registrar-section">
                    <div>Thank you</div>
                    <div style="margin-top: 6px;"><strong>For: Registrar</strong></div>
                </div>
                <div class="barcode-section">
                    <div class="barcode">
                        <svg width="110" height="35" xmlns="http://www.w3.org/2000/svg">
                            <rect x='5' y='10' width='2' height='20' fill='#2c3e50'/><rect x='8' y='20' width='1' height='10' fill='#2c3e50'/><rect x='10' y='7' width='2' height='23' fill='#2c3e50'/><rect x='13' y='20' width='1' height='10' fill='#2c3e50'/><rect x='15' y='10' width='2' height='20' fill='#2c3e50'/><rect x='18' y='20' width='1' height='10' fill='#2c3e50'/><rect x='20' y='13' width='2' height='17' fill='#2c3e50'/><rect x='23' y='20' width='1' height='10' fill='#2c3e50'/><rect x='25' y='13' width='2' height='17' fill='#2c3e50'/><rect x='28' y='20' width='1' height='10' fill='#2c3e50'/><rect x='30' y='13' width='2' height='17' fill='#2c3e50'/><rect x='33' y='20' width='1' height='10' fill='#2c3e50'/><rect x='35' y='8' width='2' height='22' fill='#2c3e50'/><rect x='1' y='3' width='2' height='27' fill='#2c3e50'/><rect x='40' y='3' width='2' height='27' fill='#2c3e50'/>
                        </svg>
                    </div>
                    <div class="barcode-text">{$applicationId}</div>
                </div>
            </div>
        </div>
        {$backButton}
        <button class="print-btn" onclick="window.print()">
            🖨️ Print Letter
        </button>
    </div>
</body>  
 </html>
HTML;

        return response($html)->header('Content-Type', 'text/html');
    }

    /**
     * Download admission letter for admitted students only
     */
    public function downloadAdmissionLetter($id)
    {
        try {
            $application = $this->sessionApplications()->findOrFail($id);
            
            // Only allow download if status is "Admitted"
            if ($application->status !== 'Admitted') {
                return redirect()->back()->with('error', 'Admission letter is only available for admitted students.');
            }
            
            // Return the admission letter view for download/print
            return $this->admissionLetter($id);
            
        } catch (\Exception $e) {
            Log::error('Admission letter download error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate admission letter.');
        }
    }

    public function confirmAdmission(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $application = $this->sessionApplications()->whereKey($id)->lockForUpdate()->firstOrFail();
                if ($application->status !== 'Admitted') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Only admitted applicants can be confirmed',
                    ], 400);
                }
                if (!$application->paidConfirmationFees()->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Verify the confirmation fee payment before confirming admission.',
                    ], 422);
                }

                $application->status = 'Confirmed';
                $application->save();

                $admissionNumber = app(ConfirmationNumber::class)->forApplication($application)
                    ?: $application->application_id;

                app(ConfirmedApplicantPhoto::class)->copy($application, $admissionNumber);

                return response()->json([
                    'success' => true,
                    'message' => 'Admission confirmed successfully',
                    'status' => $application->status,
                ]);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Applicant not found.'], 404);
        } catch (\Exception $e) {
            Log::error('Confirmation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm admission'
            ], 500);
        }
    }

    public function downloadConfirmationLetter($id)
    {
        try {
            $application = $this->sessionApplications()->findOrFail($id);
            
            // Only allow download if status is "Confirmed"
            if ($application->status !== 'Confirmed') {
                return redirect()->back()->with('error', 'Confirmation letter is only available for confirmed students.');
            }
            
            $fullName = collect([$application->firstname, $application->middlename, $application->surname])
                       ->filter()
                       ->implode(' ');
            
            // Generate confirmation letter content
            $letterContent = $this->generateConfirmationLetterPDF($application, $fullName);
            
            return $letterContent;
            
        } catch (\Exception $e) {
            Log::error('Confirmation letter download error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate confirmation letter.');
        }
    }

    private function generateConfirmationLetterPDF($applicant, $fullName)
    {
        $number = app(\App\Services\ConfirmationNumber::class)->forApplication($applicant);

        return $this->generateAdmissionLetterPDF($applicant, $fullName, $number, route('confirmations.index'));
    }

    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|string|in:Pending,Admitted',
        ]);
        $application = $this->sessionApplications('Pending')->findOrFail($id);

        try {
            $application->status = $data['status'];
            $application->save();

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully',
                'status' => $application->status
            ]);

        } catch (\Exception $e) {
            Log::error('Status update error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status'
            ], 500);
        }
    }

    public function admitAllPending(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
        ]);
        $session = app(AcademicSessionService::class)->viewing();
        abort_unless($session && (int) $session->id === (int) $data['academic_session_id'], 409, 'The viewing session changed. Reload this page.');

        $applications = DB::transaction(function () use ($session) {
            $applications = Application::where('academic_session_id', $session->id)
                ->where('status', 'Pending')
                ->lockForUpdate()
                ->get();

            if ($applications->isNotEmpty()) {
                Application::whereIn('id', $applications->modelKeys())
                    ->update(['status' => 'Admitted']);
                $applications->each(function ($application) {
                    $application->status = 'Admitted';
                });
            }

            return $applications;
        });
        $count = $applications->count();

        $emailsSent = 0;
        $emailFailures = 0;
        foreach ($applications as $application) {
            if (blank($application->email)) {
                Log::warning('Bulk admission email skipped because the application has no email address.', [
                    'application_id' => $application->id,
                ]);
                $emailFailures++;
                continue;
            }

            try {
                Mail::to($application->email)->send(new ApplicantAdmittedMail($application));
                $emailsSent++;
            } catch (\Throwable $exception) {
                report($exception);
                Log::error('Bulk admission email failed.', [
                    'application_id' => $application->id,
                    'exception' => get_class($exception),
                ]);
                $emailFailures++;
            }
        }

        $message = $count === 0
            ? 'No pending applications were found in this session.'
            : $count . ' pending application' . ($count === 1 ? '' : 's') . ' admitted; '
                . $emailsSent . ' admission email' . ($emailsSent === 1 ? '' : 's') . ' sent.'
                . ($emailFailures
                    ? ' ' . $emailFailures . ' email' . ($emailFailures === 1 ? '' : 's') . ' failed; check the application logs.'
                    : '');

        return response()->json([
            'success' => true,
            'count' => $count,
            'emails_sent' => $emailsSent,
            'email_failures' => $emailFailures,
            'message' => $message,
        ]);
    }

    public function exportConfirmations(Request $request)
    {
        try {
            $viewingSession = app(AcademicSessionService::class)->viewing();
            $selectedProgramme = $this->selectedProgramme($request);
            $confirmations = $this->sessionApplications()->where('status', 'Confirmed');
            $this->applyProgrammeFilter($confirmations, $selectedProgramme);
            $confirmations = $confirmations->get();
            
            $csvData = [];
            $csvData[] = ['S/N', 'Application ID', 'Full Name', 'Email', 'Phone', 'Application Type', 'Status', 'Date Confirmed'];
            
            $sn = 1;
            foreach ($confirmations as $confirmation) {
                $fullName = trim(($confirmation->firstname ?? '') . ' ' . ($confirmation->middlename ?? '') . ' ' . ($confirmation->surname ?? ''));
                
                $csvData[] = [
                    $sn++,
                    $confirmation->application_id ?? 'N/A',
                    $fullName ?: 'N/A',
                    $confirmation->email ?? 'N/A',
                    $confirmation->phone ?? 'N/A',
                    $confirmation->application_type ? ucwords(str_replace('_', ' ', $confirmation->application_type)) : 'N/A',
                    'Confirmed',
                    $confirmation->updated_at ? $confirmation->updated_at->format('d/m/Y H:i') : 'N/A'
                ];
            }
            
            $filename = 'confirmations_export_' . ($viewingSession ? str_replace('/', '-', $viewingSession->label) : 'no-session') . '_' . date('Y-m-d_H-i-s') . '.csv';
            
            $handle = fopen('php://temp', 'r+');
            foreach ($csvData as $row) {
                fputcsv($handle, $row);
            }
            rewind($handle);
            $csv = stream_get_contents($handle);
            fclose($handle);
            
            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
                
        } catch (\Exception $e) {
            Log::error('Export confirmations error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to export confirmations.');
        }
    }
}
