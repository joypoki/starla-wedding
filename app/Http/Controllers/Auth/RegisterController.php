<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    /**
     * Show the public customer registration form.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('landing');
        }

        return view('auth.register');
    }

    /**
     * Register a new customer account with rate limiting and strict role enforcement.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $this->ensureIsNotRateLimited($request);

        $throttleKey = $this->throttleKey($request);
        $validated   = $request->validated();

        RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

        $user = DB::transaction(function () use ($validated, $request): User {
            // Always force Customer role server-side regardless of any client payload.
            $customerRole = Role::where('slug', Role::CUSTOMER)->firstOrFail();

            $user = User::create([
                'role_id'   => $customerRole->id,
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'phone'     => $validated['phone'],
                'password'  => $validated['password'],
                'is_active' => true,
            ]);

            Customer::create([
                'user_id' => $user->id,
                'address' => $validated['address'] ?? null,
            ]);

            AuditLog::create([
                'user_id'     => $user->id,
                'action'      => 'register_customer',
                'module'      => 'auth',
                'description' => "Self-registered customer account #{$user->id} ({$user->email}).",
                'ip_address'  => $request->ip(),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')
            ->with('status', 'Pendaftaran berhasil! Selamat datang di STARLA Wedding Organizer.');
    }

    /**
     * Ensure the registration request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function ensureIsNotRateLimited(Request $request): void
    {
        $key = $this->throttleKey($request);

        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    protected function throttleKey(Request $request): string
    {
        return 'register|' . $request->ip();
    }
}
