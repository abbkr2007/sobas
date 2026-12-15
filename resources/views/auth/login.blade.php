<x-portal-auth-layout title="Sign in"
                      description="Access your application, admission updates and payment history."
                      icon="Lock" alternate="register">
    <form class="portal-auth-form" method="POST" action="{{ route('login') }}">
        @csrf
        <x-portal-auth-field name="login" label="Email, matric number, or confirmation number"
                             :value="env('IS_DEMO') ? 'admin@example.com' : null"
                             autocomplete="username" autocapitalize="none" spellcheck="false"
                             placeholder="Enter your email, matric number, or confirmation number" />

        <div class="portal-field">
            <label for="password">Password</label>
            <div class="portal-password">
                <input id="password" name="password" type="password" autocomplete="current-password"
                       value="{{ env('IS_DEMO') ? 'password' : '' }}" placeholder="Enter your password" required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button class="portal-password__toggle" id="password-toggle" type="button"
                        aria-controls="password" aria-label="Show password" hidden>Show</button>
            </div>
            @error('password')
                <p id="password-error" class="portal-field-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="portal-auth-options">
            <label for="remember_me">
                <input id="remember_me" name="remember" value="1" type="checkbox" @if(old('remember')) checked @endif>
                Remember me
            </label>
            <a class="portal-auth-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button class="portal-button portal-button--primary" type="submit">
            Sign in <x-portal-icon name="Arrow - Right" size="18" />
        </button>
    </form>

    @push('portal-auth-scripts')
        <script>
            const password = document.getElementById('password');
            const passwordToggle = document.getElementById('password-toggle');

            passwordToggle.hidden = false;
            passwordToggle.addEventListener('click', () => {
                const shouldShow = password.type === 'password';
                password.type = shouldShow ? 'text' : 'password';
                passwordToggle.textContent = shouldShow ? 'Hide' : 'Show';
                passwordToggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
            });
        </script>
    @endpush
</x-portal-auth-layout>
