<?php

namespace App\Http\Controllers;

use App\Models\Salon;
use App\Models\SalonHour;
use App\Models\User;
use App\Services\OtpService;
use App\Services\QrAttributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => __('auth.failed'),
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'This account is suspended.']);
        }

        return redirect()->intended(match ($user->role) {
            'super_admin' => '/admin/dashboard',
            'vendor' => '/vendor/dashboard',
            default => '/customer/dashboard',
        });
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request, QrAttributionService $qrService): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['nullable', 'in:customer,vendor'],
            'salon_name' => ['required_if:role,vendor', 'nullable', 'string', 'max:160'],
            'salon_city' => ['required_if:role,vendor', 'nullable', 'string', 'max:80'],
            'salon_area' => ['required_if:role,vendor', 'nullable', 'string', 'max:120'],
            'salon_address' => ['required_if:role,vendor', 'nullable', 'string', 'max:255'],
            'salon_pin' => ['required_if:role,vendor', 'nullable', 'string', 'max:12'],
        ]);

        $role = $data['role'] ?? 'customer';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => $role,
            'locale' => app()->getLocale(),
            'is_active' => true,
        ]);

        if ($role === 'vendor') {
            $slug = Str::slug($data['salon_name']) . '-' . Str::lower(Str::random(4));
            $salon = Salon::create([
                'owner_id' => $user->id,
                'slug' => $slug,
                'name_en' => $data['salon_name'],
                'name_hi' => $data['salon_name'],
                'salon_type' => 'unisex',
                'phone' => $data['phone'] ?? '+91 98000 00000',
                'email' => $data['email'],
                'address_line' => $data['salon_address'] ?? '',
                'area' => $data['salon_area'] ?? '',
                'city' => $data['salon_city'] ?? 'Mumbai',
                'pin_code' => $data['salon_pin'] ?? '400001',
                'status' => 'pending',
            ]);
            for ($d = 0; $d <= 6; $d++) {
                SalonHour::create(['salon_id' => $salon->id, 'day_of_week' => $d]);
            }
            $qrService->ensureQrForSalon($salon);
        }

        Auth::login($user);

        return redirect()->intended($role === 'vendor' ? '/vendor/dashboard' : '/customer/dashboard');
    }

    public function sendOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:20'],
        ]);

        return response()->json($otpService->sendOtp($data['phone']));
    }

    public function verifyOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = $otpService->verifyOtp($data['phone'], $data['otp']);

        if (! $user->is_active) {
            return back()->withErrors(['phone' => 'This account is suspended.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(match ($user->role) {
            'super_admin' => '/admin/dashboard',
            'vendor' => '/vendor/dashboard',
            default => '/customer/dashboard',
        });
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
