<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->string('gst_number', 30)->nullable()->after('logo');
            $table->string('website')->nullable()->after('gst_number');
            $table->text('bio')->nullable()->after('website');
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->dropColumn(['gst_number', 'website', 'bio']);
        });
    }
};
