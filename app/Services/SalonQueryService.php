<?php

namespace App\Services;

use App\Models\Salon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SalonQueryService
{
    public function search(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $lat = isset($filters['lat']) && is_numeric($filters['lat']) ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) && is_numeric($filters['lng']) ? (float) $filters['lng'] : null;
        $distanceKm = isset($filters['distance']) && is_numeric($filters['distance']) ? (float) $filters['distance'] : null;

        $query = Salon::query()
            ->where('status', 'active')
            ->with(['hours', 'qrCode:id,salon_id,qr_code_code,is_active'])
            ->withCount(['reviews', 'services' => fn ($q) => $q->where('is_active', true)]);

        if ($lat !== null && $lng !== null) {
            $haversine = "(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))";
            $query->select('salons.*')
                ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat]);

            if ($distanceKm) {
                $query->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $distanceKm]);
            }
        } else {
            $query->select('salons.*');
        }

        if (! empty($filters['q'])) {
            $term = '%' . trim($filters['q']) . '%';
            $query->where(function (Builder $q) use ($term) {
                $q->where('name_en', 'like', $term)
                    ->orWhere('name_hi', 'like', $term)
                    ->orWhere('area', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('pin_code', 'like', $term)
                    ->orWhereHas('services', function (Builder $sq) use ($term) {
                        $sq->where('is_active', true)
                            ->where(fn ($w) => $w->where('name_en', 'like', $term)->orWhere('name_hi', 'like', $term));
                    });
            });
        }

        if (! empty($filters['city'])) {
            $query->where('city', $filters['city']);
        }

        if (! empty($filters['area'])) {
            $query->where('area', 'like', '%' . $filters['area'] . '%');
        }

        if (! empty($filters['pin_code'])) {
            $query->where('pin_code', $filters['pin_code']);
        }

        if (! empty($filters['salon_type'])) {
            $query->where('salon_type', $filters['salon_type']);
        }

        if (! empty($filters['category'])) {
            $catSlug = $filters['category'];
            $query->whereHas('services', function (Builder $sq) use ($catSlug) {
                $sq->where('is_active', true)
                    ->whereHas('category', fn ($cq) => $cq->where('slug', $catSlug));
            });
        }

        if (! empty($filters['min_rating']) && is_numeric($filters['min_rating'])) {
            $query->where('avg_rating', '>=', (float) $filters['min_rating']);
        }

        if (! empty($filters['min_price']) && is_numeric($filters['min_price'])) {
            $query->where('starting_price_inr', '>=', (int) $filters['min_price']);
        }

        if (! empty($filters['max_price']) && is_numeric($filters['max_price'])) {
            $query->where('starting_price_inr', '<=', (int) $filters['max_price']);
        }

        if (! empty($filters['has_offers'])) {
            $query->whereHas('services', fn ($sq) => $sq->where('is_active', true)->whereNotNull('discounted_price_inr'));
        }

        if (! empty($filters['open_now'])) {
            $nowDow = now()->dayOfWeek;
            $nowTime = now()->format('H:i:s');
            $query->whereHas('hours', function (Builder $hq) use ($nowDow, $nowTime) {
                $hq->where('day_of_week', $nowDow)
                    ->where('is_closed', false)
                    ->where('open_time', '<=', $nowTime)
                    ->where('close_time', '>=', $nowTime);
            });
        }

        $sort = $filters['sort'] ?? 'recommended';
        match ($sort) {
            'nearest' => $lat !== null && $lng !== null
                ? $query->orderBy('distance_km')
                : $query->orderByDesc('is_featured')->orderByDesc('avg_rating'),
            'rating' => $query->orderByDesc('avg_rating')->orderByDesc('total_reviews'),
            'reviews' => $query->orderByDesc('total_reviews')->orderByDesc('avg_rating'),
            'price_low' => $query->orderBy('starting_price_inr'),
            'price_high' => $query->orderByDesc('starting_price_inr'),
            'popular' => $query->orderByDesc('total_bookings')->orderByDesc('avg_rating'),
            default => $query->orderByDesc('is_featured')->orderByDesc('avg_rating'),
        };

        return $query->paginate($perPage)->withQueryString();
    }
}
