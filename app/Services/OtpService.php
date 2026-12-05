<?php

namespace App\Services;

use App\Models\PhoneOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 10) {
            return '+91' . $digits;
        }
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return '+' . $digits;
        }
        return '+' . $digits;
    }

    public function findOrCreateCustomerByPhone(string $rawPhone, ?string $name = null): User
    {
        $normalized = $this->normalizePhone($rawPhone);
        $digitsOnly = preg_replace('/\D+/', '', $normalized);
        $last10 = substr($digitsOnly, -10);

        $user = User::where('phone', $normalized)
            ->orWhere('phone', $last10)
            ->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?", ["%{$last10}"])
            ->first();

        if ($user) {
            if ($name && $user->name === 'Guest Customer') {
                $user->update(['name' => $name]);
            }
            return $user;
        }

        return User::create([
            'name' => $name ?: 'Customer ' . substr($last10, -4),
            'email' => "u{$digitsOnly}@phone.salonhub.in",
            'phone' => $normalized,
            'password' => Hash::make(Str::random(24)),
            'role' => 'customer',
            'locale' => app()->getLocale(),
            'is_active' => true,
        ]);
    }

    public function sendOtp(string $rawPhone): array
    {
        $normalized = $this->normalizePhone($rawPhone);
        if (strlen(preg_replace('/\D+/', '', $normalized)) < 10) {
            throw ValidationException::withMessages([
                'phone' => ['Please enter a valid 10-digit mobile number.'],
            ]);
        }

        $otp = (string) random_int(100000, 999999);

        PhoneOtp::create([
            'phone' => $normalized,
            'otp_code' => $otp,
            'expires_at' => now()->addMinutes(10),
        ]);

        Log::info("SalonHub OTP for {$normalized}: {$otp}");

        $response = [
            'phone' => $normalized,
            'expires_in' => 600,
        ];

        // Expose OTP in local/testing environments when no live SMS gateway is configured
        if (app()->environment(['local', 'testing'])) {
            $response['demo_otp'] = $otp;
        }

        return $response;
    }

    public function verifyOtp(string $rawPhone, string $otp): User
    {
        $normalized = $this->normalizePhone($rawPhone);

        $record = PhoneOtp::where('phone', $normalized)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'otp' => ['OTP has expired or was not requested. Please request a new OTP.'],
            ]);
        }

        if ($record->attempts >= 5) {
            throw ValidationException::withMessages([
                'otp' => ['Too many invalid attempts. Please request a new OTP.'],
            ]);
        }

        if (! hash_equals($record->otp_code, trim($otp))) {
            $record->increment('attempts');
            throw ValidationException::withMessages([
                'otp' => ['Invalid OTP code. Please check and try again.'],
            ]);
        }

        $record->update(['verified_at' => now()]);

        return $this->findOrCreateCustomerByPhone($normalized);
    }
}
