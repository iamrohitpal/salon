<?php

namespace App\Services;

use App\Models\GoogleReview;
use App\Models\Salon;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class GoogleMapsReviewService
{
    public function syncForSalon(Salon $salon, ?string $placeId = null): array
    {
        $apiKey = config('services.google_maps.api_key');
        if (! $apiKey) {
            throw ValidationException::withMessages([
                'google_place_id' => ['GOOGLE_MAPS_API_KEY is not configured in .env. Please add a valid Google Maps Places API key.'],
            ]);
        }

        $targetPlaceId = $placeId ?: $salon->google_place_id;

        // Auto-discover Place ID by salon name + address if not provided
        if (! $targetPlaceId) {
            $findResp = Http::get('https://maps.googleapis.com/maps/api/place/findplacefromtext/json', [
                'input' => "{$salon->name_en} {$salon->area} {$salon->city}",
                'inputtype' => 'textquery',
                'fields' => 'place_id',
                'key' => $apiKey,
            ]);

            if ($findResp->successful()) {
                $targetPlaceId = $findResp->json('candidates.0.place_id');
            }
        }

        if (! $targetPlaceId) {
            throw ValidationException::withMessages([
                'google_place_id' => ['Could not find a matching Google Place ID. Please enter the Google Place ID manually.'],
            ]);
        }

        $detailsResp = Http::get('https://maps.googleapis.com/maps/api/place/details/json', [
            'place_id' => $targetPlaceId,
            'fields' => 'name,rating,user_ratings_total,reviews',
            'reviews_sort' => 'newest',
            'key' => $apiKey,
        ]);

        if (! $detailsResp->successful() || $detailsResp->json('status') !== 'OK') {
            $err = $detailsResp->json('error_message') ?: ($detailsResp->json('status') ?? 'Unknown Google Places API error');
            throw ValidationException::withMessages([
                'google_place_id' => ["Google Maps API error: {$err}"],
            ]);
        }

        $result = $detailsResp->json('result', []);
        $reviews = $result['reviews'] ?? [];
        $synced = 0;

        foreach ($reviews as $rev) {
            $author = (string) ($rev['author_name'] ?? 'Google User');
            $time = (int) ($rev['time'] ?? time());
            $reviewKey = md5($author . '|' . $time);

            GoogleReview::updateOrCreate(
                [
                    'salon_id' => $salon->id,
                    'google_review_id' => $reviewKey,
                ],
                [
                    'author_name' => $author,
                    'author_photo_url' => $rev['profile_photo_url'] ?? null,
                    'rating' => max(1, min(5, (int) ($rev['rating'] ?? 5))),
                    'comment' => $rev['text'] ?? null,
                    'relative_time_description' => $rev['relative_time_description'] ?? null,
                    'reviewed_at' => Carbon::createFromTimestamp($time),
                ]
            );
            $synced++;
        }

        $salon->update([
            'google_place_id' => $targetPlaceId,
            'google_reviews_synced_at' => now(),
        ]);

        return [
            'place_id' => $targetPlaceId,
            'synced' => $synced,
            'google_rating' => $result['rating'] ?? null,
            'google_total_ratings' => $result['user_ratings_total'] ?? null,
        ];
    }
}
