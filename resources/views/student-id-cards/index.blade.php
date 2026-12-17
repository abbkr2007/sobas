<x-app-layout title="Student ID cards">
    <div class="container-fluid px-3 px-lg-4 py-4">
        <header class="mb-3">
            <h1 class="portal-page-title mb-1">Student ID Cards</h1>
            <p class="text-muted small mb-0">
                @if($viewingSession)
                    Academic session {{ $viewingSession->label }}
                @else
                    No academic session selected.
                @endif
            </p>
        </header>

        <form method="GET" action="{{ route('student-id-cards.index') }}" class="mb-3" style="max-width: 36rem;">
            <label for="student-search" class="form-label">Find a confirmed student</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="search" id="student-search" name="search" value="{{ $search }}" maxlength="100"
                       class="form-control flex-grow-1 w-auto" placeholder="Name or number">
                <button type="submit" class="btn btn-success">Search</button>
                @if($search !== '')
                    <a href="{{ route('student-id-cards.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
            @error('search')
                <p class="small text-danger mt-2">{{ $message }}</p>
            @enderror
        </form>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="text-nowrap">S/N</th>
                            <th scope="col">Student Name</th>
                            <th scope="col" class="text-nowrap">Application Number</th>
                            <th scope="col" class="text-nowrap">Confirmation Number</th>
                            <th scope="col">Programme</th>
                            <th scope="col" class="text-end">ID Card</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            <tr>
                                <td>{{ ($students->firstItem() ?? 0) + $loop->index }}</td>
                                <th scope="row">{{ implode(' ', array_filter([$student->firstname, $student->middlename, $student->surname])) }}</th>
                                <td>{{ $student->application_id }}</td>
                                <td>{{ $student->confirmation_number ?? '—' }}</td>
                                <td>{{ $student->programme_name }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('student-id-cards.print', $student->id) }}"
                                       class="btn btn-sm btn-outline-success"
                                       aria-label="Print ID card for {{ $student->application_id }}">Print ID Card</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted">No confirmed students found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $students->links('pagination::bootstrap-4') }}
    </div>
</x-app-layout>
