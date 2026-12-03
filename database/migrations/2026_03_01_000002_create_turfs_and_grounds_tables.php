<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turfs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 20)->nullable();
            $table->string('map_link')->nullable();
            $table->string('ground_type', 100)->default('Artificial Grass');
            $table->unsignedSmallInteger('capacity')->default(18);
            $table->json('sports')->nullable();
            $table->json('amenities')->nullable();

            // Step 3: 24-Hour Operating Schedule
            $table->boolean('open_247')->default(false);
            $table->json('weekly_hours')->nullable();
            $table->json('closed_dates')->nullable();

            // Step 4: Pricing Per 30-Min Slot (INR)
            $table->decimal('base_rate_30min', 10, 2)->default(800.00);
            $table->decimal('peak_rate_30min', 10, 2)->default(1200.00);
            $table->decimal('weekend_rate_30min', 10, 2)->default(1000.00);
            $table->unsignedTinyInteger('peak_start_hour')->default(18);
            $table->unsignedTinyInteger('peak_end_hour')->default(22);
            $table->unsignedTinyInteger('special_discount_percent')->default(0);
            $table->string('special_offer_rule')->nullable();

            // Step 5: Booking & Cancellation Rules
            $table->unsignedTinyInteger('advance_percent')->default(50);
            $table->unsignedSmallInteger('cancellation_hours')->default(4);
            $table->unsignedSmallInteger('max_advance_days')->default(30);
            $table->unsignedTinyInteger('min_slots')->default(2);
            $table->boolean('auto_confirm')->default(true);

            // Wizard & Approval State
            $table->unsignedTinyInteger('wizard_step')->default(1);
            $table->boolean('is_draft')->default(true);
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'inactive'])
                ->default('draft')
                ->index();
            $table->text('rejection_reason')->nullable();
            $table->string('featured_image')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'status']);
        });

        Schema::create('grounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('sport_type', 100);
            $table->string('surface_type', 100)->default('Artificial Turf');
            $table->string('size_label', 100)->nullable();
            $table->unsignedSmallInteger('capacity')->default(14);
            $table->decimal('slot_rate_30min', 10, 2)->default(800.00);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['turf_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grounds');
        Schema::dropIfExists('turfs');
    }
};
