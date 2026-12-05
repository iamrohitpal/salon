# SalonHub — Multi-Vendor Salon Discovery, Booking & Management Platform

SalonHub is a production-ready multi-vendor salon marketplace and appointment booking platform built with **Laravel 13**, **Vue 3**, **Inertia.js**, **Tailwind CSS v4**, and **MySQL 8 / MariaDB**, featuring full **English (`en`)** and **Hindi (`hi`)** localization, **real-time slot locking**, **Razorpay integration**, **PWA support**, and a **Unique Salon QR Code & Attribution Engine (`?source=qr`)**.

## Key Features
- **Public Customer Marketplace**: Geolocation ("Near Me") + City/Area/PIN search, List & Map views, combined filters (distance, rating, price, category, salon type, open now, offers), SEO salon profiles (`/salon/{slug}`), multi-service & stylist selection, live slot availability, and coupon checkout.
- **Customer Dashboard**: Upcoming/Completed/Cancelled bookings, Reschedule, Cancel, Verified Reviews, Favourites, Saved Addresses, and bilingual English/Hindi PDF Invoices.
- **Vendor / Salon Owner Dashboard**: Real-time KPIs, booking lifecycle management, bilingual (EN/HI) service catalogue, stylist & schedule management, slot blocking, earnings & commission ledger, and **My Salon QR Code** (A5/A4 printable counter stand PDFs, SVG download, and scan-to-book analytics).
- **Super Admin Panel**: Salon approval & verification workflow, vendor/customer governance, consolidated QR analytics, platform commission & GST settings, coupons, and CSV exports.

## Installation & Local Setup

```bash
# 1. Install PHP & Node dependencies
composer install
npm install

# 2. Configure environment
cp .env.example .env
php artisan key:generate
# Set DB_DATABASE=salon (MySQL/MariaDB) in .env

# 3. Migrate & Seed realistic demo data
php artisan migrate --seed

# 4. Build frontend assets & start server
npm run build
php artisan serve
```

## Demo Accounts (Password: `password`)
| Role | Email | Dashboard |
| --- | --- | --- |
| **Super Admin** | `admin@salonhub.in` | `/admin/dashboard` |
| **Vendor (Atelier Lumière)** | `vendor@salonhub.in` | `/vendor/dashboard` |
| **Customer (English)** | `customer@salonhub.in` | `/customer/dashboard` |
| **Customer (Hindi)** | `rohan@salonhub.in` | `/customer/dashboard` |

## REST API Endpoints
- `GET /api/salons` & `GET /api/salons/nearby`
- `GET /api/salons/{slug}`
- `GET /api/salons/{slug}/availability`
- `GET /api/salons/{slug}/qr`
- `GET /api/customer/bookings` (Sanctum)
- `POST /api/customer/bookings/{booking}/cancel` (Sanctum)
- `GET /api/vendor/bookings` (Sanctum, Vendor role)
- `POST /api/payments/razorpay/webhook`

## Running Automated Tests
```bash
php artisan test
```
