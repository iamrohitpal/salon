<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('name_en', 180);
            $table->string('name_hi', 180);
            $table->text('description_en')->nullable();
            $table->text('description_hi')->nullable();
            $table->enum('salon_type', ['unisex', 'women', 'men', 'spa', 'beauty_parlour', 'hair_salon'])->default('unisex');
            $table->string('logo_url')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->string('phone', 24);
            $table->string('email')->nullable();
            $table->string('address_line');
            $table->string('area', 120);
            $table->string('city', 80);
            $table->string('pin_code', 12)->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('total_bookings')->default(0);
            $table->unsignedInteger('starting_price_inr')->default(0);
            $table->decimal('commission_rate_pct', 5, 2)->default(10.00);
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30);
            $table->unsignedTinyInteger('advance_payment_pct')->default(20);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->enum('status', ['pending', 'active', 'rejected', 'suspended'])->default('pending');
            $table->text('policies_en')->nullable();
            $table->text('policies_hi')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'city']);
            $table->index(['latitude', 'longitude']);
            $table->index(['avg_rating', 'starting_price_inr']);
        });

        Schema::create('salon_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->string('image_url');
            $table->string('caption_en', 160)->nullable();
            $table->string('caption_hi', 160)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('salon_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday .. 6 = Saturday
            $table->time('open_time')->default('09:00:00');
            $table->time('close_time')->default('21:00:00');
            $table->boolean('is_closed')->default(false);
            $table->unique(['salon_id', 'day_of_week']);
        });

        Schema::create('salon_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('reason_en', 160)->nullable();
            $table->string('reason_hi', 160)->nullable();
            $table->timestamps();
            $table->unique(['salon_id', 'holiday_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salon_holidays');
        Schema::dropIfExists('salon_hours');
        Schema::dropIfExists('salon_images');
        Schema::dropIfExists('salons');
    }
};
