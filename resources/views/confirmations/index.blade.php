<x-app-layout title="Confirmation list" :assets="['data-table']">
    
    <div class="container-fluid px-2 px-md-3 py-3">
        <!-- Responsive Button Container -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
            <div>
                <h1 class="portal-page-title mb-1">Confirmation List</h1>
                <p class="text-muted small mb-0">
                    Session: {{ $viewingSession ? $viewingSession->label : 'No session selected' }}.
                    @if(auth()->user()->canAccessAdminMenu('admin.settings'))
                        <a href="{{ route('admin.registration.index') }}">Change in Settings</a>
                    @endif
                </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <form method="GET" action="{{ route('confirmations.index') }}" class="d-flex flex-column flex-sm-row gap-2">
                    <select name="programme" id="programmeFilter" class="form-select form-select-sm">
                        <option value="">All Programmes</option>
                        @foreach($availableProgrammes as $programme)
                            <option value="{{ $programme }}" {{ $selectedProgramme === $programme ? 'selected' : '' }}>
                                {{ \App\Models\Application::programmeLabel($programme) }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('confirmations.export', ['programme' => $selectedProgramme]) }}" id="exportCsv" class="btn btn-success btn-sm text-nowrap">
                    <i class="fas fa-download me-1 me-md-2"></i>
                    <span class="d-none d-sm-inline">Export CSV</span>
                    <span class="d-sm-none">Export</span>
                </a>
            </div>
        </div>
        
        <!-- Responsive Table Container -->
        <div class="table-responsive list-table-scroll">
            <table id="confirmations-table" class="table table-bordered table-striped custom-table w-100">
                <thead>
                    <tr>
                        <th class="text-nowrap">S/N</th>
                        <th class="text-nowrap">Matric Number</th>
                        <th class="text-nowrap">Confirmation Number</th>
                        <th class="text-nowrap">Full Name</th>
                        <th class="text-nowrap">Programme</th>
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
            box-shadow: 0 2px 8px rgba(23, 162, 184, 0.1);
        }
        
        .custom-table {
            border: 1px solid #17a2b8 !important;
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
            background-color: #17a2b8;
            color: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .custom-table thead th {
            border: 1px solid #17a2b8 !important;
            font-weight: 600;
            font-size: 13px;
            padding: 10px 9px !important;
        }
        
        /* Actions column optimization */
        .custom-table th:last-child,
        .custom-table td:last-child {
            width: 58px !important;
            min-width: 58px !important;
            max-width: 58px !important;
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
            background: #17a2b8;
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
        
        .custom-table th:nth-child(6), .custom-table td:nth-child(6) { width: 48px !important; }

        /* Text formatting */
        .custom-table td:nth-child(4), /* Full Name */
        .custom-table td:nth-child(5) { /* Application Type */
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
        
        /* Mobile Optimizations */
        @media (max-width: 767.98px) {
            .custom-table {
                font-size: 12px;
            }
            
            .custom-table th,
            .custom-table td {
                padding: 8px 6px !important;
            }
        }
    </style>

    @push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            const table = $('#confirmations-table').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                scrollCollapse: true,
                autoWidth: false,
                pageLength: 25,
                ajax: {
                    url: '{{ route('confirmations.index') }}',
                    data: function(data) {
                        data.programme = $('#programmeFilter').val();
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'application_id', name: 'application_id' },
                    { data: 'confirmation_number', name: 'confirmation_number', defaultContent: '—' },
                    { data: 'full_name', name: 'full_name' },
                    { data: 'application_type', name: 'application_type' },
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
                order: [[0, 'desc']]
            });

            function updateExportLink() {
                const params = new URLSearchParams({
                    programme: $('#programmeFilter').val() || ''
                });
                $('#exportCsv').attr('href', '{{ route('confirmations.export') }}?' + params.toString());
            }

            $('#programmeFilter').on('change', function() {
                updateExportLink();
                table.ajax.reload();
            });
        });
    </script>
    @endpush
</x-app-layout>
