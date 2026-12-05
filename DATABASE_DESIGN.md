# SalonHub — Database Design

All tables use `utf8mb4_unicode_ci` to support full Unicode Hindi (Devanagari) and English text, with proper foreign keys, composite indexes, and soft deletes on core entities.

## 1. Core & Authentication
- `users`: `id`, `name`, `email` (unique), `phone`, `password`, `role` (`super_admin`, `vendor`, `worker`, `customer`), `locale` (`en`, `hi`), `avatar_url`, `is_active`, `email_verified_at`, `timestamps`, `softDeletes`.
- `customer_addresses`: `id`, `user_id` (FK), `label`, `address_line`, `area`, `city`, `pin_code`, `latitude`, `longitude`, `is_default`, `timestamps`.

## 2. Master Data & Localization
- `cities`: `id`, `name_en`, `name_hi`, `state_en`, `state_hi`, `is_active`, `sort_order`.
- `service_categories`: `id`, `slug` (unique), `name_en`, `name_hi`, `icon`, `sort_order`, `is_active`, `timestamps`.

## 3. Salons & Discovery
- `salons`: `id`, `owner_id` (FK `users`), `slug` (unique), `name_en`, `name_hi`, `description_en`, `description_hi`, `salon_type` (`unisex`, `women`, `men`, `spa`, `beauty_parlour`, `hair_salon`), `logo_url`, `cover_image_url`, `phone`, `email`, `address_line`, `area`, `city`, `pin_code`, `latitude`, `longitude`, `avg_rating`, `total_reviews`, `starting_price_inr`, `commission_rate_pct`, `slot_interval_minutes`, `advance_payment_pct`, `is_verified`, `is_featured`, `status` (`pending`, `active`, `rejected`, `suspended`), `policies_en`, `policies_hi`, `timestamps`, `softDeletes`.
  - Indexes: `(status, city)`, `(latitude, longitude)`, `(avg_rating)`, `(starting_price_inr)`, `(pin_code)`.
- `salon_images`: `id`, `salon_id` (FK), `image_url`, `caption_en`, `caption_hi`, `sort_order`, `timestamps`.
- `salon_hours`: `id`, `salon_id` (FK), `day_of_week` (0-6), `open_time`, `close_time`, `is_closed`.
- `salon_holidays`: `id`, `salon_id` (FK), `holiday_date`, `reason_en`, `reason_hi`, `timestamps`.

## 4. Services & Workers
- `salon_services`: `id`, `salon_id` (FK), `category_id` (FK), `name_en`, `name_hi`, `description_en`, `description_hi`, `image_url`, `price_inr`, `discounted_price_inr`, `duration_minutes`, `buffer_minutes`, `is_active`, `timestamps`, `softDeletes`.
- `workers`: `id`, `salon_id` (FK), `user_id` (nullable FK `users`), `name`, `phone`, `photo_url`, `designation_en`, `designation_hi`, `experience_years`, `specialization_en`, `specialization_hi`, `bio_en`, `bio_hi`, `avg_rating`, `total_reviews`, `is_active`, `timestamps`, `softDeletes`.
- `worker_services`: `worker_id` (FK), `salon_service_id` (FK) — composite PK.
- `worker_schedules`: `id`, `worker_id` (FK), `day_of_week` (0-6), `start_time`, `end_time`, `break_start_time`, `break_end_time`, `is_off`.
- `worker_holidays`: `id`, `worker_id` (FK), `holiday_date`, `reason`, `timestamps`.
- `blocked_slots`: `id`, `salon_id` (FK), `worker_id` (nullable FK), `blocked_date`, `start_time`, `end_time`, `reason`, `timestamps`.

## 5. Booking Engine & Slot Locking
- `bookings`: `id`, `booking_code` (unique e.g. `SHB-2026-1001`), `salon_id` (FK), `customer_id` (FK `users`), `worker_id` (nullable FK `workers`), `booking_date`, `start_at`, `end_at`, `total_duration_minutes`, `subtotal_inr`, `discount_inr`, `tax_inr`, `total_amount_inr`, `paid_amount_inr`, `payment_method` (`razorpay_full`, `razorpay_advance`, `pay_at_salon`, `cash`), `payment_status` (`pending`, `processing`, `paid`, `partially_paid`, `failed`, `partially_refunded`, `refunded`), `status` (`pending`, `confirmed`, `arrived`, `in_service`, `completed`, `cancelled`, `rejected`), `booking_source` (`website`, `qr`, `direct`, `campaign`), `qr_code_id` (nullable FK), `coupon_id` (nullable FK), `notes`, `cancelled_reason`, `timestamps`, `softDeletes`.
  - Indexes: `(salon_id, booking_date, status)`, `(worker_id, start_at, end_at)`, `(customer_id, status)`.
- `booking_services`: `id`, `booking_id` (FK), `salon_service_id` (FK), `worker_id` (nullable FK), `service_name_en`, `service_name_hi`, `price_inr`, `duration_minutes`, `start_at`, `end_at`.
- `booking_reservations`: `id`, `salon_id` (FK), `worker_id` (nullable FK), `customer_id` (nullable FK), `session_token`, `start_at`, `end_at`, `expires_at`, `timestamps`.
- `booking_status_histories`: `id`, `booking_id` (FK), `changed_by` (nullable FK `users`), `from_status`, `to_status`, `note`, `created_at`.

## 6. QR Code & Attribution Engine
- `salon_qr_codes`: `id`, `salon_id` (FK unique), `qr_code_code` (unique e.g. `SH-QR-001`), `target_url`, `stand_template`, `is_active`, `regenerated_at`, `timestamps`.
- `salon_qr_scans`: `id`, `salon_id` (FK), `qr_code_id` (FK), `session_token`, `device_type`, `converted_booking_id` (nullable FK `bookings`), `scanned_at`.

## 7. Payments, Commissions, Coupons, Reviews, CMS & Notifications
- `payments`: `id`, `booking_id` (FK), `gateway` (`razorpay`, `cash`, `pay_at_salon`), `gateway_order_id`, `gateway_payment_id`, `gateway_signature`, `amount_inr`, `status`, `payload_json`, `timestamps`.
- `refunds`: `id`, `payment_id` (FK), `booking_id` (FK), `amount_inr`, `reason`, `status`, `gateway_refund_id`, `timestamps`.
- `vendor_earnings`: `id`, `salon_id` (FK), `booking_id` (FK unique), `gross_amount_inr`, `commission_rate_pct`, `commission_amount_inr`, `net_earning_inr`, `payout_id` (nullable FK), `status` (`pending`, `available`, `paid`), `timestamps`.
- `payouts`: `id`, `salon_id` (FK), `amount_inr`, `reference_no`, `status` (`pending`, `processed`, `failed`), `paid_at`, `timestamps`.
- `coupons`: `id`, `salon_id` (nullable FK), `code` (unique), `title_en`, `title_hi`, `discount_type` (`fixed`, `percentage`), `discount_value`, `min_order_inr`, `max_discount_inr`, `usage_limit`, `per_customer_limit`, `used_count`, `starts_at`, `expires_at`, `is_active`, `timestamps`.
- `coupon_usages`: `id`, `coupon_id` (FK), `user_id` (FK), `booking_id` (FK), `discount_inr`, `created_at`.
- `reviews`: `id`, `booking_id` (FK), `customer_id` (FK), `salon_id` (FK), `worker_id` (nullable FK), `salon_rating` (1-5), `worker_rating` (nullable 1-5), `comment`, `status` (`published`, `reported`, `hidden`), `timestamps`.
- `favourites`: `id`, `user_id` (FK), `salon_id` (nullable FK), `worker_id` (nullable FK), `created_at`.
- `cms_pages`: `id`, `slug` (unique), `title_en`, `title_hi`, `content_en`, `content_hi`, `is_active`, `timestamps`.
- `faqs`: `id`, `question_en`, `question_hi`, `answer_en`, `answer_hi`, `sort_order`, `is_active`, `timestamps`.
- `settings`: `id`, `key` (unique), `value`, `group`, `timestamps`.
- `audit_logs`: `id`, `user_id` (nullable FK), `action`, `auditable_type`, `auditable_id`, `meta_json`, `ip_address`, `created_at`.
- `notifications` (Laravel standard table).
