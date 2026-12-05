# SalonHub — Implementation Plan

## Phase 1: Project Setup & Configuration
- Install `inertiajs/inertia-laravel`, `laravel/sanctum`, `simplesoftwareio/simple-qrcode`, `barryvdh/laravel-dompdf`.
- Install `vue`, `@vitejs/plugin-vue`, `@inertiajs/vue3`, `axios`, `lucide-vue-next`.
- Configure `vite.config.js`, `resources/css/app.css` (Atelier Editorial Tailwind v4 tokens from Figma), `resources/js/app.js`, and `resources/views/app.blade.php` (Google Fonts: Playfair, Alata, Spline Sans Mono, Noto Sans Devanagari).
- Configure `HandleInertiaRequests` middleware, `LocaleMiddleware`, `RoleMiddleware`, and `lang/en/` + `lang/hi/` translation files.
- Add PWA `manifest.webmanifest`, `sw.js`, `offline.html`, and app icons.

## Phase 2: Database Architecture & Seeding
- Create normalized MySQL migrations with utf8mb4, foreign keys, composite indexes, and soft deletes.
- Create Eloquent models with relationships, scopes, and bilingual accessors.
- Create realistic seeders: Super Admin, 4+ Salons across Mumbai, Delhi, Bengaluru (Atelier Lumière, Royal Heritage Grooming, Kaya & Crown, Zoya Bridal Studio), bilingual services, workers with schedules, completed/upcoming bookings, verified reviews, coupons, QR codes, CMS pages, FAQs, and settings.

## Phase 3: Core Domain Services & Security
- Implement `AvailabilityService`, `SlotReservationService`, `BookingService`, `PricingService`, `CommissionService`, `QrAttributionService`, `RazorpayService`.
- Implement Policies (`SalonPolicy`, `BookingPolicy`, `ServicePolicy`, `WorkerPolicy`) enforcing strict vendor isolation.

## Phase 4: Public Website, Discovery & Booking Flow
- Homepage & Discovery (`/`, `/salons`) with Geolocation, City/Area/PIN search, List/Map toggle, combined filters (distance, rating, price, category, service, availability, sort), URL query sync.
- Individual Salon Profile (`/salon/{slug}`) with QR attribution tracking (`?source=qr`), gallery, bilingual services, worker profiles, reviews, and live slot picker.
- Booking Checkout (`/book/{slug}`) with temporary slot reservation, coupon validation, Razorpay / Pay-at-salon checkout, and confirmation.

## Phase 5: Customer Dashboard & Invoices
- Customer Auth (Login/Register) + Dashboard (`/customer/dashboard`): Profile, Upcoming/Completed/Cancelled bookings, Reschedule, Cancel, Review submission, Favourites, Saved Addresses, Hindi/English PDF Invoice download.

## Phase 6: Vendor / Salon Owner Dashboard
- Vendor Dashboard (`/vendor/dashboard`): Real-time KPIs, Salon Profile & Gallery editor, Bilingual Service & Worker management, Slot & Schedule Calendar (Daily/Weekly/Worker-wise + block slots), Booking lifecycle management, Earnings & Commission ledger, and **My Salon QR Code** (PNG/PDF A5/A4 counter stand + QR scan/conversion analytics).

## Phase 7: Super Admin Panel
- Super Admin Dashboard (`/admin/dashboard`): Platform KPIs, Salon Approval/Verification/Suspension, Vendor & Customer management, Master Data & CMS management, Consolidated QR Analytics, Payouts & Commission settings, CSV/Excel report exports.

## Phase 8: Automated Testing & Final Verification
- Feature & Unit Tests: Auth & RBAC, Vendor Isolation, Booking Engine & Double-Booking Prevention, Reservation Expiry, QR Attribution & Analytics, Search & Combined Filters, Hindi/English Localization & PDF Invoice.
- Run `npm.cmd run build` and `php artisan test`, verify logs, update `DEVELOPMENT_PROGRESS.md` and `README.md`.
