<x-app-layout title="Application control" :assets="$assets ?? []">
    <div class="container-fluid px-3 px-md-4">
        <div class="application-settings-page">
            <div class="settings-header">
                <div>
                    <h1 class="portal-page-title mb-1">Application control</h1>
                    <p class="settings-subtitle mb-0">Manage portal access, academic sessions, and applicant fees.</p>
                </div>
                <span class="settings-state {{ $registrationOpen ? 'is-open' : 'is-closed' }}">
                    <i class="fas {{ $registrationOpen ? 'fa-check-circle' : 'fa-lock' }} me-2"></i>
                    {{ $registrationOpen ? 'Open' : 'Closed' }}
                </span>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <div class="settings-panel status-panel">
                        <div class="panel-icon {{ $registrationOpen ? 'panel-icon-open' : 'panel-icon-closed' }}">
                            <i class="fas {{ $registrationOpen ? 'fa-door-open' : 'fa-lock' }}"></i>
                        </div>
                        <div class="panel-content">
                            <p class="panel-label mb-1">Current Status</p>
                            <h5 class="panel-title mb-2">
                                Application portal is {{ $registrationOpen ? 'open' : 'closed' }}
                            </h5>
                            <p class="panel-text mb-0">
                                @if($registrationOpen)
                                    New applicants can access the form and submit applications.
                                @else
                                    New applicants will see the closed message. Existing users can still log in.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="settings-panel action-panel">
                        <div>
                            <p class="panel-label mb-1">Quick Toggle</p>
                            <h5 class="panel-title mb-2">
                                {{ $registrationOpen ? 'Close applications' : 'Open applications' }}
                            </h5>
                            <p class="panel-text mb-3">
                                Change the portal status with one click.
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.registration.toggle') }}">
                            @csrf
                            <button type="submit" class="btn {{ $registrationOpen ? 'btn-danger' : 'btn-success' }} btn-lg w-100">
                                @if($registrationOpen)
                                    <i class="fas fa-lock me-2"></i>Close Portal
                                @else
                                    <i class="fas fa-unlock me-2"></i>Open Portal
                                @endif
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <nav class="settings-wizard-nav" aria-label="Application Control sections" role="tablist">
                <button type="button" class="wizard-step is-active" id="wizard-tab-1" role="tab" aria-selected="true" aria-controls="portal-access-step" data-step-target="1">
                    <span class="wizard-step-number">01</span><span>Portal Access</span>
                </button>
                <button type="button" class="wizard-step" id="wizard-tab-2" role="tab" aria-selected="false" aria-controls="academic-sessions-step" data-step-target="2">
                    <span class="wizard-step-number">02</span><span>Academic Sessions</span>
                </button>
                <button type="button" class="wizard-step" id="wizard-tab-3" role="tab" aria-selected="false" aria-controls="payment-fees-step" data-step-target="3">
                    <span class="wizard-step-number">03</span><span>Payment Fees</span>
                </button>
            </nav>

            <form method="POST" action="{{ route('admin.registration.update') }}" id="applicationControlForm" novalidate
                  data-initial-step="{{ $errors->hasAny(['application_fee_naira', 'administration_fee_naira', 'confirmation_fee_naira', 'school_fee_naira', 'school_fee_full_charge_naira', 'school_fee_instalment_charge_naira']) ? 3 : ($errors->hasAny(['academic_session_id', 'viewing_academic_session_id', 'new_session_start_year']) ? 2 : 1) }}">
                @csrf

                <section class="settings-panel settings-section form-panel mb-4 wizard-pane" id="portal-access-step" role="tabpanel" aria-labelledby="wizard-tab-1" data-step-panel="1">
                    <div class="section-heading">
                        <div>
                            <h5 class="panel-title mb-1" id="portal-access-heading" tabindex="-1">Application availability</h5>
                            <p class="panel-text mb-0">Choose whether new applicants can submit applications and set the message shown while the portal is closed.</p>
                        </div>
                    </div>
                    <input type="hidden" name="registration_open" value="0">
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-5">
                            <div class="access-switch h-100">
                                <div>
                                    <label class="form-label fw-bold mb-1" for="registrationOpen">Allow new applications</label>
                                    <p class="text-muted small mb-0">Turn this off to show the closed-page message.</p>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="registration_open" id="registrationOpen" value="1" {{ old('registration_open', $registrationOpen) ? 'checked' : '' }}>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <label class="form-label fw-bold" for="closedMessage">Closed-page message</label>
                            <textarea class="form-control" name="registration_closed_message" id="closedMessage" rows="3" required>{{ old('registration_closed_message', $closedMessage) }}</textarea>
                            @error('registration_closed_message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="wizard-actions wizard-actions-end">
                        <button type="button" class="btn btn-success wizard-next" data-next-step="2">Next <i class="fas fa-arrow-right ms-2"></i></button>
                    </div>
                </section>

                <section class="settings-panel settings-section form-panel mb-4 wizard-pane" id="academic-sessions-step" role="tabpanel" aria-labelledby="wizard-tab-2" data-step-panel="2">
                    <div class="section-heading">
                        <div>
                            <h5 class="panel-title mb-1" id="academic-sessions-heading" tabindex="-1">Registration and admin view</h5>
                            <p class="panel-text mb-0">Set the session for new registrations separately from the session administrators are currently viewing.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold" for="academicSession">Registration session</label>
                            <select class="form-select" name="academic_session_id" id="academicSession">
                                <option value="">Keep current session</option>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" {{ (string) old('academic_session_id', optional($activeSession)->id) === (string) $session->id ? 'selected' : '' }}>{{ $session->label }}{{ $session->is_active ? ' (Active)' : '' }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">New applicants are assigned to this session.</div>
                            @error('academic_session_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label fw-bold" for="newSessionYear">Create a session</label>
                            <input class="form-control" type="number" name="new_session_start_year" id="newSessionYear" min="2000" max="2100" value="{{ old('new_session_start_year') }}">
                            <div class="form-text">Creates a session without changing registration settings.</div>
                            @error('new_session_start_year')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold" for="viewingSession">Session to view and manage</label>
                            <select class="form-select" name="viewing_academic_session_id" id="viewingSession">
                                <option value="">Follow registration session</option>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" {{ (string) old('viewing_academic_session_id', $viewingSessionId) === (string) $session->id ? 'selected' : '' }}>{{ $session->label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Controls dashboard totals, applicants, admissions, confirmations, users, payments, and exports for administrators.</div>
                            @error('viewing_academic_session_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="wizard-actions">
                        <button type="button" class="btn btn-light wizard-back" data-previous-step="1"><i class="fas fa-arrow-left me-2"></i>Back</button>
                        <button type="button" class="btn btn-success wizard-next" data-next-step="3">Next <i class="fas fa-arrow-right ms-2"></i></button>
                    </div>
                </section>

                <section class="settings-panel settings-section form-panel mb-4 wizard-pane" id="payment-fees-step" role="tabpanel" aria-labelledby="wizard-tab-3" data-step-panel="3">
                    <div class="section-heading">
                        <div>
                            <h5 class="panel-title mb-1" tabindex="-1">Application and confirmation fees</h5>
                            <p class="panel-text mb-0">Enter checkout amounts in naira.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="applicationFee">Application fee (NGN)</label>
                            <input class="form-control" type="number" name="application_fee_naira" id="applicationFee" min="0.01" max="1000000" step="0.01" value="{{ old('application_fee_naira', number_format($applicationFee / 100, 2, '.', '')) }}" required>
                            @error('application_fee_naira')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="administrationFee">Administration fee (NGN)</label>
                            <input class="form-control" type="number" name="administration_fee_naira" id="administrationFee" min="0.01" max="1000000" step="0.01" value="{{ old('administration_fee_naira', number_format($administrationFee / 100, 2, '.', '')) }}" required>
                            @error('administration_fee_naira')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="confirmationFee">Confirmation fee (NGN)</label>
                            <input class="form-control" type="number" name="confirmation_fee_naira" id="confirmationFee" min="0.01" max="1000000" step="0.01" value="{{ old('confirmation_fee_naira', number_format($confirmationFee / 100, 2, '.', '')) }}" required>
                            <div class="form-text">Charged after admission.</div>
                            @error('confirmation_fee_naira')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <fieldset class="tuition-settings mt-4 pt-4" aria-describedby="tuition-settings-help">
                        <legend class="panel-title mb-1">School Fees</legend>
                        <p class="panel-text" id="tuition-settings-help">Set one amount for all programmes. Students can pay in full or in two instalments after admission is confirmed and their confirmation fee is verified.</p>
                        <div class="row g-3">
                            <div class="col-sm-6 col-xl-4">
                                @php($schoolFeeInput = old('school_fee_naira', $schoolFee === null ? '' : number_format($schoolFee / 100, 2, '.', '')))
                                <label class="form-label fw-bold" for="schoolFee">School fees amount (NGN)</label>
                                <input class="form-control @error('school_fee_naira') is-invalid @enderror" id="schoolFee"
                                       name="school_fee_naira" type="number" inputmode="decimal" min="0"
                                       max="{{ \App\Services\TuitionPayments::MAX_NAIRA }}" step="0.01"
                                       value="{{ is_scalar($schoolFeeInput) ? $schoolFeeInput : '' }}" aria-describedby="school-fee-help"
                                       @error('school_fee_naira') aria-invalid="true" @enderror>
                                <div class="form-text" id="school-fee-help">Enter 0 for free tuition or leave blank until the amount is set.</div>
                                @error('school_fee_naira')<div class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                            </div>
                            @foreach ([
                                'school_fee_full_charge_naira' => ['Full payment charge (NGN)', $fullPaymentCharge],
                                'school_fee_instalment_charge_naira' => ['Charge per instalment (NGN)', $instalmentCharge],
                            ] as $field => [$label, $charge])
                                <div class="col-sm-6 col-xl-4">
                                    @php($chargeInput = old($field, $charge === null ? '' : number_format($charge / 100, 2, '.', '')))
                                    <label class="form-label fw-bold" for="{{ $field }}">{{ $label }}</label>
                                    <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}"
                                           name="{{ $field }}" type="number" inputmode="decimal" min="0.01"
                                           max="{{ \App\Services\TuitionPayments::MAX_NAIRA }}" step="0.01"
                                           value="{{ is_scalar($chargeInput) ? $chargeInput : '' }}" aria-describedby="tuition-charge-help"
                                           @error($field) aria-invalid="true" @enderror>
                                    @error($field)<div class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                        <p class="form-text mb-0 mt-3" id="tuition-charge-help">
                            Each charge covers Paystack processing and the company’s share. Leave a charge blank to hide that option for new tuition bills.
                        </p>
                    </fieldset>
                    <div class="wizard-actions">
                        <button type="button" class="btn btn-light wizard-back" data-previous-step="2"><i class="fas fa-arrow-left me-2"></i>Back</button>
                        <div class="settings-actions">
                            <a href="{{ route('dashboard') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-save me-2"></i>Save Changes</button>
                        </div>
                    </div>
                </section>
            </form>

        </div>
    </div>

    <style>
        .application-settings-page {
            max-width: 1180px;
            margin: 0 auto;
            padding: 18px 0 28px;
        }

        .tuition-settings {
            min-inline-size: 0;
            border-block-start: 1px solid var(--portal-border);
        }

        .tuition-settings legend {
            float: none;
            width: auto;
        }

        .settings-header,
        .settings-panel {
            padding: 24px;
            border-radius: var(--portal-radius);
            background: var(--portal-surface);
            border: 1px solid var(--portal-border);
            box-shadow: var(--portal-shadow);
        }

        .settings-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .settings-subtitle,
        .panel-text {
            color: var(--portal-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .settings-state {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 112px;
            padding: 10px 16px;
            border-radius: 999px;
            font-weight: 700;
            white-space: nowrap;
        }

        .settings-state.is-open {
            color: #0f5132;
            background: #d1e7dd;
        }

        .settings-state.is-closed {
            color: #842029;
            background: #f8d7da;
        }

        .settings-panel {
            height: 100%;
        }

        .settings-wizard-nav {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-bottom: 18px;
            overflow: hidden;
            border: 1px solid var(--portal-border);
            border-radius: 8px;
            background: var(--portal-surface);
        }

        .wizard-step {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 62px;
            padding: 10px 14px;
            border: 0;
            border-inline-end: 1px solid var(--portal-border);
            background: var(--portal-surface);
            color: var(--portal-muted);
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
        }

        .wizard-step:last-child { border-inline-end: 0; }
        .wizard-step:hover, .wizard-step.is-active { background: var(--portal-soft); color: var(--portal-ink); }
        .wizard-step-number {
            display: inline-flex;
            width: 30px;
            height: 30px;
            flex: 0 0 30px;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--portal-border);
            border-radius: 50%;
            background: var(--portal-surface);
            color: var(--portal-muted);
            font-size: 10px;
        }
        .wizard-step.is-active .wizard-step-number { border-color: var(--portal-accent); background: var(--portal-accent); color: #fff; }
        .wizard-pane[hidden] { display: none !important; }
        .wizard-actions { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:24px; padding-top:18px; border-top:1px solid var(--portal-border); }
        .wizard-actions-end { justify-content:flex-end; }

        .section-heading {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--portal-border);
        }

        .status-panel {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .action-panel {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .panel-icon {
            width: 64px;
            height: 64px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex: 0 0 auto;
        }

        .panel-icon-open {
            color: #198754;
            background: #eaf7ef;
        }

        .panel-icon-closed {
            color: #dc3545;
            background: #fff0f1;
        }

        .panel-label {
            color: var(--portal-muted);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .panel-title {
            color: var(--portal-ink);
            font-weight: 700;
        }

        .access-switch {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 18px;
            border-radius: 8px;
            background: var(--portal-canvas);
            border: 1px solid var(--portal-border);
        }

        .access-switch .form-check-input {
            width: 3.4rem;
            height: 1.8rem;
            cursor: pointer;
        }

        .form-panel textarea {
            border-color: #d8dee8;
            border-radius: 8px;
            resize: vertical;
        }

        .form-panel textarea:focus,
        .access-switch .form-check-input:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.15);
        }

        .settings-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        @media (max-width: 767.98px) {
            .settings-wizard-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .wizard-step:nth-child(2) { border-inline-end: 0; }
            .wizard-step:nth-child(-n+2) { border-bottom: 1px solid var(--portal-border); }
            .wizard-actions { align-items:stretch; flex-direction:column-reverse; }
            .wizard-actions .btn, .wizard-actions > div { width:100%; }
            .settings-actions { justify-content:space-between; }
        }

        @media (max-width: 420px) {
            .wizard-step { gap:6px; padding:9px 8px; font-size:12px; }
            .wizard-step-number { width:26px; height:26px; flex-basis:26px; }
        }

        @media (max-width: 767.98px) {
            .settings-header,
            .status-panel,
            .access-switch {
                align-items: flex-start;
                flex-direction: column;
            }

            .settings-state {
                min-width: auto;
            }

            .settings-panel {
                padding: 20px;
            }

            .legacy-summary {
                margin-left: 0;
            }

            .legacy-section .form-text {
                display: block;
                margin: 10px 0 0 !important;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabs = Array.from(document.querySelectorAll('[data-step-target]'));
            const panels = Array.from(document.querySelectorAll('[data-step-panel]'));
            const settingsForm = document.getElementById('applicationControlForm');

            function showStep(stepNumber, focusPanel) {
                panels.forEach(function (panel) {
                    panel.hidden = panel.dataset.stepPanel !== String(stepNumber);
                });
                tabs.forEach(function (tab) {
                    const isActive = tab.dataset.stepTarget === String(stepNumber);
                    tab.classList.toggle('is-active', isActive);
                    tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    tab.tabIndex = isActive ? 0 : -1;
                });

                if (focusPanel) {
                    const panel = document.querySelector('[data-step-panel="' + stepNumber + '"]');
                    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    panel.querySelector('h5')?.focus({ preventScroll: true });
                }
            }

            function validatePanel(panel) {
                const fields = Array.from(panel.querySelectorAll('input, select, textarea'));
                const invalidField = fields.find(function (field) {
                    return !field.checkValidity();
                });

                if (invalidField) {
                    showStep(panel.dataset.stepPanel, false);
                    invalidField.reportValidity();
                    invalidField.focus();
                    return false;
                }

                return true;
            }

            tabs.forEach(function (tab, index) {
                tab.addEventListener('click', function () {
                    showStep(tab.dataset.stepTarget, true);
                });

                tab.addEventListener('keydown', function (event) {
                    const offset = document.documentElement.dir === 'rtl' ? -1 : 1;
                    const nextIndex = {
                        ArrowRight: (index + offset + tabs.length) % tabs.length,
                        ArrowLeft: (index - offset + tabs.length) % tabs.length,
                        Home: 0,
                        End: tabs.length - 1,
                    }[event.key];
                    if (nextIndex !== undefined) {
                        event.preventDefault();
                        showStep(tabs[nextIndex].dataset.stepTarget, false);
                        tabs[nextIndex].focus();
                    }
                });
            });

            document.querySelectorAll('[data-next-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const currentPanel = button.closest('[data-step-panel]');
                    if (validatePanel(currentPanel)) {
                        showStep(button.dataset.nextStep, true);
                    }
                });
            });

            document.querySelectorAll('[data-previous-step]').forEach(function (button) {
                button.addEventListener('click', function () {
                    showStep(button.dataset.previousStep, true);
                });
            });

            settingsForm.addEventListener('submit', function (event) {
                for (const panel of panels.filter(function (item) { return item.closest('#applicationControlForm'); })) {
                    if (!validatePanel(panel)) {
                        event.preventDefault();
                        showStep(panel.dataset.stepPanel, true);
                        return;
                    }
                }
            });

            showStep(settingsForm.dataset.initialStep, false);
        });
    </script>
</x-app-layout>
