<x-app-layout title="Add applicant accounts" :assets="$assets ?? []">
    <section class="dashboard-card dashboard-card__body">
        <h1 class="portal-page-title">Generate applicant accounts</h1>
        <div class="alert alert-info d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <span>Active session <strong>{{ optional($activeSession)->label ?? 'Not configured' }}</strong></span>
            @if(auth()->user()->canAccessAdminMenu('admin.settings'))
                <a href="{{ route('admin.registration.index') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-calendar-alt me-1"></i>Open Application Control
                </a>
            @endif
        </div>
        <form action="{{ route('bulk-users.create') }}" method="POST" class="col-md-6">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="accountCount">Number of accounts</label>
                <input id="accountCount" type="number" name="count" class="form-control" value="{{ old('count') }}" min="1" required>
            </div>
            <button type="submit" class="btn btn-success">Generate accounts</button>
        </form>
    </section>
</x-app-layout>
