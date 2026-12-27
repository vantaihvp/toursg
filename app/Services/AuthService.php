<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Encapsulates authentication workflows for the first-party SPA using
 * Sanctum's cookie/session (stateful) guard.
 */
class AuthService
{
    public function __construct(
        private readonly AuthManager $auth,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::User,
        ]);
    }

    /**
     * Authenticate against the session guard and rotate the session id.
     *
     * @param  array{email: string, password: string}  $credentials
     *
     * @throws ValidationException
     */
    public function login(Request $request, array $credentials, bool $remember = false): User
    {
        if (! $this->auth->guard('web')->attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => ['Thông tin đăng nhập không chính xác.'],
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = $this->auth->guard('web')->user();

        return $user;
    }

    /**
     * Update the authenticated user's own profile. Password is only rotated
     * when a new one is supplied (already validated against current_password).
     *
     * @param  array{name: string, email: string, password?: ?string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $user->update($attributes);

        return $user->refresh();
    }

    public function logout(Request $request): void
    {
        $this->auth->guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
