<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->nullable()->constrained('turfs')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->json('fields');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['owner_id', 'slug']);
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('custom_form_id')->constrained('custom_forms')->cascadeOnDelete();
            $table->foreignId('turf_id')->nullable()->constrained('turfs')->nullOnDelete();
            $table->string('submitter_name');
            $table->string('submitter_email')->nullable();
            $table->string('submitter_phone', 30)->nullable();
            $table->json('payload');
            $table->enum('status', ['new', 'reviewed', 'archived'])->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('custom_forms');
    }
};
