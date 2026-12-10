<x-app-layout layout="portal" :assets="$assets ?? []">
    @php
        $dashboardSession = $isAdmin ? $currentSession : auth()->user()->academicSession;
    @endphp

    <header class="dashboard-hero">
        <div class="dashboard-hero__intro">
            <h1>{{ $isAdmin ? 'Administration dashboard' : 'Applicant dashboard' }}</h1>
            <p>
                @if ($isAdmin)
                    Review enrollment activity for the selected academic session.
                @elseif ($hasSubmitted)
                    Check your status and download your biodata slip.
                @else
                    Complete the form to submit your application for review.
                @endif
            </p>
        </div>

        @if ($isAdmin || $dashboardSession)
            <div class="dashboard-session">
                <span class="dashboard-session__icon"><x-portal-icon name="Calendar" size="22" /></span>
                <div>
                    <span>Academic session</span>
                    <strong>{{ $dashboardSession ? $dashboardSession->label : 'No session selected' }}</strong>
                    @if ($isAdmin && auth()->user()->canAccessAdminMenu('admin.settings'))
                        <a href="{{ route('admin.registration.index') }}">Change in Settings</a>
                    @endif
                </div>
            </div>
        @endif
    </header>

    @if ($isAdmin)
        @include('dashboards.admin-overview')
    @elseif ($hasSubmitted)
        @include('dashboards.application-overview')
    @else
        <section class="dashboard-card application-form-wrapper" aria-labelledby="application-form-title">
            <header class="wizard-header">
                <div class="dashboard-card__heading">
                    <span class="portal-icon-tile"><x-portal-icon name="Edit Square" size="22" /></span>
                    <div>
                        <h2 id="application-form-title" tabindex="-1">Application form</h2>
                        <p>Have your passport photo and academic results ready.</p>
                    </div>
                </div>

                <div class="progress-container">
                    <div class="progress-header">
                        <span>Application progress</span>
                        <span id="progressStep" aria-live="polite">Step 1 of 3</span>
                    </div>
                    <div class="progress-bar-bg" id="applicationProgress" role="progressbar" aria-label="Application progress"
                         aria-valuemin="0" aria-valuemax="3" aria-valuenow="1" aria-valuetext="Step 1 of 3">
                        <div id="progressBar" class="progress-bar-fill" style="width: 33.333%"></div>
                    </div>
                    <ol class="progress-steps" aria-label="Application steps" role="list">
                        <li class="step-indicator active" aria-current="step">
                            <span class="step-icon"><x-portal-icon name="Profile" size="17" /></span> Personal
                        </li>
                        <li class="step-indicator">
                            <span class="step-icon"><x-portal-icon name="Paper" size="17" /></span> Academic
                        </li>
                        <li class="step-indicator">
                            <span class="step-icon"><x-portal-icon name="Tick Square" size="17" /></span> Review
                        </li>
                    </ol>
                </div>
            </header>

                    <form method="POST" action="{{ route('application.submit') }}" enctype="multipart/form-data" id="applicationForm">
                        @csrf

                        <!-- Step 1: Personal Information -->
                        <div class="step-content active" id="step-1">
                            <div class="step-card">
                                <div class="step-body">
                                    <!-- Enhanced Photo Upload Section -->
                                    <div class="photo-upload-section">
                                        <div class="photo-upload-container">
                                            <div class="photo-preview-wrapper">
                                                <div class="photo-preview-circle">
                                                    <img id="photoPreview" src="{{ asset('images/person.png') }}" 
                                                         alt="Passport photo preview" class="photo-preview-img">
                                                </div>
                                            </div>
                                            <div class="photo-upload-controls">
                                                <input type="file" id="photoInput" name="photo" accept="image/*"
                                                       class="visually-hidden" aria-describedby="photoRequirements" onchange="previewPhoto(event)" required>
                                                <label for="photoInput" class="portal-button portal-button--secondary photo-upload-btn">
                                                    <x-portal-icon name="Upload" size="18" /> <span id="photoUploadLabel">Choose photo</span>
                                                </label>
                                                <div class="photo-requirements">
                                                    <small id="photoRequirements">JPG or PNG, up to 2 MB. Passport size recommended.</small>
                                                </div>
                                                <div id="photoInputError" class="error-message d-none" role="alert" aria-live="polite">
                                                    Please select a photo before proceeding.
                                                </div>
                                                @error('photo')<div class="error-message">{{ $message }}</div>@enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Professional Form Fields -->
                                    <div class="form-sections">
                                        <!-- Basic Information Section -->
                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-id-card me-2"></i>Basic Information</h4>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Matriculation Number</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-hashtag input-icon"></i>
                                                            <input type="text" name="application_id" 
                                                                   class="form-control" 
                                                                   value="{{ auth()->user()->mat_id }}" readonly>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Surname <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-user input-icon"></i>
                                                            <input type="text" name="surname" class="form-control" 
                                                                   value="{{ auth()->user()->last_name }}" required>
                                                        </div>
                                                        @error('surname')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">First Name <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-user input-icon"></i>
                                                            <input type="text" name="firstname" class="form-control" 
                                                                   value="{{ auth()->user()->first_name }}" required>
                                                        </div>
                                                        @error('firstname')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row g-3 mt-2">
                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Middle Name</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-user input-icon"></i>
                                                            <input type="text" name="middlename" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Date of Birth <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-calendar input-icon"></i>
                                                            <input type="date" name="dob" class="form-control" required>
                                                        </div>
                                                        @error('dob')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6 col-lg-4">
                                                    <div class="form-group">
                                                        <label class="form-label">Gender <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-venus-mars input-icon"></i>
                                                            <select name="gender" class="form-control" required>
                                                                <option value="">-- Select Gender --</option>
                                                                <option value="Male">Male</option>
                                                                <option value="Female">Female</option>
                                                                <option value="Other">Other</option>
                                                            </select>
                                                        </div>
                                                        @error('gender')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Contact Information Section -->
                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-phone me-2"></i>Contact Information</h4>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Phone Number <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-phone input-icon"></i>
                                                            <input type="text" name="phone" class="form-control" required>
                                                        </div>
                                                        @error('phone')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Email Address <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-envelope input-icon"></i>
                                                            <input type="email" name="email" class="form-control" 
                                                                   value="{{ auth()->user()->email }}" required>
                                                        </div>
                                                        @error('email')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Place of Birth</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-map-marker-alt input-icon"></i>
                                                            <input type="text" name="place_of_birth" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Location Information Section -->
                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-map me-2"></i>Location Information</h4>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">State <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-flag input-icon"></i>
                                                            <select name="state" id="state" class="form-control" required onchange="populateLGA()">
                                                                <option value="">-- Select State --</option>
                                                                <option value="Abia">Abia</option>
                                                                <option value="Adamawa">Adamawa</option>
                                                                <option value="Akwa Ibom">Akwa Ibom</option>
                                                                <option value="Anambra">Anambra</option>
                                                                <option value="Bauchi">Bauchi</option>
                                                                <option value="Bayelsa">Bayelsa</option>
                                                                <option value="Benue">Benue</option>
                                                                <option value="Borno">Borno</option>
                                                                <option value="Cross River">Cross River</option>
                                                                <option value="Delta">Delta</option>
                                                                <option value="Ebonyi">Ebonyi</option>
                                                                <option value="Edo">Edo</option>
                                                                <option value="Ekiti">Ekiti</option>
                                                                <option value="Enugu">Enugu</option>
                                                                <option value="FCT">FCT</option>
                                                                <option value="Gombe">Gombe</option>
                                                                <option value="Imo">Imo</option>
                                                                <option value="Jigawa">Jigawa</option>
                                                                <option value="Kaduna">Kaduna</option>
                                                                <option value="Kano">Kano</option>
                                                                <option value="Katsina">Katsina</option>
                                                                <option value="Kebbi">Kebbi</option>
                                                                <option value="Kogi">Kogi</option>
                                                                <option value="Kwara">Kwara</option>
                                                                <option value="Lagos">Lagos</option>
                                                                <option value="Nasarawa">Nasarawa</option>
                                                                <option value="Niger">Niger</option>
                                                                <option value="Ogun">Ogun</option>
                                                                <option value="Ondo">Ondo</option>
                                                                <option value="Osun">Osun</option>
                                                                <option value="Oyo">Oyo</option>
                                                                <option value="Plateau">Plateau</option>
                                                                <option value="Rivers">Rivers</option>
                                                                <option value="Sokoto">Sokoto</option>
                                                                <option value="Taraba">Taraba</option>
                                                                <option value="Yobe">Yobe</option>
                                                                <option value="Zamfara">Zamfara</option>
                                                            </select>
                                                        </div>
                                                        @error('state')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">LGA <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-map-pin input-icon"></i>
                                                            <select name="lga" id="lga" class="form-control" required>
                                                                <option value="">-- Select State First --</option>
                                                            </select>
                                                        </div>
                                                        @error('lga')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Town</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-city input-icon"></i>
                                                            <input type="text" name="town" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Country <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-globe input-icon"></i>
                                                            <input type="text" name="country" class="form-control" value="Nigeria" required>
                                                        </div>
                                                        @error('country')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <label class="form-label">Home Address</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-home input-icon"></i>
                                                            <input type="text" name="home_address" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Guardian Information Section -->
                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-users me-2"></i>Guardian Information</h4>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Guardian Name</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-user-shield input-icon"></i>
                                                            <input type="text" name="guardian" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Guardian Phone</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-phone input-icon"></i>
                                                            <input type="text" name="guardian_phone" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <label class="form-label">Guardian Address</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-map-marker-alt input-icon"></i>
                                                            <input type="text" name="guardian_address" class="form-control">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Application Type Section -->
                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-graduation-cap me-2"></i>Application Information</h4>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12">
                                                    <div class="form-group">
                                                        <label class="form-label">Application Type <span class="required">*</span></label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-scroll input-icon"></i>
                                                            <select name="application_type" class="form-control" required>
                                                                <option value="">-- Select Application Type --</option>
                                                                <option value="Matric Arts">Matric Arts</option>
                                                                <option value="Matric Arabic & Islamic Studies">Matric Arabic & Islamic Studies</option>
                                                                <option value="Matric Management Sciences">Matric Management Sciences</option>
                                                                <option value="Matric Science">Matric Science</option>
                                                                <option value="Matric Social Sciences">Matric Social Sciences</option>
                                                                <option value="Matric Law">Matric Law</option>
                                                                <option value="Remedial Arts">Remedial Arts</option>
                                                                <option value="Remedial Arabic & Islamic Studies">Remedial Arabic & Islamic Studies</option>
                                                                <option value="Remedial Management Sciences">Remedial Management Sciences</option>
                                                                <option value="Remedial Science">Remedial Science</option>
                                                                <option value="Remedial Social Sciences">Remedial Social Sciences</option>
                                                                <option value="Remedial Law">Remedial Law</option>
                                                                <option value="JAMB Training Science">JAMB Training Science</option>
                                                                <option value="JAMB Training Accounting">JAMB Training Accounting</option>
                                                                <option value="JAMB Training Economics">JAMB Training Economics</option>
                                                                <option value="JAMB Training Political Science">JAMB Training Political Science</option>
                                                                <option value="JAMB Training Sociology">JAMB Training Sociology</option>
                                                                <option value="JAMB Training Business Admin">JAMB Training Business Admin</option>
                                                                <option value="JAMB Training Public Admin">JAMB Training Public Admin</option>
                                                            </select>
                                                        </div>
                                                        @error('application_type')<div class="error-message">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    

                        <!-- Step 2: Academic Records & Documents -->
                        <div class="step-content" id="step-2">
                            <div class="step-card">
                                <div class="step-body">
                                    <!-- Schools Attended Section -->
                                    <div class="form-section">
                                        <div class="section-header">
                                            <h4><i class="fas fa-school me-2"></i>Schools Attended</h4>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label class="form-label">School Name <span class="required">*</span></label>
                                                    <div class="input-wrapper">
                                                        <i class="fas fa-building input-icon"></i>
                                                        <input type="text" name="school_name[]" 
                                                               class="form-control" 
                                                               placeholder="Enter school name" required>
                                                    </div>
                                                    @error('school_name.*')<div class="error-message">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <div class="form-group">
                                                    <label class="form-label">From Year <span class="required">*</span></label>
                                                    <div class="input-wrapper">
                                                        <i class="fas fa-calendar input-icon"></i>
                                                        <select name="school_from[]" class="form-control year-select" required>
                                                            <option value="">-- Select Year --</option>
                                                            @for($year = date('Y'); $year >= 1960; $year--)
                                                                <option value="{{ $year }}">{{ $year }}</option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                    @error('school_from.*')<div class="error-message">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-3">
                                                <div class="form-group">
                                                    <label class="form-label">To Year <span class="required">*</span></label>
                                                    <div class="input-wrapper">
                                                        <i class="fas fa-calendar input-icon"></i>
                                                        <select name="school_to[]" class="form-control year-select" required>
                                                            <option value="">-- Select Year --</option>
                                                            @for($year = date('Y'); $year >= 1960; $year--)
                                                                <option value="{{ $year }}">{{ $year }}</option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                    @error('school_to.*')<div class="error-message">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- O'Level Results Section -->
                                    <div class="form-section">
                                        <div class="section-header">
                                            <h4><i class="fas fa-certificate me-2"></i>O'Level Results</h4>
                                        </div>
                                        
                                        <div class="olevel-container">
                                            <div class="row g-2">
                                                @php
                                                    $olevelSubjectGroups = [
                                                        'General Requirements' => [
                                                            'English Language',
                                                            'Mathematics',
                                                            'Civic Education',
                                                        ],
                                                        'Science Subjects' => [
                                                            'Physics',
                                                            'Chemistry',
                                                            'Biology',
                                                            'Further Mathematics',
                                                            'Geography',
                                                            'Agricultural Science',
                                                            'Technical Drawing',
                                                            'Yoruba',
                                                            'Igbo',
                                                            'Hausa',
                                                        ],
                                                        'Arts Subjects' => [
                                                            'Literature in English',
                                                            'Government',
                                                            'History',
                                                            'Christian Religious Studies',
                                                            'Islamic Religious Studies',
                                                            'Yoruba',
                                                            'Igbo',
                                                            'Hausa',
                                                            'Economics',
                                                        ],
                                                        'Commercial Subjects' => [
                                                            'Economics',
                                                            'Accounting',
                                                            'Commerce',
                                                            'Office Practice',
                                                            'Further Mathematics',
                                                            'Book Keeping',
                                                            'Agricultural Science',
                                                            'Biology',
                                                            'Yoruba',
                                                            'Igbo',
                                                            'Hausa',
                                                        ],
                                                        'Trade Subjects' => [
                                                            'Animal Husbandry',
                                                            'Carpentry and Joinery',
                                                            'Catering Craft Practice',
                                                            'Data Processing',
                                                            'Garment Making',
                                                            'Photography',
                                                            'Welding and Fabrication',
                                                            'GSM Phone Repairs',
                                                            'Marketing',
                                                            'Plumbing',
                                                            'Tourism',
                                                            'Upholstery',
                                                        ],
                                                    ];
                                                @endphp

                                                <!-- First Sitting -->
                                                <div class="col-12">
                                                    <div class="exam-sitting-card">
                                                        <div class="exam-sitting-header">
                                                            <h5><i class="fas fa-file-alt me-2"></i>First Sitting</h5>
                                                        </div>
                                                        
                                                        <div class="exam-details">
                                                            <div class="row g-2">
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Type <span class="required">*</span></label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-clipboard input-icon"></i>
                                                                            <select name="first_exam_type" class="form-control" required>
                                                                                <option value="">-- Select Exam Type --</option>
                                                                              <option value="WAEC">WAEC</option>
                                                                              <option value="NECO">NECO</option>
                                                                              <option value="NABTEB">NABTEB</option>
                                                                              <option value="NBAIS">NBAIS</option>
                                                                            </select>
                                                                        </div>
                                                                        @error('first_exam_type')<div class="error-message">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Year <span class="required">*</span></label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-calendar input-icon"></i>
                                                                            <select name="first_exam_year" class="form-control year-select" required>
                                                                                <option value="">-- Select Year --</option>
                                                                                @for($year = date('Y'); $year >= 1980; $year--)
                                                                                    <option value="{{ $year }}">{{ $year }}</option>
                                                                                @endfor
                                                                            </select>
                                                                        </div>
                                                                        @error('first_exam_year')<div class="error-message">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Number <span class="required">*</span></label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-hashtag input-icon"></i>
                                                                            <input type="text" name="first_exam_number" 
                                                                                   class="form-control" 
                                                                                   placeholder="e.g. 12345678" required>
                                                                        </div>
                                                                        @error('first_exam_number')<div class="error-message">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Center Number <span class="required">*</span></label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-map-marker-alt input-icon"></i>
                                                                            <input type="text" name="first_center_number" 
                                                                                   class="form-control" 
                                                                                   placeholder="e.g. 12345" required>
                                                                        </div>
                                                                        @error('first_center_number')<div class="error-message">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Subjects Table -->
                                                        <div class="subjects-table-container">
                                                            <div class="table-responsive">
                                                                <table class="table subjects-table">
                                                                    <thead>
                                                                        <tr>
                                                                            <th width="70%">Subject</th>
                                                                            <th width="30%">Grade</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @for ($i = 1; $i <= 9; $i++)
                                                                        <tr>
                                                                            <td>
                                                                                <select name="first_subject[]" class="form-control" required>
                                                                                    <option value="">-- Select Subject --</option>
                                                                                    @foreach($olevelSubjectGroups as $groupName => $subjects)
                                                                                        <optgroup label="{{ $groupName }}">
                                                                                            @foreach($subjects as $subject)
                                                                                                <option value="{{ $subject }}">{{ $subject }}</option>
                                                                                            @endforeach
                                                                                        </optgroup>
                                                                                    @endforeach
                                                                                </select>
                                                                            </td>
                                                                            <td>
                                                                                <select name="first_grade[]" class="form-control" required>
                                                                                    <option value="">-- Grade --</option>
                                                                                    <option value="A1">A1</option>
                                                                                    <option value="B2">B2</option>
                                                                                    <option value="B3">B3</option>
                                                                                    <option value="C4">C4</option>
                                                                                    <option value="C5">C5</option>
                                                                                    <option value="C6">C6</option>
                                                                                    <option value="D7">D7</option>
                                                                                    <option value="E8">E8</option>
                                                                                    <option value="F9">F9</option>
                                                                                </select>
                                                                            </td>
                                                                        </tr>
                                                                        @endfor
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                            <div id="subjectSelectionError" class="error-message d-none" role="alert" aria-live="polite">
                                                                Please select all 9 subjects and grades before proceeding.
                                                            </div>
                                                            @error('first_subject.*')<div class="error-message">{{ $message }}</div>@enderror
                                                            @error('first_grade.*')<div class="error-message">{{ $message }}</div>@enderror
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12" id="addSecondSittingPanel">
                                                    <div class="second-sitting-prompt">
                                                        <div class="second-sitting-prompt-text">
                                                            <div class="second-sitting-icon">
                                                                <i class="fas fa-plus"></i>
                                                            </div>
                                                            <div>
                                                                <h5 class="mb-1">Have a second sitting?</h5>
                                                                <p class="mb-0">Add another exam result if the applicant used two sittings.</p>
                                                            </div>
                                                        </div>
                                                        <button type="button" class="btn btn-success" id="addSecondSittingBtn">
                                                            <i class="fas fa-plus me-2"></i>Add Second Sitting
                                                        </button>
                                                    </div>
                                                </div>

                                                <!-- Second Sitting -->
                                                <div class="col-12 d-none" id="secondSittingSection">
                                                    <div class="exam-sitting-card">
                                                        <div class="exam-sitting-header">
                                                            <div>
                                                                <h5><i class="fas fa-file-alt me-2"></i>Second Sitting</h5>
                                                                <small class="text-muted">Optional exam result details</small>
                                                            </div>
                                                            <button type="button" class="btn btn-sm btn-outline-danger" id="removeSecondSittingBtn">
                                                                <i class="fas fa-times me-1"></i>Remove
                                                            </button>
                                                        </div>
                                                        
                                                        <div class="exam-details">
                                                            <div class="row g-2">
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Type</label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-clipboard input-icon"></i>
                                                                            <select name="second_exam_type" class="form-control">
                                                                                <option value="">-- Select Exam Type --</option>
                                                                              <option value="WAEC">WAEC</option>
                                                                              <option value="NECO">NECO</option>
                                                                              <option value="NABTEB">NABTEB</option>
                                                                              <option value="NBAIS">NBAIS</option>
                                                                          </select>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Year</label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-calendar input-icon"></i>
                                                                            <select name="second_exam_year" class="form-control year-select">
                                                                                <option value="">-- Select Year --</option>
                                                                                @for($year = date('Y'); $year >= 1980; $year--)
                                                                                    <option value="{{ $year }}">{{ $year }}</option>
                                                                                @endfor
                                                                            </select>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Exam Number</label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-hashtag input-icon"></i>
                                                                            <input type="text" name="second_exam_number" 
                                                                                   class="form-control" 
                                                                                   placeholder="e.g. 12345678">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-12 col-sm-6">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Center Number</label>
                                                                        <div class="input-wrapper">
                                                                            <i class="fas fa-map-marker-alt input-icon"></i>
                                                                            <input type="text" name="second_center_number" 
                                                                                   class="form-control" 
                                                                                   placeholder="e.g. 12345">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Subjects Table -->
                                                        <div class="subjects-table-container">
                                                            <div class="table-responsive">
                                                                <table class="table subjects-table">
                                                                    <thead>
                                                                        <tr>
                                                                            <th width="70%">Subject</th>
                                                                            <th width="30%">Grade</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @for ($i = 1; $i <= 9; $i++)
                                                                        <tr>
                                                                            <td>
                                                                                <select name="second_subject[]" class="form-control">
                                                                                    <option value="">-- Select Subject --</option>
                                                                                    @foreach($olevelSubjectGroups as $groupName => $subjects)
                                                                                        <optgroup label="{{ $groupName }}">
                                                                                            @foreach($subjects as $subject)
                                                                                                <option value="{{ $subject }}">{{ $subject }}</option>
                                                                                            @endforeach
                                                                                        </optgroup>
                                                                                    @endforeach
                                                                                </select>
                                                                            </td>
                                                                            <td>
                                                                                <select name="second_grade[]" class="form-control">
                                                                                    <option value="">-- Grade --</option>
                                                                                    <option value="A1">A1</option>
                                                                                    <option value="B2">B2</option>
                                                                                    <option value="C4">C4</option>
                                                                                    <option value="C5">C5</option>
                                                                                    <option value="C6">C6</option>
                                                                                    <option value="D7">D7</option>
                                                                                    <option value="E8">E8</option>
                                                                                    <option value="F9">F9</option>
                                                                                </select>
                                                                            </td>
                                                                        </tr>
                                                                        @endfor
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- JAMB Details Section -->
                                    <div class="form-section">
                                        <div class="section-header">
                                            <h4><i class="fas fa-bookmark me-2"></i>JAMB Details</h4>
                                        </div>
                                        <div class="jamb-details-card">
                                            <div class="row g-2">
                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">JAMB Registration Number</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-hashtag input-icon"></i>
                                                            <input type="text" name="jamb_no" class="form-control" 
                                                                   placeholder="Enter JAMB registration number">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">JAMB Score</label>
                                                        <div class="input-wrapper">
                                                            <i class="fas fa-chart-bar input-icon"></i>
                                                            <input type="number" name="jamb_score" class="form-control" 
                                                                   placeholder="Enter your JAMB score" min="0" max="400">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <!-- Step 3: Review & Submit -->
                        <div class="step-content" id="step-3">
                            <div class="step-card">
                                <div class="step-header">
                                    <div class="step-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="step-title">
                                        <h3>Review and submit</h3>
                                    </div>
                                </div>

                                <div class="step-body">
                                    <div class="review-section">
                                        <div class="review-notice">
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle me-2"></i>
                                                Check your details before submitting. You may no longer be able to edit the application after submission.
                                            </div>
                                        </div>

                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-eye me-2"></i>Application Preview</h4>
                                            </div>
                                            <div class="preview-card" id="applicationPreviewCard">
                                                <div class="preview-header-meta">
                                                    <div class="preview-badge" id="previewCompletionBadge">
                                                        <i class="fas fa-clipboard-check"></i>
                                                        <span id="previewCompletionText">0 of 0 required complete</span>
                                                    </div>
                                                    <div class="preview-badge" id="previewSubjectBadge">
                                                        <i class="fas fa-book-open"></i>
                                                        <span id="previewSubjectText">0/9 subjects selected</span>
                                                    </div>
                                                </div>

                                                <div class="row g-3">
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Matric Number</span>
                                                            <span class="preview-value" id="previewApplicationId">--</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Application Type</span>
                                                            <span class="preview-value" id="previewApplicationType">--</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Full Name</span>
                                                            <span class="preview-value" id="previewFullName">--</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Gender</span>
                                                            <span class="preview-value" id="previewGender">--</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Email Address</span>
                                                            <span class="preview-value" id="previewEmail">--</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-6">
                                                        <div class="preview-item">
                                                            <span class="preview-label">Phone Number</span>
                                                            <span class="preview-value" id="previewPhone">--</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="preview-subjects mt-4">
                                                    <h6 class="preview-subjects-title">First Sitting Subjects and Grades (9 compulsory)</h6>
                                                    <div id="previewSubjectsList" class="preview-subject-grid"></div>
                                                </div>

                                                <div class="preview-subjects mt-4">
                                                    <details class="preview-collapsible" id="previewMoreDetails">
                                                        <summary>
                                                            <span><i class="fas fa-list-ul me-2"></i>More Details</span>
                                                            <small>Click to expand</small>
                                                        </summary>
                                                        <div id="previewAllFields" class="preview-details-grid mt-3"></div>
                                                    </details>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-section">
                                            <div class="section-header">
                                                <h4><i class="fas fa-clipboard-check me-2"></i>Declaration</h4>
                                            </div>
                                            <div class="declaration-content">
                                                <div class="form-check">
                                                    <input type="checkbox" name="declaration" class="form-check-input" 
                                                           id="declaration" required>
                                                    <label class="form-check-label" for="declaration">
                                                        I hereby declare that all information provided in this application is true and accurate to the best of my knowledge. 
                                                        I understand that any false information may lead to the rejection of my application.
                                                    </label>
                                                </div>
                                                @error('declaration')<div class="error-message">{{ $message }}</div>@enderror
                                            </div>
                                        </div>

                                        <div class="submit-section">
                                            <button type="submit" class="btn btn-success btn-lg w-100 submit-btn">
                                                <i class="fas fa-paper-plane me-2"></i>
                                                Submit Application
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-actions">
                            <button type="button" id="prevBtn" class="portal-button portal-button--secondary d-none">
                                <x-portal-icon name="Arrow - Left" size="18" /> Previous
                            </button>
                            <button type="button" id="nextBtn" class="portal-button portal-button--primary">
                                Continue <x-portal-icon name="Arrow - Right" size="18" />
                            </button>
                        </div>
                    </form>

        <script>
         const stepStorageKey = 'applicationFormCurrentStep';
        const formDraftStorageKey = 'applicationFormDraftV1';
        let currentStep = 1;
        const totalSteps = 3;

        const savedStep = parseInt(sessionStorage.getItem(stepStorageKey), 10);
        if (!Number.isNaN(savedStep) && savedStep >= 1 && savedStep <= totalSteps) {
            currentStep = savedStep;
        }

        function updateProgressBar(step) {
            const progress = (step / totalSteps) * 100;
            const stepLabel = `Step ${step} of ${totalSteps}`;
            const progressIndicator = document.getElementById('applicationProgress');
            document.getElementById('progressBar').style.width = progress + '%';
            document.getElementById('progressStep').textContent = stepLabel;
            progressIndicator.setAttribute('aria-valuenow', step);
            progressIndicator.setAttribute('aria-valuetext', stepLabel);

            document.querySelectorAll('.step-indicator').forEach((indicator, index) => {
                const isCurrentStep = index === step - 1;
                indicator.classList.toggle('active', isCurrentStep);
                if (isCurrentStep) {
                    indicator.setAttribute('aria-current', 'step');
                } else {
                    indicator.removeAttribute('aria-current');
                }
            });
        }

        function showStep(step, moveFocus = false) {
            document.querySelectorAll('.step-content').forEach((content, index) => {
                content.classList.toggle('active', index === step - 1);
            });
            document.getElementById('prevBtn').classList.toggle('d-none', step === 1);
            sessionStorage.setItem(stepStorageKey, String(step));

            if (step !== 2) {
                showSubjectError(false);
            }

            if (step === 3) {
                renderApplicationPreview();
            }

            document.getElementById('nextBtn').classList.toggle('d-none', step === totalSteps);
            updateProgressBar(step);
            if (moveFocus) {
                document.getElementById('application-form-title').focus();
            }
        }

        document.getElementById('nextBtn').addEventListener('click', () => {
            if (validateCurrentStep()) {
                saveFormDraft();
                if (currentStep < totalSteps) {
                    currentStep++;
                    showStep(currentStep, true);
                }
            }
        });

        document.getElementById('prevBtn').addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                showStep(currentStep, true);
            }
        });

        function validateCurrentStep() {
            const currentStepElement = document.getElementById(`step-${currentStep}`);
            const requiredFields = currentStepElement.querySelectorAll('[required]');
            let isValid = true;

            if (currentStep === 1) {
                const photoInput = document.getElementById('photoInput');
                const hasPhoto = photoInput && photoInput.files && photoInput.files.length > 0;

                showPhotoError(!hasPhoto);
                if (!hasPhoto) {
                    isValid = false;
                    if (photoInput) {
                        photoInput.classList.add('is-invalid');
                    }
                }
            }

            requiredFields.forEach(field => {
                const isFileField = field.type === 'file';
                const isCheckboxField = field.type === 'checkbox';

                if (isFileField && field.id === 'photoInput') {
                    return;
                }

                if (isFileField && field.id === 'photoInput' && (!field.files || field.files.length === 0)) {
                    field.classList.add('is-invalid');
                    showPhotoError(true);
                    isValid = false;
                } else if (isCheckboxField && !field.checked) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else if (!isFileField && !isCheckboxField && !field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                    if (field.id === 'photoInput') {
                        showPhotoError(false);
                    }
                }
            });

            if (currentStep === 2) {
                const firstSittingComplete = validateFirstSittingComplete();
                if (!firstSittingComplete) {
                    isValid = false;
                }
            }

            if (!isValid) {
                alert('Please fill in all required fields before proceeding.');
            }

            return isValid;
        }

        showStep(currentStep);

        function previewPhoto(event) {
            const file = event.target.files[0];
            document.getElementById('photoUploadLabel').textContent = file ? 'Change photo' : 'Choose photo';
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const preview = document.getElementById('photoPreview');
                    if (preview) {
                        preview.src = e.target.result;
                        
                        // Add animation for photo change
                        preview.style.opacity = '0';
                        setTimeout(() => {
                            preview.style.opacity = '1';
                        }, 100);
                    }
                };
                reader.readAsDataURL(file);
                
                showPhotoError(false);
            } else {
                showPhotoError(true);
            }
        }

        function showPhotoError(show) {
            const photoError = document.getElementById('photoInputError');
            const photoContainer = document.querySelector('.photo-upload-container');
            const photoUploadBtn = document.querySelector('.photo-upload-btn');

            if (photoError) {
                photoError.classList.toggle('d-none', !show);
            }

            if (photoContainer) {
                photoContainer.classList.toggle('has-error', show);
            }

            if (photoUploadBtn) {
                photoUploadBtn.classList.toggle('has-error', show);
            }
        }

        function showSubjectError(show) {
            const subjectError = document.getElementById('subjectSelectionError');
            if (subjectError) {
                subjectError.classList.toggle('d-none', !show);
            }
        }

        function validateFirstSittingComplete() {
            const firstSubjectFields = document.querySelectorAll('select[name="first_subject[]"]');
            const firstGradeFields = document.querySelectorAll('select[name="first_grade[]"]');

            let hasMissingSubject = false;
            firstSubjectFields.forEach(function (field) {
                if (!field.value.trim()) {
                    hasMissingSubject = true;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            let hasMissingGrade = false;
            firstGradeFields.forEach(function (field) {
                if (!field.value.trim()) {
                    hasMissingGrade = true;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            const isComplete = !hasMissingSubject && !hasMissingGrade && firstSubjectFields.length === 9 && firstGradeFields.length === 9;
            showSubjectError(!isComplete);

            return isComplete;
        }

        function getFieldValueByName(fieldName) {
            const field = document.querySelector(`[name="${fieldName}"]`);
            if (!field) {
                return '--';
            }

            const value = (field.value || '').trim();
            return value || '--';
        }

        function renderApplicationPreview() {
            const fullName = [
                getFieldValueByName('surname'),
                getFieldValueByName('firstname'),
                getFieldValueByName('middlename')
            ].filter(function (value) {
                return value !== '--';
            }).join(' ');

            const previewApplicationId = document.getElementById('previewApplicationId');
            const previewApplicationType = document.getElementById('previewApplicationType');
            const previewFullName = document.getElementById('previewFullName');
            const previewGender = document.getElementById('previewGender');
            const previewEmail = document.getElementById('previewEmail');
            const previewPhone = document.getElementById('previewPhone');
            const previewSubjectsList = document.getElementById('previewSubjectsList');
            const previewCompletionText = document.getElementById('previewCompletionText');
            const previewSubjectText = document.getElementById('previewSubjectText');

            if (previewApplicationId) {
                previewApplicationId.textContent = getFieldValueByName('application_id');
            }
            if (previewApplicationType) {
                previewApplicationType.textContent = getFieldValueByName('application_type');
            }
            if (previewFullName) {
                previewFullName.textContent = fullName || '--';
            }
            if (previewGender) {
                previewGender.textContent = getFieldValueByName('gender');
            }
            if (previewEmail) {
                previewEmail.textContent = getFieldValueByName('email');
            }
            if (previewPhone) {
                previewPhone.textContent = getFieldValueByName('phone');
            }

            if (previewSubjectsList) {
                previewSubjectsList.innerHTML = '';
                const firstSubjectFields = document.querySelectorAll('select[name="first_subject[]"]');
                const firstGradeFields = document.querySelectorAll('select[name="first_grade[]"]');
                let completedSubjectRows = 0;

                for (let i = 0; i < 9; i++) {
                    const subjectValue = firstSubjectFields[i] ? firstSubjectFields[i].value.trim() : '';
                    const gradeValue = firstGradeFields[i] ? firstGradeFields[i].value.trim() : '';
                    const subjectRow = document.createElement('div');
                    subjectRow.className = `preview-subject-row${(!subjectValue || !gradeValue) ? ' preview-subject-row-missing' : ''}`;
                    subjectRow.textContent = `${i + 1}. ${subjectValue || 'Subject not selected'} - ${gradeValue || 'Grade not selected'}`;
                    previewSubjectsList.appendChild(subjectRow);

                    if (subjectValue && gradeValue) {
                        completedSubjectRows++;
                    }
                }

                if (previewSubjectText) {
                    previewSubjectText.textContent = `${completedSubjectRows}/9 subjects selected`;
                }
            }

            const requiredFields = document.querySelectorAll('#applicationForm [required]');
            let requiredCompleted = 0;
            requiredFields.forEach(function (field) {
                const isFileField = field.type === 'file';
                const isCheckboxField = field.type === 'checkbox';
                const hasValue = isFileField
                    ? (field.files && field.files.length > 0)
                    : (isCheckboxField ? field.checked : !!(field.value && field.value.trim()));

                if (hasValue) {
                    requiredCompleted++;
                }
            });

            if (previewCompletionText) {
                previewCompletionText.textContent = `${requiredCompleted} of ${requiredFields.length} required complete`;
            }

            renderAllInputPreview();
        }

        function humanizeFieldName(name) {
            return name
                .replace(/\[\]/g, '')
                .replace(/_/g, ' ')
                .replace(/\b\w/g, function (char) { return char.toUpperCase(); });
        }

        function getFieldValueForPreview(field) {
            if (field.type === 'file') {
                if (field.files && field.files.length > 0) {
                    return Array.from(field.files).map(function (file) { return file.name; }).join(', ');
                }
                return '--';
            }

            if (field.type === 'checkbox') {
                return field.checked ? 'Yes' : 'No';
            }

            if (field.tagName === 'SELECT') {
                const selectedOption = field.options[field.selectedIndex];
                if (selectedOption && selectedOption.value.trim()) {
                    return selectedOption.text.trim();
                }
                return '--';
            }

            const value = (field.value || '').trim();
            return value || '--';
        }

        function renderAllInputPreview() {
            const previewAllFields = document.getElementById('previewAllFields');
            const form = document.getElementById('applicationForm');

            if (!previewAllFields || !form) {
                return;
            }

            previewAllFields.innerHTML = '';

            const groupedFields = {};
            Array.from(form.elements).forEach(function (field) {
                if (!field.name || field.disabled || field.name === '_token') {
                    return;
                }

                if (!groupedFields[field.name]) {
                    groupedFields[field.name] = [];
                }
                groupedFields[field.name].push(field);
            });

            const labelMap = {
                application_id: 'Matric Number',
                surname: 'Surname',
                firstname: 'First Name',
                middlename: 'Middle Name',
                dob: 'Date of Birth',
                gender: 'Gender',
                phone: 'Phone Number',
                email: 'Email Address',
                place_of_birth: 'Place of Birth',
                state: 'State',
                lga: 'LGA',
                town: 'Town',
                country: 'Country',
                home_address: 'Home Address',
                guardian: 'Guardian Name',
                guardian_phone: 'Guardian Phone',
                guardian_address: 'Guardian Address',
                application_type: 'Application Type',
                school_name: 'School Name(s)',
                school_from: 'School From Year(s)',
                school_to: 'School To Year(s)',
                first_exam_type: 'First Sitting Exam Type',
                first_exam_year: 'First Sitting Exam Year',
                first_exam_number: 'First Sitting Exam Number',
                first_center_number: 'First Sitting Center Number',
                first_subject: 'First Sitting Subjects',
                first_grade: 'First Sitting Grades',
                second_exam_type: 'Second Sitting Exam Type',
                second_exam_year: 'Second Sitting Exam Year',
                second_exam_number: 'Second Sitting Exam Number',
                second_center_number: 'Second Sitting Center Number',
                second_subject: 'Second Sitting Subjects',
                second_grade: 'Second Sitting Grades',
                jamb_no: 'JAMB Registration Number',
                jamb_score: 'JAMB Score',
                declaration: 'Declaration Accepted',
                photo: 'Passport Photo'
            };

            const skipFields = new Set([
                'application_id',
                'surname',
                'firstname',
                'middlename',
                'gender',
                'email',
                'phone',
                'application_type',
                'first_subject[]',
                'first_grade[]'
            ]);

            const fieldOrder = [
                'application_id', 'surname', 'firstname', 'middlename', 'dob', 'gender', 'phone', 'email',
                'place_of_birth', 'state', 'lga', 'town', 'country', 'home_address',
                'guardian', 'guardian_phone', 'guardian_address', 'application_type',
                'school_name[]', 'school_from[]', 'school_to[]',
                'first_exam_type', 'first_exam_year', 'first_exam_number', 'first_center_number',
                'first_subject[]', 'first_grade[]',
                'second_exam_type', 'second_exam_year', 'second_exam_number', 'second_center_number',
                'second_subject[]', 'second_grade[]',
                'jamb_no', 'jamb_score', 'declaration', 'photo'
            ];

            const orderedFieldNames = fieldOrder.filter(function (name) {
                return groupedFields[name];
            }).concat(Object.keys(groupedFields).filter(function (name) {
                return !fieldOrder.includes(name);
            }));

            orderedFieldNames.forEach(function (fieldName) {
                if (skipFields.has(fieldName)) {
                    return;
                }

                const fields = groupedFields[fieldName];
                const firstField = fields[0];
                let displayValue = '--';

                if (fieldName.endsWith('[]')) {
                    const values = fields.map(function (field) {
                        return getFieldValueForPreview(field);
                    }).filter(function (value) {
                        return value && value !== '--';
                    });

                    displayValue = values.length ? values.join(', ') : '--';
                } else {
                    displayValue = getFieldValueForPreview(firstField);
                }

                if (fieldName.startsWith('second_')) {
                    const secondSittingSection = document.getElementById('secondSittingSection');
                    const secondSittingVisible = secondSittingSection && !secondSittingSection.classList.contains('d-none');
                    if (!secondSittingVisible && displayValue === '--') {
                        return;
                    }
                }

                if (displayValue === '--') {
                    return;
                }

                const row = document.createElement('div');
                row.className = 'preview-detail-row';

                const label = document.createElement('span');
                label.className = 'preview-detail-label';
                const normalizedName = fieldName.replace(/\[\]/g, '');
                label.textContent = labelMap[normalizedName] || humanizeFieldName(fieldName);

                const value = document.createElement('span');
                value.className = 'preview-detail-value';
                value.textContent = displayValue;

                row.appendChild(label);
                row.appendChild(value);
                previewAllFields.appendChild(row);
            });

            if (!previewAllFields.childElementCount) {
                const emptyState = document.createElement('div');
                emptyState.className = 'preview-detail-empty';
                emptyState.textContent = 'No additional details to show.';
                previewAllFields.appendChild(emptyState);
            }
        }

        function validateFormBeforeSubmit() {
            const form = document.getElementById('applicationForm');
            if (!form) {
                return true;
            }

            const requiredFields = form.querySelectorAll('[required]');
            let firstInvalidField = null;

            requiredFields.forEach(function (field) {
                const isFileField = field.type === 'file';
                const isCheckboxField = field.type === 'checkbox';
                const hasValue = isFileField
                    ? (field.files && field.files.length > 0)
                    : (isCheckboxField ? field.checked : !!(field.value && field.value.trim()));

                if (!hasValue && !firstInvalidField) {
                    firstInvalidField = field;
                }

                field.classList.toggle('is-invalid', !hasValue);
            });

            const firstSittingComplete = validateFirstSittingComplete();
            if (!firstSittingComplete) {
                currentStep = 2;
                showStep(currentStep);
                alert('All 9 first sitting subjects and grades are compulsory before submitting.');
                return false;
            }

            if (!firstInvalidField) {
                return true;
            }

            const parentStep = firstInvalidField.closest('.step-content');
            if (parentStep && parentStep.id) {
                const stepNumber = parseInt(parentStep.id.replace('step-', ''), 10);
                if (!Number.isNaN(stepNumber)) {
                    currentStep = stepNumber;
                    showStep(currentStep);
                }
            }

            if (firstInvalidField.id === 'photoInput') {
                showPhotoError(true);
            }

            alert('Please complete all required fields before submitting the form.');
            return false;
        }

        function collectFormDraftData() {
            const form = document.getElementById('applicationForm');
            if (!form) {
                return null;
            }

            const draft = {
                values: {},
                currentStep: currentStep,
                secondSittingVisible: false
            };

            Array.from(form.elements).forEach(function (field) {
                if (!field.name || field.disabled || field.type === 'file' || field.name === '_token') {
                    return;
                }

                if (field.name.endsWith('[]')) {
                    if (!Array.isArray(draft.values[field.name])) {
                        draft.values[field.name] = [];
                    }
                    draft.values[field.name].push(field.type === 'checkbox' ? field.checked : field.value);
                } else {
                    draft.values[field.name] = field.type === 'checkbox' ? field.checked : field.value;
                }
            });

            const secondSittingSection = document.getElementById('secondSittingSection');
            if (secondSittingSection) {
                draft.secondSittingVisible = !secondSittingSection.classList.contains('d-none');
            }

            return draft;
        }

        function saveFormDraft() {
            const draft = collectFormDraftData();
            if (!draft) {
                return;
            }
            localStorage.setItem(formDraftStorageKey, JSON.stringify(draft));
        }

        function setSecondSittingVisibility(show) {
            const addSecondSittingPanel = document.getElementById('addSecondSittingPanel');
            const secondSittingSection = document.getElementById('secondSittingSection');
            if (!addSecondSittingPanel || !secondSittingSection) {
                return;
            }

            if (show) {
                secondSittingSection.classList.remove('d-none');
                addSecondSittingPanel.classList.add('d-none');
            } else {
                secondSittingSection.classList.add('d-none');
                addSecondSittingPanel.classList.remove('d-none');
            }
        }

        function restoreFormDraft() {
            const form = document.getElementById('applicationForm');
            if (!form) {
                return;
            }

            const rawDraft = localStorage.getItem(formDraftStorageKey);
            if (!rawDraft) {
                return;
            }

            let draft;
            try {
                draft = JSON.parse(rawDraft);
            } catch (error) {
                localStorage.removeItem(formDraftStorageKey);
                return;
            }

            if (!draft || !draft.values) {
                return;
            }

            Object.keys(draft.values).forEach(function (name) {
                const value = draft.values[name];
                const fields = form.querySelectorAll(`[name="${name}"]`);
                if (!fields.length) {
                    return;
                }

                if (name.endsWith('[]') && Array.isArray(value)) {
                    fields.forEach(function (field, index) {
                        const itemValue = value[index];
                        if (typeof itemValue === 'undefined') {
                            return;
                        }
                        if (field.type === 'checkbox') {
                            field.checked = !!itemValue;
                        } else {
                            field.value = itemValue;
                        }
                    });
                    return;
                }

                const field = fields[0];
                if (field.type === 'checkbox') {
                    field.checked = !!value;
                } else {
                    field.value = value;
                }
            });

            if (typeof draft.secondSittingVisible === 'boolean') {
                setSecondSittingVisibility(draft.secondSittingVisible);
            }

            const savedStep = parseInt(draft.currentStep, 10);
            if (!Number.isNaN(savedStep) && savedStep >= 1 && savedStep <= totalSteps) {
                currentStep = savedStep;
            }

            if (typeof populateLGA === 'function') {
                const savedLga = getFieldValueByName('lga');
                populateLGA();
                const lgaField = document.getElementById('lga');
                if (lgaField && savedLga !== '--') {
                    lgaField.value = savedLga;
                }
            }
        }

        const applicationForm = document.getElementById('applicationForm');
        if (applicationForm) {
            applicationForm.addEventListener('submit', function (event) {
                const canSubmit = validateFormBeforeSubmit();
                if (!canSubmit) {
                    event.preventDefault();
                    return;
                }

                sessionStorage.removeItem(stepStorageKey);
                localStorage.removeItem(formDraftStorageKey);
            });

            applicationForm.addEventListener('input', function () {
                saveFormDraft();
            });

            applicationForm.addEventListener('change', function () {
                saveFormDraft();
            });
        }

        document.querySelectorAll('select[name="first_subject[]"]').forEach(function (field) {
            field.addEventListener('change', function () {
                validateFirstSittingComplete();
            });
        });

        document.querySelectorAll('select[name="first_grade[]"]').forEach(function (field) {
            field.addEventListener('change', function () {
                validateFirstSittingComplete();
            });
        });

        const photoInputField = document.getElementById('photoInput');
        if (photoInputField) {
            photoInputField.addEventListener('change', function () {
                showPhotoError(!(photoInputField.files && photoInputField.files.length > 0));
            });
        }


            // === Nigerian States and LGAs ===
const lgas = {
  "Abia": [
    "Aba North","Aba South","Arochukwu","Bende","Ikwuano","Isiala Ngwa North",
    "Isiala Ngwa South","Isuikwuato","Obi Ngwa","Ohafia","Osisioma Ngwa",
    "Ugwunagbo","Ukwa East","Ukwa West","Umuahia North","Umuahia South","Umunneochi"
  ],

  "Adamawa": [
    "Demsa","Fufore","Ganye","Girei","Gombi","Guyuk","Hong","Jada","Lamurde",
    "Madagali","Maiha","Mayo Belwa","Michika","Mubi North","Mubi South",
    "Numan","Shelleng","Song","Toungo","Yola North","Yola South"
  ],

  "Akwa Ibom": [
    "Abak","Eastern Obolo","Eket","Esit Eket","Essien Udim","Etim Ekpo","Etinan",
    "Ibeno","Ibesikpo Asutan","Ibiono Ibom","Ika","Ikono","Ikot Abasi","Ikot Ekpene",
    "Ini","Itu","Mbo","Mkpat Enin","Nsit Atai","Nsit Ibom","Nsit Ubium",
    "Obot Akara","Okobo","Onna","Oron","Oruk Anam","Udung Uko","Ukanafun",
    "Uruan","Urue-Offong/Oruko","Uyo"
  ],

  "Anambra": [
    "Aguata","Anambra East","Anambra West","Anaocha","Awka North","Awka South",
    "Ayamelum","Dunukofia","Ekwusigo","Idemili North","Idemili South","Ihiala",
    "Njikoka","Nnewi North","Nnewi South","Ogbaru","Onitsha North","Onitsha South",
    "Orumba North","Orumba South","Oyi"
  ],

  "Bauchi": [
    "Alkaleri","Bauchi","Bogoro","Damban","Darazo","Dass","Gamawa","Ganjuwa",
    "Giade","Itas/Gadau","Jama'are","Katagum","Kirfi","Misau","Ningi",
    "Shira","Tafawa Balewa","Toro","Warji","Zaki"
  ],

  "Bayelsa": [
    "Brass","Ekeremor","Kolokuma/Opokuma","Nembe","Ogbia","Sagbama","Southern Ijaw","Yenagoa"
  ],

  "Benue": [
    "Ado","Agatu","Apa","Buruku","Gboko","Guma","Gwer East","Gwer West","Katsina-Ala",
    "Konshisha","Kwande","Logo","Makurdi","Obi","Ogbadibo","Ohimini","Oju",
    "Okpokwu","Oturkpo","Tarka","Ukum","Ushongo","Vandeikya"
  ],

  "Borno": [
    "Abadam","Askira/Uba","Bama","Bayo","Biu","Chibok","Damboa","Dikwa","Gubio",
    "Guzamala","Gwoza","Hawul","Jere","Kaga","Kala/Balge","Konduga","Kukawa",
    "Kwaya Kusar","Mafa","Magumeri","Maiduguri","Marte","Mobbar","Monguno",
    "Ngala","Nganzai","Shani"
  ],

  "Cross River": [
    "Abi","Akamkpa","Akpabuyo","Bakassi","Bekwarra","Biase","Boki","Calabar Municipal",
    "Calabar South","Etung","Ikom","Obanliku","Obubra","Obudu","Odukpani",
    "Ogoja","Yakurr","Yala"
  ],

  "Delta": [
    "Aniocha North","Aniocha South","Bomadi","Burutu","Ethiope East","Ethiope West",
    "Ika North East","Ika South","Isoko North","Isoko South","Ndokwa East","Ndokwa West",
    "Okpe","Oshimili North","Oshimili South","Patani","Sapele","Udu","Ughelli North",
    "Ughelli South","Ukwuani","Uvwie","Warri North","Warri South","Warri South West"
  ],

  "Ebonyi": [
    "Abakaliki","Afikpo North","Afikpo South","Ebonyi","Ezza North","Ezza South",
    "Ikwo","Ishielu","Ivo","Izzi","Ohaozara","Ohaukwu","Onicha"
  ],

  "Edo": [
    "Akoko-Edo","Egor","Esan Central","Esan North-East","Esan South-East",
    "Esan West","Etsako Central","Etsako East","Etsako West","Igueben",
    "Ikpoba-Okha","Oredo","Orhionmwon","Ovia North-East","Ovia South-West",
    "Uhunmwonde"
  ],

  "Ekiti": [
    "Ado Ekiti","Efon","Ekiti East","Ekiti South-West","Ekiti West","Emure",
    "Gbonyin","Ido Osi","Ijero","Ikere","Ikole","Ilejemeje","Irepodun/Ifelodun",
    "Ise/Orun","Moba","Oye"
  ],

  "Enugu": [
    "Aninri","Awgu","Enugu East","Enugu North","Enugu South","Ezeagu","Igbo-Etiti",
    "Igbo-Eze North","Igbo-Eze South","Isi-Uzo","Nkanu East","Nkanu West",
    "Nsukka","Oji River","Udenu","Udi","Uzo-Uwani"
  ],

  "FCT": [
    "Abaji","Bwari","Gwagwalada","Kuje","Kwali","Municipal Area Council"
  ],

  "Gombe": [
    "Akko","Balanga","Billiri","Dukku","Funakaye","Gombe","Kaltungo",
    "Kwami","Nafada","Shongom","Yamaltu/Deba"
  ],

  "Imo": [
    "Aboh Mbaise","Ahiazu Mbaise","Ehime Mbano","Ezinihitte","Ideato North",
    "Ideato South","Ihitte/Uboma","Ikeduru","Isiala Mbano","Isu","Mbaitoli",
    "Ngor Okpala","Njaba","Nkwerre","Nwangele","Obowo","Oguta","Ohaji/Egbema",
    "Okigwe","Orlu","Orsu","Oru East","Oru West","Owerri Municipal","Owerri North","Owerri West","Onuimo"
  ],

  "Jigawa": [
    "Auyo","Babura","Biriniwa","Birnin Kudu","Buji","Dutse","Gagarawa","Garki",
    "Gumel","Guri","Gwaram","Gwiwa","Hadejia","Jahun","Kafin Hausa","Kazaure",
    "Kiri Kasama","Kiyawa","Maigatari","Malam Madori","Miga","Ringim","Roni",
    "Sule Tankarkar","Taura","Yankwashi"
  ],

  "Kaduna": [
    "Birnin Gwari","Chikun","Giwa","Igabi","Ikara","Jaba","Jema'a","Kachia",
    "Kaduna North","Kaduna South","Kagarko","Kajuru","Kaura","Kauru","Kubau",
    "Kudan","Lere","Makarfi","Sabon Gari","Sanga","Soba","Zangon Kataf","Zaria"
  ],

  "Kano": [
    "Ajingi","Albasu","Bagwai","Bebeji","Bichi","Bunkure","Dala","Dambatta","Dawakin Kudu",
    "Dawakin Tofa","Doguwa","Fagge","Gabasawa","Garko","Garun Mallam","Gaya","Gezawa",
    "Gwale","Gwarzo","Kabo","Kano Municipal","Karaye","Kibiya","Kiru","Kumbotso",
    "Kunchi","Kura","Madobi","Makoda","Minjibir","Nasarawa","Rano","Rimin Gado",
    "Rogo","Shanono","Sumaila","Takai","Tarauni","Tofa","Tsanyawa","Tudun Wada",
    "Ungogo","Warawa","Wudil"
  ],

  "Katsina": [
    "Bakori","Batagarawa","Batsari","Baure","Bindawa","Charanchi","Dandume","Danja",
    "Dan Musa","Daura","Dutsi","Dutsin-Ma","Faskari","Funtua","Ingawa","Jibia",
    "Kafur","Kaita","Kankara","Kankia","Katsina","Kurfi","Kusada","Mai'Adua",
    "Malumfashi","Mani","Mashi","Matazu","Musawa","Rimi","Sabuwa","Safana",
    "Sandamu","Zango"
  ],

  "Kebbi": [
    "Aleiro","Arewa Dandi","Argungu","Augie","Bagudo","Birnin Kebbi","Bunza",
    "Dandi","Fakai","Gwandu","Jega","Kalgo","Koko/Besse","Maiyama","Ngaski",
    "Sakaba","Shanga","Suru","Wasagu/Danko","Yauri","Zuru"
  ],

  "Kogi": [
    "Adavi","Ajaokuta","Ankpa","Bassa","Dekina","Ibaji","Idah","Igalamela-Odolu",
    "Ijumu","Kabba/Bunu","Kogi","Koton Karfe","Mopa-Muro","Ofu","Ogori/Magongo",
    "Okehi","Okene","Olamaboro","Omala","Yagba East","Yagba West"
  ],

  "Kwara": [
    "Asa","Baruten","Edu","Ekiti","Ifelodun","Ilorin East","Ilorin South",
    "Ilorin West","Irepodun","Isin","Kaiama","Moro","Offa","Oke Ero","Oyun","Patigi"
  ],

  "Lagos": [
    "Agege","Ajeromi-Ifelodun","Alimosho","Amuwo-Odofin","Apapa","Badagry","Epe",
    "Eti-Osa","Ibeju-Lekki","Ifako-Ijaiye","Ikeja","Ikorodu","Kosofe","Lagos Island",
    "Lagos Mainland","Mushin","Ojo","Oshodi-Isolo","Shomolu","Surulere"
  ],

  "Nasarawa": [
    "Akwanga","Awe","Doma","Karu","Keana","Keffi","Kokona","Lafia","Nasarawa",
    "Nasarawa Egon","Obi","Toto","Wamba"
  ],

  "Niger": [
    "Agaie","Agwara","Bida","Borgu","Bosso","Chanchaga","Edati","Gbako","Gurara",
    "Katcha","Kontagora","Lapai","Lavun","Magama","Mariga","Mashegu","Mokwa",
    "Muya","Paikoro","Rafi","Rijau","Shiroro","Suleja","Tafa","Wushishi"
  ],

  "Ogun": [
    "Abeokuta North","Abeokuta South","Ado-Odo/Ota","Egbado North","Egbado South",
    "Ewekoro","Ifo","Ijebu East","Ijebu North","Ijebu North East","Ijebu Ode",
    "Ikenne","Imeko Afon","Ipokia","Obafemi Owode","Odeda","Odogbolu","Ogun Waterside","Remo North","Sagamu"
  ],

  "Ondo": [
    "Akoko North-East","Akoko North-West","Akoko South-East","Akoko South-West",
    "Akure North","Akure South","Ese Odo","Idanre","Ifedore","Ilaje","Ile Oluji/Okeigbo",
    "Irele","Odigbo","Okitipupa","Ondo East","Ondo West","Ose","Owo"
  ],

  "Osun": [
    "Aiyedaade","Aiyedire","Atakunmosa East","Atakunmosa West","Boluwaduro","Boripe",
    "Ede North","Ede South","Egbedore","Ejigbo","Ife Central","Ife East","Ife North",
    "Ife South","Ifelodun","Ila","Ilesha East","Ilesha West","Irepodun","Irewole",
    "Isokan","Iwo","Obokun","Odo Otin","Ola Oluwa","Olorunda","Oriade","Orolu","Osogbo"
  ],

  "Oyo": [
    "Afijio","Akinyele","Atiba","Atisbo","Egbeda","Ibadan North","Ibadan North-East",
    "Ibadan North-West","Ibadan South-East","Ibadan South-West","Ibarapa Central",
    "Ibarapa East","Ibarapa North","Ido","Irepo","Iseyin","Itesiwaju","Iwajowa",
    "Kajola","Lagelu","Ogbomosho North","Ogbomosho South","Ogo Oluwa","Olorunsogo",
    "Oluyole","Ona Ara","Orelope","Ori Ire","Oyo East","Oyo West","Saki East","Saki West",
    "Surulere"
  ],

  "Plateau": [
    "Barkin Ladi","Bassa","Bokkos","Jos East","Jos North","Jos South","Kanam",
    "Kanke","Langtang North","Langtang South","Mangu","Mikang","Pankshin",
    "Qua'an Pan","Riyom","Shendam","Wase"
  ],

  "Rivers": [
    "Abua–Odual","Ahoada East","Ahoada West","Akuku-Toru","Andoni","Asari-Toru",
    "Bonny","Degema","Eleme","Emohua","Etche","Gokana","Ikwerre","Khana",
    "Obio-Akpor","Ogba–Egbema–Ndoni","Ogu–Bolo","Okrika","Omuma","Opobo/Nkoro",
    "Oyigbo","Port Harcourt","Tai"
  ],

  "Sokoto": [
    "Binji","Bodinga","Dange Shuni","Gada","Goronyo","Gudu","Gwadabawa","Illela",
    "Isa","Kebbe","Kware","Rabah","Sabon Birni","Shagari","Silame","Sokoto North",
    "Sokoto South","Tambuwal","Tangaza","Tureta","Wamakko","Wurno","Yabo"
  ],

  "Taraba": [
    "Ardo Kola","Bali","Donga","Gashaka","Gassol","Ibi","Jalingo","Karim Lamido",
    "Kumi","Lau","Sardauna","Takum","Ussa","Wukari","Yorro","Zing"
  ],

  "Yobe": [
    "Bade","Bursari","Damaturu","Fika","Fune","Geidam","Gujba","Gulani","Jakusko",
    "Karasuwa","Machina","Nangere","Nguru","Potiskum","Tarmuwa","Yunusari","Yusufari"
  ],

  "Zamfara": [
    "Anka","Bakura","Birnin Magaji","Bukkuyum","Bungudu","Gummi","Gusau","Kaura Namoda",
    "Maradun","Maru","Shinkafi","Talata Mafara","Tsafe","Zurmi"
  ]
};

            function populateLGA() {
                const state = document.getElementById('state').value;
                const lgaSelect = document.getElementById('lga');
                lgaSelect.innerHTML = '<option value="">-- Select LGA --</option>';
                if (lgas[state]) {
                    lgas[state].forEach(lga => {
                        const opt = document.createElement('option');
                        opt.value = lga;
                        opt.textContent = lga;
                        lgaSelect.appendChild(opt);
                    });
                }
            }

            // Populate graduation years dynamically
            const gradSelect = document.getElementById('graduation_year');
            if (gradSelect) {
                const currentYear = new Date().getFullYear();
                for (let year = currentYear; year >= 1960; year--) {
                    const opt = document.createElement('option');
                    opt.value = year;
                    opt.textContent = year;
                    gradSelect.appendChild(opt);
                }
            }

            const addSecondSittingBtn = document.getElementById('addSecondSittingBtn');
            const removeSecondSittingBtn = document.getElementById('removeSecondSittingBtn');
            const addSecondSittingPanel = document.getElementById('addSecondSittingPanel');
            const secondSittingSection = document.getElementById('secondSittingSection');

            if (addSecondSittingBtn && addSecondSittingPanel && secondSittingSection) {
                addSecondSittingBtn.addEventListener('click', function () {
                    secondSittingSection.classList.remove('d-none');
                    addSecondSittingPanel.classList.add('d-none');
                    secondSittingSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }

            if (removeSecondSittingBtn && addSecondSittingPanel && secondSittingSection) {
                removeSecondSittingBtn.addEventListener('click', function () {
                    secondSittingSection.querySelectorAll('input, select').forEach(function (field) {
                        field.value = '';
                    });
                    secondSittingSection.classList.add('d-none');
                    addSecondSittingPanel.classList.remove('d-none');
                    addSecondSittingPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    saveFormDraft();
                });
            }

            restoreFormDraft();
            showStep(currentStep);
            renderApplicationPreview();
        </script>
        </section>
    @endif
</x-app-layout>
