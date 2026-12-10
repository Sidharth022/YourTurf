<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turfs', function (Blueprint $table) {
            $table->unsignedTinyInteger('on_arrival_min_percent')->default(10)->change();
        });

        DB::table('turfs')
            ->where('on_arrival_min_percent', 0)
            ->update(['on_arrival_min_percent' => 10]);
    }

    public function down(): void
    {
        Schema::table('turfs', function (Blueprint $table) {
            $table->unsignedTinyInteger('on_arrival_min_percent')->default(0)->change();
        });
    }
};
