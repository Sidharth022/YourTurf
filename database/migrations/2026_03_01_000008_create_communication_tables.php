<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_communication_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->unique()->constrained('owners')->cascadeOnDelete();
            $table->string('email_provider', 60)->default('Gmail SMTP');
            $table->string('smtp_host')->default('smtp.gmail.com');
            $table->unsignedSmallInteger('smtp_port')->default(587);
            $table->string('smtp_encryption', 20)->default('tls');
            $table->string('smtp_username')->nullable();
            $table->text('smtp_password')->nullable();
            $table->string('from_name')->nullable();
            $table->string('from_email')->nullable();
            $table->boolean('email_enabled')->default(true);

            $table->string('whatsapp_phone_number_id')->nullable();
            $table->string('whatsapp_waba_id')->nullable();
            $table->text('whatsapp_access_token')->nullable();
            $table->string('whatsapp_verify_token')->nullable();
            $table->boolean('whatsapp_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('communication_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->enum('channel', ['email', 'whatsapp'])->default('email');
            $table->string('name');
            $table->string('slug');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['owner_id', 'channel', 'slug']);
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->enum('channel', ['email', 'whatsapp'])->default('email');
            $table->string('recipient');
            $table->string('template_name');
            $table->string('subject')->nullable();
            $table->enum('status', ['sent', 'delivered', 'read', 'queued', 'failed'])->default('sent');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('owner_communication_settings');
    }
};
