<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();

            // Modular pricing breakdown (Owner Base ₹200 + Services ₹100 + Analytics & Leads ₹300)
            $table->decimal('base_registration_price', 10, 2)->default(200.00);
            $table->decimal('services_addon_price', 10, 2)->default(0.00);
            $table->decimal('analytics_leads_addon_price', 10, 2)->default(0.00);
            $table->decimal('monthly_price', 10, 2)->default(200.00);
            $table->decimal('yearly_price', 10, 2)->default(2000.00);
            $table->unsignedSmallInteger('trial_days')->default(0);

            // Resource Limits (-1 = Unlimited)
            $table->integer('max_turfs')->default(1);
            $table->integer('max_grounds')->default(1);
            $table->integer('max_staff')->default(2);
            $table->integer('max_services')->default(0);

            // Feature Flags
            $table->boolean('services_enabled')->default(false);
            $table->boolean('analytics_enabled')->default(false);
            $table->boolean('leads_enabled')->default(false);
            $table->boolean('custom_forms_enabled')->default(false);
            $table->boolean('coupons_enabled')->default(false);
            $table->boolean('whatsapp_enabled')->default(false);
            $table->boolean('advanced_reports_enabled')->default(false);

            $table->json('highlights')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
