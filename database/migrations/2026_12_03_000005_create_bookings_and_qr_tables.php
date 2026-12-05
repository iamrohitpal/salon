<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salon_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('qr_code_code', 32)->unique();
            $table->string('target_url');
            $table->string('stand_template', 40)->default('atelier_gold_a5');
            $table->boolean('is_active')->default(true);
            $table->timestamp('regenerated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 28)->unique();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->date('booking_date');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedSmallInteger('total_duration_minutes');
            $table->unsignedInteger('subtotal_inr');
            $table->unsignedInteger('discount_inr')->default(0);
            $table->unsignedInteger('tax_inr')->default(0);
            $table->unsignedInteger('total_amount_inr');
            $table->unsignedInteger('paid_amount_inr')->default(0);
            $table->enum('payment_method', ['razorpay_full', 'razorpay_advance', 'pay_at_salon', 'cash'])->default('pay_at_salon');
            $table->enum('payment_status', ['pending', 'processing', 'paid', 'partially_paid', 'failed', 'partially_refunded', 'refunded'])->default('pending');
            $table->enum('status', ['pending', 'confirmed', 'arrived', 'in_service', 'completed', 'cancelled', 'rejected'])->default('confirmed');
            $table->enum('booking_source', ['website', 'qr', 'direct', 'campaign'])->default('website');
            $table->foreignId('qr_code_id')->nullable()->constrained('salon_qr_codes')->nullOnDelete();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->text('notes')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['salon_id', 'booking_date', 'status']);
            $table->index(['worker_id', 'start_at', 'end_at']);
            $table->index(['customer_id', 'status']);
            $table->index(['booking_source', 'salon_id']);
        });

        Schema::create('booking_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salon_service_id')->constrained()->restrictOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name_en', 160);
            $table->string('service_name_hi', 160);
            $table->unsignedInteger('price_inr');
            $table->unsignedSmallInteger('duration_minutes');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
        });

        Schema::create('booking_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_token', 80)->index();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->dateTime('expires_at')->index();
            $table->timestamps();

            $table->index(['salon_id', 'worker_id', 'start_at', 'end_at'], 'idx_res_slot_lookup');
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('salon_qr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qr_code_id')->constrained('salon_qr_codes')->cascadeOnDelete();
            $table->string('session_token', 80);
            $table->string('device_type', 24)->default('mobile');
            $table->foreignId('converted_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->timestamp('scanned_at')->useCurrent();

            $table->index(['salon_id', 'scanned_at']);
            $table->index(['qr_code_id', 'session_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salon_qr_scans');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('booking_reservations');
        Schema::dropIfExists('booking_services');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('salon_qr_codes');
    }
};
