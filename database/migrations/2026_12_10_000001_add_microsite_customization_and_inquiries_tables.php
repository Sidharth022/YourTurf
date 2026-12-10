<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turfs', function (Blueprint $table) {
            $table->string('banner_title', 160)->nullable()->after('featured_image');
            $table->string('banner_subtitle', 255)->nullable()->after('banner_title');
            $table->string('banner_image')->nullable()->after('banner_subtitle');
            $table->string('logo')->nullable()->after('banner_image');
            $table->string('primary_color', 20)->default('#0F7B56')->after('logo');
            $table->string('secondary_color', 20)->default('#0D1912')->after('primary_color');
            $table->json('gallery_images')->nullable()->after('secondary_color');
            $table->string('contact_email', 160)->nullable()->after('gallery_images');
            $table->string('contact_phone', 40)->nullable()->after('contact_email');
            $table->text('map_embed_url')->nullable()->after('contact_phone');
            $table->json('social_links')->nullable()->after('map_embed_url');
        });

        Schema::create('turf_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turf_id')->constrained('turfs')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turf_inquiries');

        Schema::table('turfs', function (Blueprint $table) {
            $table->dropColumn([
                'banner_title',
                'banner_subtitle',
                'banner_image',
                'logo',
                'primary_color',
                'secondary_color',
                'gallery_images',
                'contact_email',
                'contact_phone',
                'map_embed_url',
                'social_links',
            ]);
        });
    }
};
