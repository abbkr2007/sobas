@php
    $sidebarMenus = optional(auth()->user())->adminMenus() ?? [];
@endphp
<ul class="navbar-nav iq-main-menu" id="sidebar">
    <!-- Dashboard -->
    <li class="nav-item">
        <a class="nav-link {{ activeRoute(route('dashboard')) }}"
           href="{{ route('dashboard') }}"
           style="{{ activeRoute(route('dashboard')) ? 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important; color:#fff !important; border-left:4px solid #20c997 !important; border-radius: 0 25px 25px 0 !important; margin: 4px 8px !important; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2) !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;' }}"
           onmouseover="if(!this.classList.contains('active')) { this.style.setProperty('background', 'rgba(40, 167, 69, 0.08)', 'important'); this.style.setProperty('color', '#28a745', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important'); }"
           onmouseout="if(!this.classList.contains('active')) { this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#6c757d', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important'); }">
            <i class="icon" style="{{ activeRoute(route('dashboard')) ? 'color:#fff !important;' : 'color:#6c757d !important;' }}">
                <!-- Dashboard Icon -->
                <svg width="20" viewBox="0 0 24 24" fill="none"
                     xmlns="http://www.w3.org/2000/svg"
                     style="stroke:{{ activeRoute(route('dashboard')) ? '#fff' : '#6c757d' }} !important;">
                    <path d="M4.25 12.2744L19.25 12.2744"
                          stroke="{{ activeRoute(route('dashboard')) ? '#fff' : '#6c757d' }}" stroke-width="1.5"
                          stroke-linecap="round" stroke-linejoin="round"></path>
                    <path d="M10.2998 18.2988L4.2498 12.2748L10.2998 6.24976"
                          stroke="{{ activeRoute(route('dashboard')) ? '#fff' : '#6c757d' }}" stroke-width="1.5"
                          stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </i>
            <span class="item-name" style="{{ activeRoute(route('dashboard')) ? 'color:#fff !important; font-weight: 600 !important;' : 'color:#6c757d !important;' }}">Dashboard</span>
        </a>
    </li>

    @if(auth()->check() && auth()->user()->user_type === 'user')
    <li class="nav-item">
        <a class="nav-link {{ activeRoute(route('my-payment-history.index')) }}"
           href="{{ route('my-payment-history.index') }}"
           style="{{ activeRoute(route('my-payment-history.index')) ? 'background: rgba(15, 93, 79, 0.12) !important; color:#0f5d4f !important; border-left:4px solid #0f5d4f !important; border-radius: 0 8px 8px 0 !important; margin: 4px 8px !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 8px 8px 0 !important; transition: all 0.2s ease !important;' }}">
            <i class="icon" style="color:{{ activeRoute(route('my-payment-history.index')) ? '#0f5d4f' : '#6c757d' }} !important;">
                <svg width="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <path d="M3 10h18M7 15h4"></path>
                </svg>
            </i>
            <span class="item-name" style="{{ activeRoute(route('my-payment-history.index')) ? 'color:#0f5d4f !important; font-weight:600 !important;' : 'color:#6c757d !important;' }}">Payment History</span>
        </a>
    </li>
    @endif

    @if(isset($sidebarMenus['admin.users']) || optional(auth()->user())->isFullAdmin())
    @php
        $adminAccountsActive = request()->routeIs('admin-users.*');
        $applicantAccountsActive = request()->routeIs('users.*', 'bulk-users.*');
        $userMenuActive = $adminAccountsActive || $applicantAccountsActive;
        $userMenuId = 'user-menu-' . ($navigationContext ?? 'desktop');
    @endphp
    <li class="nav-item">
        <button class="nav-link text-start {{ $userMenuActive ? 'active' : 'collapsed' }}"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#{{ $userMenuId }}"
                aria-expanded="{{ $userMenuActive ? 'true' : 'false' }}"
                aria-controls="{{ $userMenuId }}"
                style="width:calc(100% - 16px); margin:4px 8px; border:0; border-radius:0 25px 25px 0; background:{{ $userMenuActive ? '#28a745' : 'transparent' }}; color:{{ $userMenuActive ? '#fff' : '#6c757d' }};">
            <i class="icon fas fa-users" aria-hidden="true"></i>
            <span class="item-name">User</span>
            <svg class="ms-auto" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m6 9 6 6 6-6"></path>
            </svg>
        </button>
        <ul class="collapse list-unstyled ps-3 {{ $userMenuActive ? 'show' : '' }}" id="{{ $userMenuId }}">
            @if(optional(auth()->user())->isFullAdmin())
            <li class="nav-item">
                <a class="nav-link {{ $adminAccountsActive ? 'active' : '' }}" href="{{ route('admin-users.index') }}">
                    <i class="icon fas fa-user-shield" aria-hidden="true"></i>
                    <span class="item-name">Admin</span>
                </a>
            </li>
            @endif
            @if(isset($sidebarMenus['admin.users']))
            <li class="nav-item">
                <a class="nav-link {{ $applicantAccountsActive ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <i class="icon fas fa-user" aria-hidden="true"></i>
                    <span class="item-name">Applicant</span>
                </a>
            </li>
            @endif
        </ul>
    </li>
    @endif

    <!-- Enrollment -->
    @if(isset($sidebarMenus['admin.applicants']) || isset($sidebarMenus['admin.admissions']) || isset($sidebarMenus['admin.confirmations']))
    @php
        $enrollmentActive = request()->routeIs('applicants.*', 'admissions.*', 'confirmations.*', 'applicant.*', 'student-id-cards.*');
        $enrollmentMenuId = 'enrollment-menu-' . ($navigationContext ?? 'desktop');
    @endphp
    <li class="nav-item">
        <button class="nav-link text-start {{ $enrollmentActive ? 'active' : 'collapsed' }}"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#{{ $enrollmentMenuId }}"
                aria-expanded="{{ $enrollmentActive ? 'true' : 'false' }}"
                aria-controls="{{ $enrollmentMenuId }}"
                style="width:calc(100% - 16px); margin:4px 8px; border:0; border-radius:0 25px 25px 0; background:{{ $enrollmentActive ? '#28a745' : 'transparent' }}; color:{{ $enrollmentActive ? '#fff' : '#6c757d' }};">
            <i class="icon">
                <svg width="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <path d="M14 2v6h6M8 13h8M8 17h8"></path>
                </svg>
            </i>
            <span class="item-name">Enrollment</span>
            <svg class="ms-auto" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m6 9 6 6 6-6"></path>
            </svg>
        </button>
        <ul class="collapse list-unstyled ps-3 {{ $enrollmentActive ? 'show' : '' }}" id="{{ $enrollmentMenuId }}">
            @if(isset($sidebarMenus['admin.applicants']))
            <li class="nav-item">
                <a class="nav-link {{ activeRoute(route('applicants.index')) }}"
                   href="{{ route('applicants.index') }}"
                   style="{{ activeRoute(route('applicants.index')) ? 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important; color:#fff !important; border-left:4px solid #20c997 !important; border-radius: 0 25px 25px 0 !important; margin: 4px 8px !important; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2) !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;' }}"
                   onmouseover="if(!this.classList.contains('active')) { this.style.setProperty('background', 'rgba(40, 167, 69, 0.08)', 'important'); this.style.setProperty('color', '#28a745', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important'); }"
                   onmouseout="if(!this.classList.contains('active')) { this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#6c757d', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important'); }">
                    <i class="icon" style="{{ activeRoute(route('applicants.index')) ? 'color:#fff !important;' : 'color:#6c757d !important;' }}">
                        <svg width="20" viewBox="0 0 24 24" fill="{{ activeRoute(route('applicants.index')) ? '#fff' : '#6c757d' }}">
                            <path d="M14 2H6C4.9 2 4 2.9 4 4V20C4 21.1 4.9 22 6 22H18C19.1 22 20 21.1 20 20V8L14 2Z"></path>
                            <path d="M14 2V8H20"></path>
                            <path d="M16 13H8"></path>
                            <path d="M16 17H8"></path>
                            <path d="M10 9H9H8"></path>
                        </svg>
                    </i>
                    <span class="item-name" style="{{ activeRoute(route('applicants.index')) ? 'color:#fff !important; font-weight: 600 !important;' : 'color:#6c757d !important;' }}">Applicant</span>
                </a>
            </li>

            @endif
            @if(isset($sidebarMenus['admin.admissions']))
            <li class="nav-item">
                <a class="nav-link {{ activeRoute(route('admissions.index')) }}"
                   href="{{ route('admissions.index') }}"
                   style="{{ activeRoute(route('admissions.index')) ? 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important; color:#fff !important; border-left:4px solid #20c997 !important; border-radius: 0 25px 25px 0 !important; margin: 4px 8px !important; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2) !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;' }}"
                   onmouseover="if(!this.classList.contains('active')) { this.style.setProperty('background', 'rgba(40, 167, 69, 0.08)', 'important'); this.style.setProperty('color', '#28a745', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important'); }"
                   onmouseout="if(!this.classList.contains('active')) { this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#6c757d', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important'); }">
                    <i class="icon" style="{{ activeRoute(route('admissions.index')) ? 'color:#fff !important;' : 'color:#6c757d !important;' }}">
                        <svg width="20" viewBox="0 0 24 24" fill="{{ activeRoute(route('admissions.index')) ? '#fff' : '#6c757d' }}">
                            <path d="M20 3H4C2.9 3 2 3.9 2 5V19C2 20.1 2.9 21 4 21H20C21.1 21 22 20.1 22 19V5C22 3.9 21.1 3 20 3ZM20 19H4V5H20V19Z"></path>
                            <path d="M6 10H18V12H6Z"></path>
                            <path d="M6 14H18V16H6Z"></path>
                        </svg>
                    </i>
                    <span class="item-name" style="{{ activeRoute(route('admissions.index')) ? 'color:#fff !important; font-weight: 600 !important;' : 'color:#6c757d !important;' }}">Admission</span>
                </a>
            </li>

            @endif
            @if(isset($sidebarMenus['admin.confirmations']))
            <li class="nav-item">
                <a class="nav-link {{ activeRoute(route('confirmations.index')) }}"
                   href="{{ route('confirmations.index') }}"
                   style="{{ activeRoute(route('confirmations.index')) ? 'background: linear-gradient(135deg, #17a2b8 0%, #138496 100%) !important; color:#fff !important; border-left:4px solid #138496 !important; border-radius: 0 25px 25px 0 !important; margin: 4px 8px !important; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.2) !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;' }}"
                   onmouseover="if(!this.classList.contains('active')) { this.style.setProperty('background', 'rgba(23, 162, 184, 0.08)', 'important'); this.style.setProperty('color', '#17a2b8', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important'); }"
                   onmouseout="if(!this.classList.contains('active')) { this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#6c757d', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important'); }">
                    <i class="icon" style="{{ activeRoute(route('confirmations.index')) ? 'color:#fff !important;' : 'color:#6c757d !important;' }}">
                        <svg width="20" viewBox="0 0 24 24" fill="{{ activeRoute(route('confirmations.index')) ? '#fff' : '#6c757d' }}">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"></path>
                        </svg>
                    </i>
                    <span class="item-name" style="{{ activeRoute(route('confirmations.index')) ? 'color:#fff !important; font-weight: 600 !important;' : 'color:#6c757d !important;' }}">Confirmation List</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('student-id-cards.*') ? 'active' : '' }}"
                   href="{{ route('student-id-cards.index') }}">
                    <i class="icon fas fa-id-card" aria-hidden="true"></i>
                    <span class="item-name">Student ID Cards</span>
                </a>
            </li>
            @endif
        </ul>
    </li>
    @endif

    @if(isset($sidebarMenus['admin.payments']))
    <!-- Payment History -->
    <li class="nav-item">
        <a class="nav-link {{ activeRoute(route('payment-history.index')) }}"
           href="{{ route('payment-history.index') }}"
           style="{{ activeRoute(route('payment-history.index')) ? 'background: rgba(15, 93, 79, 0.12) !important; color:#0f5d4f !important; border-left:4px solid #0f5d4f !important; border-radius: 0 8px 8px 0 !important; margin: 4px 8px !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 8px 8px 0 !important; transition: all 0.2s ease !important;' }}">
            <i class="icon" style="color:{{ activeRoute(route('payment-history.index')) ? '#0f5d4f' : '#6c757d' }} !important;">
                <svg width="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <path d="M3 10h18M7 15h4"></path>
                </svg>
            </i>
            <span class="item-name" style="{{ activeRoute(route('payment-history.index')) ? 'color:#0f5d4f !important; font-weight:600 !important;' : 'color:#6c757d !important;' }}">Payment History</span>
        </a>
    </li>
    @endif

    @if(isset($sidebarMenus['admin.settings']))
    <!-- Application Settings -->
    <li class="nav-item">
        <a class="nav-link {{ activeRoute(route('admin.registration.index')) }}"
           href="{{ route('admin.registration.index') }}"
           style="{{ activeRoute(route('admin.registration.index')) ? 'background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%) !important; color:#fff !important; border-left:4px solid #ff9800 !important; border-radius: 0 25px 25px 0 !important; margin: 4px 8px !important; box-shadow: 0 4px 15px rgba(255, 152, 0, 0.2) !important;' : 'color:#6c757d !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;' }}"
           onmouseover="if(!this.classList.contains('active')) { this.style.setProperty('background', 'rgba(255, 152, 0, 0.08)', 'important'); this.style.setProperty('color', '#ff9800', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important'); }"
           onmouseout="if(!this.classList.contains('active')) { this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#6c757d', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important'); }">
            <i class="icon" style="{{ activeRoute(route('admin.registration.index')) ? 'color:#fff !important;' : 'color:#6c757d !important;' }}">
                <svg width="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM10 17L5 12L6.41 10.59L10 14.17L17.59 6.58L19 8L10 17Z" stroke="{{ activeRoute(route('admin.registration.index')) ? '#fff' : '#6c757d' }}" fill="none"/>
                    <path d="M12 2V22" stroke="{{ activeRoute(route('admin.registration.index')) ? '#fff' : '#6c757d' }}" stroke-width="2"/>
                </svg>
            </i>
            <span class="item-name" style="{{ activeRoute(route('admin.registration.index')) ? 'color:#fff !important; font-weight: 600 !important;' : 'color:#6c757d !important;' }}">Application Control</span>
        </a>
    </li>
    @endif

    <!-- Logout -->
    <li class="nav-item">
        <a class="nav-link" href="{{ route('logout') }}"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
           style="color:#28a745 !important; margin: 4px 8px !important; border-radius: 0 25px 25px 0 !important; transition: all 0.3s ease !important;"
           onmouseover="this.style.setProperty('background', 'rgba(40, 167, 69, 0.08)', 'important'); this.style.setProperty('color', '#28a745', 'important'); this.style.setProperty('transform', 'translateX(8px)', 'important');"
           onmouseout="this.style.setProperty('background', 'transparent', 'important'); this.style.setProperty('color', '#28a745', 'important'); this.style.setProperty('transform', 'translateX(0)', 'important');">
            <i class="icon" style="color:#28a745 !important;">
                <svg width="20" viewBox="0 0 24 24" fill="#28a745">
                    <path d="M15 12L9 6V10H3V14H9V18L15 12Z"></path>
                    <path d="M21 3H12V7H14V5H21V19H14V17H12V21H21C21.55 21 22 20.55 22 20V4C22 3.45 21.55 3 21 3Z"></path>
                </svg>
            </i>
            <span class="item-name" style="color:#28a745 !important;">Logout</span>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">
            @csrf
        </form>
    </li>
</ul>
