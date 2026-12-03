<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turf_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('comment');
            $table->date('match_date')->nullable();
            $table->enum('status', ['published', 'under_review', 'hidden'])->default('published')->index();
            $table->text('owner_reply')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['turf_id', 'status']);
            $table->index(['user_id', 'turf_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turf_reviews');
    }
};
