<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salon_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('service_categories')->restrictOnDelete();
            $table->string('name_en', 160);
            $table->string('name_hi', 160);
            $table->text('description_en')->nullable();
            $table->text('description_hi')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('price_inr');
            $table->unsignedInteger('discounted_price_inr')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['salon_id', 'is_active']);
        });

        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 140);
            $table->string('phone', 24)->nullable();
            $table->string('photo_url')->nullable();
            $table->string('designation_en', 120);
            $table->string('designation_hi', 120);
            $table->unsignedTinyInteger('experience_years')->default(1);
            $table->string('specialization_en', 180)->nullable();
            $table->string('specialization_hi', 180)->nullable();
            $table->text('bio_en')->nullable();
            $table->text('bio_hi')->nullable();
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['salon_id', 'is_active']);
        });

        Schema::create('worker_services', function (Blueprint $table) {
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salon_service_id')->constrained()->cascadeOnDelete();
            $table->primary(['worker_id', 'salon_service_id']);
        });

        Schema::create('worker_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday .. 6 = Saturday
            $table->time('start_time')->default('09:30:00');
            $table->time('end_time')->default('20:30:00');
            $table->time('break_start_time')->nullable();
            $table->time('break_end_time')->nullable();
            $table->boolean('is_off')->default(false);
            $table->unique(['worker_id', 'day_of_week']);
        });

        Schema::create('worker_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('reason', 160)->nullable();
            $table->timestamps();
            $table->unique(['worker_id', 'holiday_date']);
        });

        Schema::create('blocked_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('blocked_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason', 180)->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'blocked_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_slots');
        Schema::dropIfExists('worker_holidays');
        Schema::dropIfExists('worker_schedules');
        Schema::dropIfExists('worker_services');
        Schema::dropIfExists('workers');
        Schema::dropIfExists('salon_services');
    }
};
