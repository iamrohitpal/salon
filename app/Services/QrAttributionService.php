<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\SalonQrCode;
use App\Models\SalonQrScan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrAttributionService
{
    public function ensureQrForSalon(Salon $salon): SalonQrCode
    {
        if ($salon->qrCode) {
            return $salon->qrCode;
        }

        $code = 'SH-QR-' . strtoupper(Str::random(6));
        return SalonQrCode::create([
            'salon_id' => $salon->id,
            'qr_code_code' => $code,
            'target_url' => url("/salon/{$salon->slug}?source=qr&qr={$code}"),
            'stand_template' => 'atelier_gold_a5',
            'is_active' => true,
        ]);
    }

    public function regenerateQr(Salon $salon): SalonQrCode
    {
        $code = 'SH-QR-' . strtoupper(Str::random(6));
        return SalonQrCode::updateOrCreate(
            ['salon_id' => $salon->id],
            [
                'qr_code_code' => $code,
                'target_url' => url("/salon/{$salon->slug}?source=qr&qr={$code}"),
                'is_active' => true,
                'regenerated_at' => now(),
            ]
        );
    }

    public function trackScan(Salon $salon, ?string $qrCodeCode, Request $request): ?array
    {
        $qr = SalonQrCode::where('salon_id', $salon->id)
            ->when($qrCodeCode, fn ($q) => $q->where('qr_code_code', $qrCodeCode))
            ->where('is_active', true)
            ->first();

        if (! $qr) {
            return null;
        }

        $sessionToken = $request->session()->getId() ?: Str::random(32);
        $ua = strtolower((string) $request->userAgent());
        $device = str_contains($ua, 'ipad') || str_contains($ua, 'tablet')
            ? 'tablet'
            : (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone') ? 'mobile' : 'desktop');

        // Deduplicate: do not count page refreshes in the last 30 minutes as new scans
        $existingScan = SalonQrScan::where('qr_code_id', $qr->id)
            ->where('session_token', $sessionToken)
            ->where('scanned_at', '>=', now()->subMinutes(30))
            ->first();

        if (! $existingScan) {
            $existingScan = SalonQrScan::create([
                'salon_id' => $salon->id,
                'qr_code_id' => $qr->id,
                'session_token' => $sessionToken,
                'device_type' => $device,
                'scanned_at' => now(),
            ]);
        }

        $attribution = [
            'salon_id' => $salon->id,
            'qr_code_id' => $qr->id,
            'qr_code_code' => $qr->qr_code_code,
            'scan_id' => $existingScan->id,
            'source' => 'qr',
        ];

        $request->session()->put('qr_attribution', $attribution);

        return $attribution;
    }

    public function generateSvg(SalonQrCode $qr, int $size = 240): string
    {
        return (string) QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($qr->target_url);
    }
}
