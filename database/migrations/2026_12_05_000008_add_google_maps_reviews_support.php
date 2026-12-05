<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salons', function (Blueprint $table) {
            $table->string('google_place_id', 160)->nullable()->after('longitude')->index();
            $table->timestamp('google_reviews_synced_at')->nullable()->after('google_place_id');
        });

        Schema::create('google_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->string('google_review_id', 120);
            $table->string('author_name', 160);
            $table->string('author_photo_url')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('relative_time_description', 80)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['salon_id', 'google_review_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_reviews');
        Schema::table('salons', function (Blueprint $table) {
            $table->dropColumn(['google_place_id', 'google_reviews_synced_at']);
        });
    }
};
