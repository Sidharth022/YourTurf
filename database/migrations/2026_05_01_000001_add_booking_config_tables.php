<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turf_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->string('icon', 60)->default('bi-trophy');
            $table->unsignedSmallInteger('default_max_players')->default(22);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['owner_id', 'slug']);
        });

        Schema::create('turf_category_turf', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('turf_category_id')->constrained('turf_categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['turf_id', 'turf_category_id']);
        });

        Schema::table('turfs', function (Blueprint $table) {
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30)->after('min_slots');
            $table->unsignedSmallInteger('min_booking_minutes')->default(30)->after('slot_interval_minutes');
            $table->unsignedSmallInteger('hold_minutes')->default(10)->after('min_booking_minutes');
            $table->json('sport_rules')->nullable()->after('sports');
            $table->text('booking_rules_text')->nullable()->after('auto_confirm');
            $table->text('cancellation_policy')->nullable()->after('booking_rules_text');
            $table->boolean('online_payment_enabled')->default(true)->after('cancellation_policy');
            $table->boolean('offline_payment_enabled')->default(true)->after('online_payment_enabled');
        });

        Schema::create('turf_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('day_type', ['all', 'weekday', 'weekend'])->default('all');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->decimal('rate_30min', 10, 2);
            $table->unsignedSmallInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['turf_id', 'is_active']);
        });

        Schema::create('turf_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->nullable()->constrained('turfs')->nullOnDelete();
            $table->string('name', 150);
            $table->enum('category', ['equipment', 'lighting', 'staffing', 'hospitality', 'other'])->default('equipment');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->enum('pricing_type', ['per_booking', 'per_slot', 'per_player'])->default('per_booking');
            $table->unsignedSmallInteger('max_quantity')->default(1);
            $table->boolean('is_available')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turf_addons');
        Schema::dropIfExists('turf_pricing_rules');

        Schema::table('turfs', function (Blueprint $table) {
            $table->dropColumn([
                'slot_interval_minutes',
                'min_booking_minutes',
                'hold_minutes',
                'sport_rules',
                'booking_rules_text',
                'cancellation_policy',
                'online_payment_enabled',
                'offline_payment_enabled',
            ]);
        });

        Schema::dropIfExists('turf_category_turf');
        Schema::dropIfExists('turf_categories');
    }
};
