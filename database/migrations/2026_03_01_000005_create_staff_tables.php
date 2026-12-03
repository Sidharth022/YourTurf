<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('turf_id')->nullable()->constrained('turfs')->nullOnDelete();
            $table->json('turf_ids')->nullable();
            $table->string('name');
            $table->string('role_title', 100)->default('Ground Supervisor');
            $table->string('email')->nullable();
            $table->string('phone', 30);
            $table->string('shift_label', 100)->default('Morning (06:00–14:00)');
            $table->string('shift_start', 10)->default('06:00');
            $table->string('shift_end', 10)->default('14:00');
            $table->json('working_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'is_active']);
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'leave', 'off_day'])->default('present');
            $table->string('check_in_time', 10)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['staff_member_id', 'attendance_date']);
            $table->index(['owner_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('staff_members');
    }
};
