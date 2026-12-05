# SalonHub — Deployment Guide

## 1. Server Requirements
- PHP 8.3+ (`pdo_mysql`, `mbstring`, `openssl`, `gd` / `imagick`, `xml`, `bcmath`)
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ or MariaDB 10.6+ (with `utf8mb4_unicode_ci` for Unicode Hindi support)
- Redis (optional, recommended for queues/cache in production)

## 2. Environment Configuration (`.env`)
```env
APP_NAME=SalonHub
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=salon
DB_USERNAME=salon_user
DB_PASSWORD=strong_password

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

RAZORPAY_KEY=rzp_live_xxxxx
RAZORPAY_SECRET=xxxxx
RAZORPAY_WEBHOOK_SECRET=xxxxx
```

## 3. Build & Release Steps
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 4. Queue Worker & Scheduler
Run a supervisor-managed queue worker for asynchronous notifications and emails:
```bash
php artisan queue:work --sleep=3 --tries=3
```
Add Laravel's scheduler cron entry (purges expired slot holds every 5 minutes via `salonhub:purge-expired-reservations`):
```cron
* * * * * cd /path/to/salon && php artisan schedule:run >> /dev/null 2>&1
```
