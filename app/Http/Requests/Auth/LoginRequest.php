<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    public const ATTEMPTS_DECAY_SECONDS = 60;

    public const LOCKOUT_SECONDS = 10;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Str::lower($this->input('name'))]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function lockoutSecondsRemaining(): int
    {
        if (! RateLimiter::tooManyAttempts($this->lockoutKey(), 1)) {
            return 0;
        }

        return max(1, RateLimiter::availableIn($this->lockoutKey()));
    }

    public function registerFailedAttempt(): int
    {
        RateLimiter::hit($this->throttleKey(), self::ATTEMPTS_DECAY_SECONDS);

        if (RateLimiter::attempts($this->throttleKey()) < self::MAX_ATTEMPTS) {
            return 0;
        }

        RateLimiter::hit($this->lockoutKey(), self::LOCKOUT_SECONDS);

        return self::LOCKOUT_SECONDS;
    }

    public function clearFailedAttempts(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('name')).'|'.$this->ip());
    }

    private function lockoutKey(): string
    {
        return $this->throttleKey().':lockout';
    }
}
