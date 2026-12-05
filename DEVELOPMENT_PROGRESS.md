# SalonHub — Development Progress

## Status Legend
- `[x]` Completed
- `[ ]` Pending

## Phase 1: Project Setup & Configuration
- [x] Verified PHP 8.3.31, Composer 2.9.8, Node 26.1.0, MySQL/MariaDB connection
- [x] Installed `laravel/boost` per `AGENTS.md`
- [x] Installed `inertiajs/inertia-laravel`, `laravel/sanctum`, `simplesoftwareio/simple-qrcode`, `barryvdh/laravel-dompdf`
- [x] Installed `vue@^3.5`, `@vitejs/plugin-vue`, `@inertiajs/vue3`, `axios`, `lucide-vue-next`
- [x] Configured Atelier Editorial Tailwind v4 theme tokens (`resources/css/app.css`), Light/Dark mode, Google Fonts (`Playfair`, `Alata`, `Spline Sans Mono`, `Noto Sans Devanagari`)
- [x] Configured English (`en`) & Hindi (`hi`) localization (`lang/en/salonhub.php`, `lang/hi/salonhub.php`, `LocaleMiddleware`, `useI18n.js`)
- [x] Configured PWA (`manifest.webmanifest`, `sw.js`, `offline.html`, SVG icons)

## Phase 2: Database Architecture & Seeding
- [x] Created 6 normalized MySQL migrations (`users`, `customer_addresses`, `cities`, `service_categories`, `settings`, `cms_pages`, `faqs`, `salons`, `salon_images`, `salon_hours`, `salon_holidays`, `salon_services`, `workers`, `worker_services`, `worker_schedules`, `worker_holidays`, `blocked_slots`, `salon_qr_codes`, `bookings`, `booking_services`, `booking_reservations`, `booking_status_histories`, `salon_qr_scans`, `coupons`, `coupon_usages`, `payments`, `refunds`, `payouts`, `vendor_earnings`, `reviews`, `favourites`, `audit_logs`, `notifications`)
- [x] Created Eloquent models and `SalonHubSeeder` with realistic Mumbai, New Delhi, Bengaluru, and Jaipur data

## Phase 3: Core Domain Services & Security
- [x] `AvailabilityService`, `SlotReservationService`, `BookingService`, `PricingService`, `CommissionService`, `QrAttributionService`, `RazorpayService`, `SalonQueryService`
- [x] `RoleMiddleware`, `SalonPolicy`, `BookingPolicy` enforcing strict vendor and customer isolation

## Phase 4: Public Website, Discovery & Booking Flow
- [x] `Marketplace/Home.vue` (Geolocation, City/Area/PIN search, List & Map views, combined filters, offers, testimonials)
- [x] `Marketplace/SalonProfile.vue` (QR attribution tracking, gallery, bilingual services, stylists, reviews)
- [x] `Marketplace/BookingCheckout.vue` & `BookingConfirmation.vue` (Live slots, 10-min hold, coupons, Razorpay/Pay-at-salon)

## Phase 5: Customer Dashboard & Invoices
- [x] `Customer/Dashboard.vue` (Upcoming/Completed/Cancelled bookings, Reschedule, Cancel, Verified Reviews, Favourites, Addresses, Profile, Bilingual PDF Invoice)

## Phase 6: Vendor Dashboard, Calendar & QR Stand
- [x] `Vendor/Dashboard.vue` (KPIs, Booking lifecycle actions, Bilingual Services, Stylists, Slot Blocking, My Salon QR Code with A5/A4 PDF & SVG downloads, Earnings & Commission ledger)

## Phase 7: Super Admin Panel
- [x] `Admin/Dashboard.vue` (Salons & Approvals, Consolidated QR Analytics, All Bookings + CSV Export, Vendors & Customers, Platform Settings & Coupons)

## Phase 8: Testing & Finalization
- [x] Production Vite build (`npm.cmd run build`) passed
- [x] Automated Feature tests (`AuthAndIsolationTest`, `BookingEngineTest`, `QrAndLocalizationAndSearchTest`)
- [x] Updated `README.md` and documentation
