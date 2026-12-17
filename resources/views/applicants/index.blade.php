<x-app-layout title="Applications" :assets="['data-table']">
    
    <div class="container-fluid px-2 px-md-3 py-3">
        <!-- Responsive Button Container -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
            <div>
                <h1 class="portal-page-title mb-1">Applications</h1>
                <p class="text-muted small mb-0">
                    Session: {{ $viewingSession ? $viewingSession->label : 'No session selected' }}.
                    @if(auth()->user()->canAccessAdminMenu('admin.settings'))
                        <a href="{{ route('admin.registration.index') }}">Change in Settings</a>
                    @endif
                </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <form method="GET" action="{{ route('applicants.index') }}" class="d-flex flex-column flex-sm-row gap-2">
                    <select name="programme" id="programmeFilter" class="form-select form-select-sm">
                        <option value="">All Programmes</option>
                        @foreach($availableProgrammes as $programme)
                            <option value="{{ $programme }}" {{ $selectedProgramme === $programme ? 'selected' : '' }}>
                                {{ \App\Models\Application::programmeLabel($programme) }}
                            </option>
                        @endforeach
                    </select>
                    @if(auth()->user()->isFullAdmin())
                        <select name="status" id="statusFilter" class="form-select form-select-sm" aria-label="Application status">
                            <option value="" {{ $selectedStatus === null ? 'selected' : '' }}>All statuses</option>
                            @foreach($applicationStatuses as $status)
                                <option value="{{ $status }}" {{ $selectedStatus === $status ? 'selected' : '' }}>{{ $status }}</option>
                            @endforeach
                        </select>
                    @endif
                </form>
                <a href="{{ route('applicants.export', ['programme' => $selectedProgramme, 'status' => $selectedStatus]) }}" id="exportCsv" class="btn btn-success btn-sm text-nowrap">
                    <i class="fas fa-download me-1 me-md-2"></i>
                    <span class="d-none d-sm-inline">Export CSV</span>
                    <span class="d-sm-none">Export</span>
                </a>
                @if($viewingSession)
                    <button
                        type="button"
                        id="admitAllPending"
                        class="btn btn-warning btn-sm text-nowrap"
                        data-session-id="{{ $viewingSession->id }}"
                        data-session-label="{{ $viewingSession->label }}">
                        <i class="fas fa-check-double me-1"></i>Admit all pending
                    </button>
                @endif
            </div>
        </div>
        
        <!-- Responsive Table Container -->
        <div class="table-responsive list-table-scroll">
            <table id="applicants-table" class="table table-bordered table-striped custom-table w-100">
                <thead>
                    <tr>
                        <th class="text-nowrap">S/N</th>
                        <th class="text-nowrap">Matric Number</th>
                        <th class="text-nowrap">Full Name</th>
                        <th class="text-nowrap">Programme</th>
                        <th class="text-nowrap">Status</th>
                        <th class="text-nowrap">Gender</th>
                        <th class="text-nowrap">State / LGA</th>
                        <th class="text-nowrap">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <style>
        /* Modal Fixes */
        .modal {
            z-index: 1055 !important;
        }
        
        .modal-backdrop {
            z-index: 1050 !important;
        }
        
        /* Responsive Table Styles */
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.1);
        }
        
        .custom-table {
            border: 1px solid #28a745 !important;
            border-radius: 6px;
            overflow: hidden;
            font-size: 14px;
            margin-bottom: 0;
        }
        
        .custom-table th,
        .custom-table td {
            border: 1px solid #e0e0e0 !important;
            vertical-align: middle;
            padding: 8px 9px !important;
            white-space: nowrap;
        }
        
        .custom-table thead {
            background-color: #28a745;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .custom-table thead th {
            border: 1px solid #28a745 !important;
            font-weight: 600;
            font-size: 13px;
            padding: 10px 9px !important;
        }
        
        /* Actions column optimization */
        .custom-table th:last-child,
        .custom-table td:last-child {
            width: 94px !important;
            min-width: 94px !important;
            max-width: 94px !important;
            text-align: center !important;
        }

        .custom-table th:nth-child(8),
        .custom-table td:nth-child(8) {
            position: sticky;
            right: 0;
            z-index: 3;
            background: #fff;
            box-sizing: border-box;
            overflow: hidden;
            box-shadow: -5px 0 8px -8px rgba(0, 0, 0, 0.7);
        }

        .custom-table thead th:nth-child(8) {
            z-index: 4;
            background: #28a745;
        }
        
        /* Make action buttons reasonably compact */
        .custom-table .btn-sm {
            padding: 0.25rem 0.4rem !important;
            font-size: 0.8rem !important;
            line-height: 1.2 !important;
        }

        .table-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            min-height: 32px;
            width: 100%;
            overflow: hidden;
        }

        .table-actions .btn {
            margin: 0 !important;
            width: 32px;
            height: 32px;
            padding: 0 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }
        
        /* Prevent table from expanding beyond container */
        .table-responsive {
            overflow-x: auto;
            overflow-y: hidden;
            max-width: 100%;
        }
        
        .custom-table {
            table-layout: auto !important;
            width: max-content !important;
            min-width: 100% !important;
        }
        
        /* Prevent text wrapping in all cells */
        .custom-table th,
        .custom-table td {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        
        .custom-table th:nth-child(5), .custom-table td:nth-child(5) { width: 48px !important; }

        /* Text formatting */
        .custom-table td:nth-child(3), /* Full Name */
        .custom-table td:nth-child(4) { /* Application Type */
            text-transform: capitalize !important;
        }
        
        /* Keep Application ID as uppercase */
        .custom-table td:nth-child(2) {
            text-transform: uppercase !important;
            overflow: visible !important;
            text-overflow: clip !important;
        }
        
        /* Make status badges reasonably sized */
        .custom-table .badge {
            font-size: 0.75rem !important;
            padding: 0.3rem 0.6rem !important;
        }
        
        .custom-table tbody tr {
            background-color: #fff;
            transition: background-color 0.2s ease;
        }
        
        .custom-table tbody tr:hover {
            background-color: #f9f9f9;
        }
        
        .editable {
            display: inline-block;
            min-width: 80px;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .editable:focus {
            outline: 2px solid #28a745;
            background: #f0fff4;
        }
        
        /* Action Buttons Styling */
        .btn-action {
            transition: all 0.2s ease;
            border-radius: 6px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }
        
        /* Mobile Optimizations */
        @media (max-width: 767.98px) {
            .custom-table {
                font-size: 12px;
            }
            
            .custom-table th,
            .custom-table td {
                padding: 8px 6px !important;
            }
            
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter {
                margin-bottom: 0.75rem;
            }
            
            .dataTables_wrapper .dataTables_length select,
            .dataTables_wrapper .dataTables_filter input {
                font-size: 14px;
                padding: 0.375rem 0.75rem;
            }
            
            .dataTables_wrapper .dataTables_paginate {
                margin-top: 1rem;
            }
            
            .dataTables_wrapper .dataTables_paginate .paginate_button {
                padding: 0.25rem 0.5rem;
                margin: 0 1px;
                font-size: 12px;
            }
        }
        
        /* Tablet Optimizations */
        @media (min-width: 768px) and (max-width: 1023.98px) {
            .custom-table {
                font-size: 13px;
            }
            
            .custom-table th,
            .custom-table td {
                padding: 9px 10px !important;
            }
        }
        
        /* Desktop Optimizations */
        @media (min-width: 1024px) {
            .custom-table th,
            .custom-table td {
                padding: 10px 12px !important;
            }
        }
    </style>

    @push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            const table = $('#applicants-table').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                scrollCollapse: true,
                autoWidth: false,
                pageLength: 25,
                ajax: {
                    url: '{{ route('applicants.index') }}',
                    data: function(data) {
                        data.programme = $('#programmeFilter').val();
                        data.status = $('#statusFilter').length ? $('#statusFilter').val() : '';
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'application_id', name: 'application_id' },
                    { data: 'full_name', name: 'full_name' },
                    { data: 'application_type', name: 'application_type' },
                    { data: 'status', name: 'status', orderable: false },
                    {
                        data: 'gender',
                        name: 'gender',
                        defaultContent: '',
                        render: function(data, type) {
                            if (type !== 'display') return data;
                            const gender = String(data || '').toLowerCase();
                            return gender === 'male' ? 'M' : (gender === 'female' ? 'F' : data || '');
                        }
                    },
                    {
                        data: null,
                        name: 'state',
                        defaultContent: '',
                        render: function(data, type, row) {
                            return [row.state, row.lga].filter(Boolean).join(' / ');
                        }
                    },
                    { data: 'actions', name: 'actions', orderable: false }
                ],
                order: [[1, 'desc']]
            });

            function updateExportLink() {
                const params = new URLSearchParams({
                    programme: $('#programmeFilter').val() || '',
                    status: $('#statusFilter').val() || ''
                });
                $('#exportCsv').attr('href', '{{ route('applicants.export') }}?' + params.toString());
            }

            $('#programmeFilter, #statusFilter').on('change', function() {
                updateExportLink();
                table.ajax.reload();
            });

            // Handle update status button click
            $(document).on('click', '.update-status', function(e) {
                e.preventDefault();
                var applicantId = $(this).data('id');
                var btn = $(this);

                if (confirm('Are you sure you want to mark this applicant as Admitted?')) {
                    $.ajax({
                        url: '/applicants/' + applicantId + '/update-status',
                        type: 'POST',
                        data: {
                            status: 'Admitted',
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            // Show success message
                            alert('Status updated to Admitted successfully!');
                            // Reload the datatable
                            $('#applicants-table').DataTable().ajax.reload();
                        },
                        error: function(xhr) {
                            var errorMsg = 'Error updating status. Please try again.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            alert(errorMsg);
                            console.error(xhr);
                        }
                    });
                }
            });

            $('#admitAllPending').on('click', function() {
                const button = $(this);
                const sessionId = button.data('session-id');
                const sessionLabel = button.data('session-label');
                if (!confirm(`Admit every pending application in the ${sessionLabel} session and send each applicant an admission email? This includes all programmes, regardless of the current filter.`)) {
                    return;
                }

                button.prop('disabled', true);
                $.ajax({
                    url: '{{ route('applicants.admit-all') }}',
                    type: 'POST',
                    data: {
                        academic_session_id: sessionId,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        alert(response.message);
                        table.ajax.reload();
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : 'Unable to admit the pending applications. Please try again.';
                        alert(message);
                    },
                    complete: function() {
                        button.prop('disabled', false);
                    }
                });
            });
        });
    </script>
    @endpush
</x-app-layout>
