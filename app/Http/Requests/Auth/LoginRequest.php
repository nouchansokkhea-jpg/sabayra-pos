<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\Security\SecurityActivityService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const DUMMY_BCRYPT_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:256'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $user = $this->validateCredentials();

        Auth::login($user, ! $user->isSuperAdmin() && $this->boolean('remember'));
    }

    /**
     * Validate the request's email and password without logging the user in yet.
     * Uses constant-window timeboxing and dummy bcrypt check to mitigate timing enumeration.
     *
     * @throws ValidationException
     */
    public function validateCredentials(): User
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');
        $provider = Auth::getProvider();
        $user = null;

        $valid = (new Timebox)->call(function (Timebox $timebox) use ($provider, $credentials, &$user): bool {
            $user = $provider->retrieveByCredentials($credentials);

            if (! $user instanceof User) {
                Hash::check((string) ($credentials['password'] ?? ''), self::DUMMY_BCRYPT_HASH);

                return false;
            }

            $matched = $provider->validateCredentials($user, $credentials);
            if ($matched) {
                $provider->rehashPasswordIfRequired($user, $credentials);
                $timebox->returnEarly();
            }

            return $matched;
        }, 200 * 1000);

        if (! $valid || ! $user instanceof User) {
            RateLimiter::hit($this->throttleKey(), 60);
            RateLimiter::hit($this->ipThrottleKey(), 60);
            RateLimiter::hit($this->accountThrottleKey(), 900);

            if ($user instanceof User) {
                $user->increment('failed_login_attempts');
                app(SecurityActivityService::class)->record(
                    $user,
                    'login_failed',
                    $this,
                    ['attempt_number' => (int) $user->fresh()->failed_login_attempts]
                );
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if ($user->status !== null && $user->status !== 'active') {
            RateLimiter::hit($this->throttleKey(), 60);
            app(SecurityActivityService::class)->record(
                $user,
                'login_failed',
                $this,
                ['reason' => 'account_suspended', 'status' => $user->status]
            );

            throw ValidationException::withMessages([
                'email' => 'Your account has been suspended. Please contact support.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->accountThrottleKey());

        return $user;
    }

    /**
     * Ensure the login request is not rate limited across (email+ip), IP, or account dimensions.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $exceededKey = null;
        if (RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            $exceededKey = $this->throttleKey();
        } elseif (RateLimiter::tooManyAttempts($this->accountThrottleKey(), 10)) {
            $exceededKey = $this->accountThrottleKey();
        } elseif (RateLimiter::tooManyAttempts($this->ipThrottleKey(), 25)) {
            $exceededKey = $this->ipThrottleKey();
        }

        if ($exceededKey === null) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($exceededKey);
        $lockedUser = User::where('email', Str::lower((string) $this->input('email')))->first();
        if ($lockedUser instanceof User) {
            app(SecurityActivityService::class)->record(
                $lockedUser,
                'login_locked',
                $this,
                ['retry_after_seconds' => $seconds]
            );
        }

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the primary (email + IP) rate limiting throttle key.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }

    /**
     * Per-IP spray throttle key across all accounts.
     */
    public function ipThrottleKey(): string
    {
        return 'login_ip:' . $this->ip();
    }

    /**
     * IP-independent per-account distributed brute-force throttle key.
     */
    public function accountThrottleKey(): string
    {
        return 'login_account:' . Str::transliterate(Str::lower($this->string('email')));
    }
}
