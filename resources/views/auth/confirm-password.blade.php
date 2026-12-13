<x-app-layout title="Confirm password">
    <section class="dashboard-card dashboard-card__body">
        <h1 class="h4">Confirm your password</h1>
        <p>Enter your password to continue.</p>
        <form method="POST" action="{{ route('password.confirm') }}" class="col-md-7 col-lg-5">
            @csrf
            <label for="password" class="form-label">Password</label>
            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                   autocomplete="current-password" required @error('password') aria-describedby="password-error" @enderror>
            @error('password')<div id="password-error" class="invalid-feedback">{{ $message }}</div>@enderror
            <button class="portal-button portal-button--primary mt-3" type="submit">Confirm password</button>
        </form>
    </section>
</x-app-layout>
