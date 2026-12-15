<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Setting;
use App\Services\AcademicSessionService;
use App\Services\ApplicantFees;
use App\Services\TuitionPayments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationSettingsController extends Controller
{
    /**
     * Show registration settings
     */
    public function index()
    {
        $registrationOpen = Setting::getSetting('registration_open', true);
        $closedMessage = Setting::getSetting('registration_closed_message', 'Application portal is currently closed. Please try again later.');
        $sessions = AcademicSession::orderByDesc('start_year')->get();
        $activeSession = app(AcademicSessionService::class)->current();
        $fees = ApplicantFees::checkoutAmounts();

        return view('admin.registration-settings', [
            'registrationOpen' => $registrationOpen,
            'closedMessage' => $closedMessage,
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'viewingSessionId' => Setting::getSetting('viewing_academic_session_id'),
            'applicationFee' => $fees['application_fee'],
            'administrationFee' => $fees['administration_fee'],
            'confirmationFee' => $fees['confirmation_fee'],
            'schoolFee' => Setting::getSetting('school_fee'),
            'fullPaymentCharge' => Setting::getSetting('school_fee_full_charge'),
            'instalmentCharge' => Setting::getSetting('school_fee_instalment_charge'),
        ]);
    }

    /**
     * Toggle registration status
     */
    public function toggle(Request $request)
    {
        $currentStatus = Setting::getSetting('registration_open', true);
        $newStatus = !$currentStatus;

        Setting::setSetting('registration_open', $newStatus ? '1' : '0', 'boolean', 'Whether application portal is open for new applicants');

        $status = $newStatus ? 'OPEN' : 'CLOSED';

        return back()->with('success', "Application portal is now {$status}.");
    }

    /**
     * Update registration settings
     */
    public function update(Request $request)
    {
        $chargeRules = [
            'bail', 'sometimes', 'nullable', 'numeric', 'min:0.01', 'max:' . TuitionPayments::MAX_NAIRA,
            'regex:/^\d+(?:\.\d{1,2})?$/D',
        ];
        $data = $request->validate([
            'registration_open' => 'required|boolean',
            'registration_closed_message' => 'required|string|max:500',
            'application_fee_naira' => 'required|numeric|min:0.01|max:1000000',
            'administration_fee_naira' => 'required|numeric|min:0.01|max:1000000',
            'confirmation_fee_naira' => 'required|numeric|min:0.01|max:1000000',
            'school_fee_naira' => [
                'bail', 'sometimes', 'nullable', 'numeric', 'min:0', 'max:' . TuitionPayments::MAX_NAIRA,
                'regex:/^\d+(?:\.\d{1,2})?$/D',
                function ($attribute, $value, $fail) {
                    if ($value > 0 && $value < TuitionPayments::MIN_NAIRA_FOR_INSTALMENTS) {
                        $fail('Enter 0 for free tuition or at least ₦100 to allow two instalments.');
                    }
                },
            ],
            'school_fee_full_charge_naira' => $chargeRules,
            'school_fee_instalment_charge_naira' => $chargeRules,
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
            'viewing_academic_session_id' => 'nullable|exists:academic_sessions,id',
            'new_session_start_year' => 'nullable|integer|min:2000|max:2100|unique:academic_sessions,start_year',
        ], [
            'school_fee_naira.regex' => 'Enter school fees with up to two decimal places.',
        ], [
            'school_fee_naira' => 'school fees amount',
            'school_fee_full_charge_naira' => 'full payment charge',
            'school_fee_instalment_charge_naira' => 'charge per instalment',
        ]);

        DB::transaction(function () use ($request, $data) {
            Setting::setSetting('registration_open', $request->registration_open ? '1' : '0', 'boolean');
            Setting::setSetting('registration_closed_message', $request->registration_closed_message, 'string');
            Setting::setSetting('application_fee', (int) round($request->application_fee_naira * 100), 'integer');
            Setting::setSetting('administration_fee', (int) round($request->administration_fee_naira * 100), 'integer');
            Setting::setSetting('confirmation_fee', (int) round($request->confirmation_fee_naira * 100), 'integer');

            foreach (['school_fee', 'school_fee_full_charge', 'school_fee_instalment_charge'] as $setting) {
                $field = $setting . '_naira';
                if (!array_key_exists($field, $data)) {
                    continue;
                }

                if ($data[$field] === null) {
                    Setting::where('key', $setting)->delete();
                } else {
                    Setting::setSetting($setting, (int) round($data[$field] * 100), 'integer');
                }
            }

            if ($request->filled('new_session_start_year')) {
                app(AcademicSessionService::class)->create((int) $request->new_session_start_year, false);
            }
            if ($request->filled('academic_session_id')) {
                AcademicSession::query()->update(['is_active' => false]);
                AcademicSession::whereKey($request->academic_session_id)->update(['is_active' => true]);
            }

            if ($request->has('viewing_academic_session_id')) {
                Setting::setSetting('viewing_academic_session_id', $request->input('viewing_academic_session_id') ?: null, 'integer');
            }
        });

        return back()->with('success', 'Application settings updated successfully.');
    }

}
