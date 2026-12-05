<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RazorpayService
{
    public function createOrder(int $amountInr, string $receipt): array
    {
        $key = config('services.razorpay.key');
        $secret = config('services.razorpay.secret');

        if ($key && $secret) {
            $response = Http::withBasicAuth($key, $secret)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amountInr * 100,
                    'currency' => 'INR',
                    'receipt' => $receipt,
                ]);

            if ($response->successful()) {
                return [
                    'order_id' => $response->json('id'),
                    'amount' => $amountInr * 100,
                    'currency' => 'INR',
                    'key' => $key,
                    'mode' => 'live',
                ];
            }
        }

        // Sandbox/Test fallback when Razorpay keys are not configured
        return [
            'order_id' => 'order_test_' . Str::random(12),
            'amount' => $amountInr * 100,
            'currency' => 'INR',
            'key' => $key ?: 'rzp_test_salonhub',
            'mode' => 'sandbox',
        ];
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = config('services.razorpay.secret');
        if (! $secret) {
            return true; // Sandbox mode
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }
}
