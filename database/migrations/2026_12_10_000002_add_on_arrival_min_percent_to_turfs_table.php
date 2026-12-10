<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turfs', function (Blueprint $table) {
            $table->unsignedTinyInteger('on_arrival_min_percent')->default(0)->after('advance_percent');
        });
    }

    public function down(): void
    {
        Schema::table('turfs', function (Blueprint $table) {
            $table->dropColumn('on_arrival_min_percent');
        });
    }
};
