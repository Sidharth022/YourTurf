<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 50)->unique()->default('razorpay');
            $table->string('display_name', 100)->default('Razorpay');
            $table->string('key_id')->nullable();
            $table->text('key_secret')->nullable();       // Encrypted via Crypt
            $table->text('webhook_secret')->nullable();   // Encrypted via Crypt
            $table->enum('mode', ['test', 'live'])->default('test');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_settings');
    }
};
