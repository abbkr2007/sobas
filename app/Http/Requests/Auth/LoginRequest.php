<?php


namespace App\Http\Requests\Auth;

use App\Models\Application;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'login' => 'required|string', // single input for email or mat_id
            'password' => 'required|string',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     */
    public function authenticate()
    {
        $this->ensureIsNotRateLimited();

        $loginInput = $this->input('login');
        $isEmail = filter_var($loginInput, FILTER_VALIDATE_EMAIL) !== false;
        $password = $this->input('password');
        $remember = $this->filled('remember');

        if (Schema::hasTable('admin_users') && Auth::guard('admin')->attempt([
            ($isEmail ? 'email' : 'login_name') => $loginInput,
            'password' => $password,
        ], $remember)) {
            Auth::shouldUse('admin');
        } else {
            $authenticated = Auth::guard('web')->attempt([
                ($isEmail ? 'email' : 'mat_id') => $loginInput,
                'password' => $password,
            ], $remember);

            if (!$authenticated && !$isEmail) {
                $application = Application::where('confirmation_number', $loginInput)
                    ->where('status', 'Confirmed')
                    ->first();

                if ($application) {
                    $authenticated = Auth::guard('web')->attempt([
                        'mat_id' => $application->application_id,
                        'password' => $password,
                    ], $remember);
                }
            }

            if (!$authenticated) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'login' => __('auth.failed'),
                ]);
            }

            Auth::shouldUse('web');
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited()
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey()
    {
        return Str::lower($this->input('login')).'|'.$this->ip();
    }
}
