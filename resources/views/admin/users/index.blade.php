<x-app-layout title="Admin accounts">
    <div class="container-fluid px-3 px-lg-4 py-4">
        <header class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <h1 class="portal-page-title mb-0">Admin accounts</h1>
            <a href="{{ route('admin-users.create') }}" class="btn btn-success">Add Admin</a>
        </header>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Menu access</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins as $admin)
                            <tr>
                                <th scope="row">{{ $admin->full_name }}</th>
                                <td>{{ $admin->email }}</td>
                                <td>{{ $admin->isFullAdmin() ? 'Full access' : (implode(', ', $admin->adminMenus()) ?: 'Dashboard only') }}</td>
                                <td class="text-end text-nowrap">
                                    @if($admin->user_type === \App\Models\AdminUser::STAFF_ADMIN_TYPE)
                                        <div class="d-inline-flex gap-2">
                                            <a href="{{ route('admin-users.edit', $admin) }}" class="btn btn-sm btn-outline-success"
                                               aria-label="Edit {{ $admin->full_name }}">Edit</a>
                                            <form method="POST" action="{{ route('admin-users.destroy', $admin) }}"
                                                  onsubmit="return window.confirm('Delete this staff admin account?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        aria-label="Delete {{ $admin->full_name }}">Delete</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-muted">No admin accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $admins->links('pagination::bootstrap-4') }}
    </div>
</x-app-layout>
