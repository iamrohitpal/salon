# SalonHub — System Architecture

## 1. Overview
SalonHub is a multi-vendor salon discovery, real-time appointment booking, and studio management platform built with **Laravel 13**, **Vue 3**, **Inertia.js**, **Tailwind CSS v4**, and **MySQL 8 / MariaDB**.

It serves four primary personas from a single unified platform:
- **Public / Customer**: Location-based salon discovery (Geolocation + manual city/area/PIN search, List & Map views), SEO salon profiles (`/salon/{slug}`), multi-service & worker selection, real-time slot booking, Razorpay/Pay-at-salon checkout, QR scan attribution (`?source=qr`), and personal booking dashboard with Hindi/English PDF invoices.
- **Salon Vendor / Owner**: Independent studio dashboard, profile & gallery management, bilingual (EN/HI) service catalogue, worker & schedule management, daily/weekly/monthly slot calendar, booking lifecycle actions, earnings & commission reports, and dedicated **My Salon QR Code** with A5/A4 print stands & scan-to-book analytics.
- **Salon Worker / Stylist**: Assigned appointment schedule, availability view, and performance/reviews summary.
- **Super Admin**: Platform-wide KPIs, salon approval & verification workflow, vendor & customer management, master data & CMS, consolidated QR analytics, commission/payouts, and CSV/Excel exports.

## 2. Architectural Layers

### 2.1 Presentation Layer (Inertia.js + Vue 3 + Tailwind CSS v4)
- **Design System**: *Atelier Editorial* (`#FCF9F4` cream canvas, `#FFFFFF` cards, `#000000` obsidian primary, `#B8924A` / `#EBC073` champagne gold accents, full light/dark mode).
- **Typography**: `Playfair` (display/headlines), `Alata` (body/UI), `Spline Sans Mono` (prices, codes, durations, distances), plus `Noto Sans Devanagari` fallback for crisp Hindi rendering.
- **Localization (`en` / `hi`)**: Server-shared translations via Inertia middleware (`HandleInertiaRequests`) backed by `lang/en/*.php` & `lang/hi/*.php`, plus database bilingual fields (`name_en`, `name_hi`, `description_en`, `description_hi`) for dynamic content.
- **PWA**: `public/manifest.webmanifest` + `public/sw.js` with offline fallback (`offline.html`) and install prompt banner; sensitive booking/account routes excluded from SW cache.

### 2.2 Application & Domain Services (`app/Services/`)
- `AvailabilityService`: Computes real-time bookable slots for a salon/date/services/worker considering salon hours, salon holidays, worker schedules, worker breaks, worker holidays, blocked slots, active reservations, and confirmed bookings.
- `SlotReservationService`: Creates short-lived (10-minute) row-locked temporary slot holds (`booking_reservations`) to prevent race conditions during checkout, with automatic expiry cleanup.
- `BookingService`: Transactional booking creation (`DB::transaction` + `lockForUpdate()`), multi-service sequential assignment, "Any Available Worker" auto-assignment, status transitions (`pending`, `confirmed`, `arrived`, `in_service`, `completed`, `cancelled`, `rejected`), rescheduling, and slot release.
- `PricingService`: Server-side calculation of service totals, discounted prices, coupon validation, taxes (GST), advance payment (20% or full), and payable amounts.
- `CommissionService`: Calculates immutable `vendor_earnings` and platform commission records using salon-specific or global commission rates at booking completion/payment.
- `QrAttributionService`: Generates unique permanent QR tokens (`SH-QR-XXX`), logs privacy-aware `salon_qr_scans` deduplicated by session token, preserves `?source=qr` attribution in session/cookie across login, and links converted bookings.
- `RazorpayService`: Order creation, HMAC-SHA256 payment signature verification, and idempotent webhook processing.

### 2.3 Security & Data Isolation
- **RBAC**: `users.role` (`super_admin`, `vendor`, `worker`, `customer`) enforced via `RoleMiddleware` and Laravel Policies (`SalonPolicy`, `BookingPolicy`, `ServicePolicy`, `WorkerPolicy`).
- **Tenant/Vendor Isolation**: All vendor endpoints scope queries strictly to `$request->user()->ownedSalonIds()` or `$salon->owner_id === $user->id`. Never trust client-submitted prices, durations, salon IDs, or commission rates.
- **API & Web**: Sanctum-authenticated REST API (`/api/...`) + Inertia web routes (`/`, `/salon/{slug}`, `/customer/...`, `/vendor/...`, `/admin/...`).
