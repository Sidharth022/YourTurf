<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_city', 100)->nullable()->after('avatar');
            $table->string('preferred_sport', 100)->nullable()->after('preferred_city');
            $table->text('bio')->nullable()->after('preferred_sport');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['preferred_city', 'preferred_sport', 'bio']);
        });
    }
};
