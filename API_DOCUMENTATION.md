# SalonHub — REST API Documentation

Base URL: `/api`

## Health
- `GET /api/health` — Returns `{ "status": "ok", "app": "SalonHub" }`.

## Public Discovery & Booking Endpoints
- `GET /api/salons` & `GET /api/salons/nearby`
  - Query params: `q`, `city`, `area`, `pin_code`, `lat`, `lng`, `distance` (km), `salon_type`, `category`, `min_rating`, `min_price`, `max_price`, `has_offers`, `open_now`, `sort` (`recommended|nearest|rating|reviews|price_low|price_high|popular`), `per_page`.
  - Returns paginated `Salon` list with `distance_km` when `lat`/`lng` provided.
- `GET /api/salons/{slug}`
  - Returns active salon details, opening hours, active bilingual services, active workers, published reviews, and QR metadata.
- `GET /api/salons/{slug}/availability`
  - Params: `date` (`YYYY-MM-DD`), `service_ids[]`, optional `worker_id`.
  - Returns real-time bookable time slots (`time`, `label`, `start_at`, `end_at`, `available_worker_ids`).
- `GET /api/salons/{slug}/qr`
  - Returns `{ qr_code_code, target_url, is_active }`.

## Payment Webhooks
- `POST /api/payments/razorpay/webhook`
  - Verifies `X-Razorpay-Signature` HMAC-SHA256 when `RAZORPAY_WEBHOOK_SECRET` is configured and updates payment state idempotently.

## Authenticated Endpoints (`auth:sanctum`)
- `GET /api/customer/bookings` — Paginated bookings for the authenticated customer.
- `POST /api/customer/bookings/{booking}/cancel` — Cancels booking (policy-enforced) and triggers refund if paid online.
- `GET /api/vendor/bookings` (`role:vendor,super_admin`) — Paginated bookings scoped strictly to the vendor's salon.
