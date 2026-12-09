<x-app-layout>
    @php
        $selectedMenus = (array) old('menus', $admin ? array_keys($admin->adminMenus()) : []);
    @endphp
    <div class="container-fluid px-3 px-lg-4 py-4">
        <div class="row">
            <div class="col-lg-9 col-xl-7">
                <h1 class="h4 mb-3">{{ $admin ? 'Edit admin access' : 'Add Admin' }}</h1>
                <form method="POST" action="{{ $admin ? route('admin-users.update', $admin) : route('admin-users.store') }}" class="card shadow-sm">
                    @csrf
                    @if($admin)
                        @method('PATCH')
                    @endif

                    <div class="card-body p-3 p-md-4">
                        @if($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($admin)
                            <p class="fw-semibold mb-1">{{ $admin->full_name }}</p>
                            <p class="text-muted mb-4">{{ $admin->email }}</p>
                        @else
                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <label for="first_name" class="form-label">First name</label>
                                    <input id="first_name" name="first_name" class="form-control" value="{{ old('first_name') }}" maxlength="255" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="last_name" class="form-label">Last name</label>
                                    <input id="last_name" name="last_name" class="form-control" value="{{ old('last_name') }}" maxlength="255" required>
                                </div>
                                <div class="col-12">
                                    <label for="email" class="form-label">Sign-in email</label>
                                    <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" maxlength="255" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="password" class="form-label">Password</label>
                                    <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" maxlength="72" required>
                                </div>
                                <div class="col-sm-6">
                                    <label for="password_confirmation" class="form-label">Confirm password</label>
                                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                                </div>
                            </div>
                        @endif

                        <fieldset aria-describedby="menu-help">
                            <legend class="h6">Menu access</legend>
                            <p id="menu-help" class="text-muted small mb-3">Each selection grants access to the section and its actions. Every admin can open the Dashboard.</p>
                            <div class="row g-3">
                                @foreach($menus as $key => $label)
                                    <div class="col-sm-6">
                                        <div class="form-check">
                                            <input id="{{ $key }}" name="menus[]" type="checkbox" value="{{ $key }}" class="form-check-input"
                                                   {{ in_array($key, $selectedMenus, true) ? 'checked' : '' }}>
                                            <label for="{{ $key }}" class="form-check-label">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
                        <a href="{{ route('admin-users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">{{ $admin ? 'Save access' : 'Create Admin' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
